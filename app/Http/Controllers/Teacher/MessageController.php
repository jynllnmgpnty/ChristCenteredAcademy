<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ConversationSetting;
use App\Models\Message;
use App\Models\ParentRecord;
use App\Models\User;
use App\Notifications\DirectMessagePush;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MessageController extends Controller
{
    /**
     * Show the messaging inbox for the authenticated teacher.
     * Lists all parent conversations in a sidebar, with the active
     * conversation thread on the right.
     */
    public function index(Request $request)
    {
        $teacherId = Auth::id();

        // All parents who have accounts (role = parent)
        $allParents = User::where('role', 'parent')->get();
        $convSettings = ConversationSetting::where('user_id', $teacherId)->get()->keyBy('partner_id');

        // Build conversation list — one entry per parent, sorted by latest message
        $conversations = collect();
        foreach ($allParents as $parent) {
            $setting = $convSettings->get($parent->id);
            $isArchived = (bool) ($setting?->is_archived ?? false);
            $clearedAt = $setting?->cleared_at;

            $msgQuery = Message::where(function ($q) use ($teacherId, $parent) {
                $q->where('sender_id', $teacherId)->where('receiver_id', $parent->id);
            })->orWhere(function ($q) use ($teacherId, $parent) {
                $q->where('sender_id', $parent->id)->where('receiver_id', $teacherId);
            });

            if ($clearedAt) {
                $msgQuery->where('created_at', '>', $clearedAt);
            }

            $lastMsg = $msgQuery->with(['sender:id,name', 'hiddenForUsers'])
                ->latest('created_at')->first();

            $unreadQuery = Message::where('sender_id', $parent->id)
                ->where('receiver_id', $teacherId)
                ->where('is_read', false);
            if ($clearedAt) {
                $unreadQuery->where('created_at', '>', $clearedAt);
            }
            $unreadCount = $unreadQuery->count();

            // Find parent record and student relationships for context
            $parentRecord = ParentRecord::where('user_id', $parent->id)->with('students')->first();
            $childNames = $parentRecord?->students ? $parentRecord->students->map(fn ($s) => ($s->first_name ?: $s->name) . ' (' . ($s->grade_level ?: 'Student') . ')')->implode(', ') : null;

            $conversations->push((object) [
                'parent'        => $parent,
                'last_message'  => $lastMsg,
                'unread_count'  => $unreadCount,
                'child_summary' => $childNames ? "Parent of {$childNames}" : 'Registered Parent',
                'is_online'     => $parent->isOnline(),
                'is_archived'   => $isArchived,
                'cleared_at'    => $clearedAt,
            ]);
        }

        // Sort: conversations with messages first (by recency), then the rest alphabetically
        $conversations = $conversations
            ->sortByDesc(fn ($c) => $c->last_message?->created_at ?? Carbon::create(2000, 1, 1))
            ->values();

        // Determine selected parent
        $selectedParentId = $request->query('parent_id');
        $selectedParent   = $selectedParentId ? User::find($selectedParentId) : null;
        $selectedParentIsOnline = $selectedParent ? $selectedParent->isOnline() : false;

        // Load chat thread with selected parent
        $chatMessages = collect();
        if ($selectedParent) {
            $selectedSetting = $convSettings->get($selectedParent->id);
            $selectedClearedAt = $selectedSetting?->cleared_at;

            $chatQuery = Message::where(function ($q) use ($teacherId, $selectedParent) {
                $q->where('sender_id', $teacherId)->where('receiver_id', $selectedParent->id);
            })->orWhere(function ($q) use ($teacherId, $selectedParent) {
                $q->where('sender_id', $selectedParent->id)->where('receiver_id', $teacherId);
            });

            if ($selectedClearedAt) {
                $chatQuery->where('created_at', '>', $selectedClearedAt);
            }

            $chatMessages = $chatQuery->with(['sender:id,name', 'hiddenForUsers'])
                ->orderBy('created_at', 'asc')->get();

            // Mark incoming messages as read
            Message::where('sender_id', $selectedParent->id)
                ->where('receiver_id', $teacherId)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        // Total unread count for badge
        $totalUnread = Message::where('receiver_id', $teacherId)
            ->where('is_read', false)
            ->count();

        return view('teacher.messages.index', compact(
            'conversations',
            'selectedParent',
            'selectedParentIsOnline',
            'chatMessages',
            'totalUnread'
        ));
    }

    /**
     * Send a message from teacher to a parent.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'receiver_id'  => 'required|exists:users,id',
            'message_text' => 'required|string|max:1000',
        ]);

        $message = Message::create([
            'sender_id'    => Auth::id(),
            'receiver_id'  => $validated['receiver_id'],
            'message_text' => $validated['message_text'],
            'is_read'      => false,
        ]);

        // Auto-unarchive conversation for sender if previously archived
        ConversationSetting::where('user_id', Auth::id())
            ->where('partner_id', $validated['receiver_id'])
            ->update(['is_archived' => false, 'archived_at' => null]);

        // Dispatch Web Push notification to recipient Parent device(s)
        try {
            $recipient = User::find($validated['receiver_id']);
            if ($recipient && !$recipient->isDnd() && $recipient->pushSubscriptions()->exists()) {
                $teacherName = Auth::user()?->name ?: 'CCA Faculty';
                $recipient->notify(new DirectMessagePush(
                    $teacherName,
                    'Faculty',
                    route('parent.messages.index', ['teacher_id' => Auth::id()], false)
                ));
            }
        } catch (\Throwable $e) {
            Log::warning("Faculty-to-parent chat web push dispatch failed: " . $e->getMessage());
        }

        // Return JSON for AJAX (polling-mode) sends
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'id'           => $message->id,
                'sender_id'    => $message->sender_id,
                'message_text' => $message->message_text,
                'is_read'      => false,
                'time'         => $message->created_at->format('h:i A'),
                'is_today'     => true,
            ]);
        }

        return redirect()
            ->route('teacher.messages.index', ['parent_id' => $validated['receiver_id']])
            ->with('success', 'Message sent.');
    }

    /**
     * AJAX polling endpoint: returns messages newer than last_sync or last_id and read receipts for the given parent thread.
     */
    public function poll(Request $request)
    {
        $teacherId = Auth::id();
        $parentId  = (int) ($request->query('parent_id') ?? $request->query('conversation_id'));
        $lastSync  = $request->query('last_sync');
        $lastId    = (int) $request->query('last_id', 0);

        if (!$parentId) {
            return response()->json([
                'timestamp'    => Carbon::now()->toISOString(),
                'messages'     => [],
                'read_ids'     => [],
                'unread_count' => 0
            ]);
        }

        $query = Message::where(function ($q) use ($teacherId, $parentId) {
                $q->where(function ($q2) use ($teacherId, $parentId) {
                    $q2->where('sender_id', $teacherId)->where('receiver_id', $parentId);
                })->orWhere(function ($q2) use ($teacherId, $parentId) {
                    $q2->where('sender_id', $parentId)->where('receiver_id', $teacherId);
                });
            })
            ->with(['sender:id,name', 'hiddenForUsers']);

        // Respect cleared_at if teacher previously cleared this chat
        $setting = ConversationSetting::where('user_id', $teacherId)->where('partner_id', $parentId)->first();
        if ($setting?->cleared_at) {
            $query->where('created_at', '>', $setting->cleared_at);
        }

        // Watermark sync if provided, else legacy last_id
        if ($lastSync) {
            try {
                $query->where('updated_at', '>', Carbon::parse($lastSync)->setTimezone(config('app.timezone')));
            } catch (\Throwable $e) {}
        } elseif ($lastId > 0) {
            $query->where('id', '>', $lastId);
        }

        $newMessages = $query->orderBy('created_at', 'asc')->get();

        // Mark incoming messages as read
        if ($newMessages->isNotEmpty()) {
            Message::where('sender_id', $parentId)
                ->where('receiver_id', $teacherId)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        // Find sent messages from teacher in this thread that have been read by parent
        $readIds = Message::where('sender_id', $teacherId)
            ->where('receiver_id', $parentId)
            ->where('is_read', true)
            ->latest('id')
            ->take(50)
            ->pluck('id');

        // Remaining unread count across all threads
        $totalUnread = Message::where('receiver_id', $teacherId)
            ->where('is_read', false)
            ->count();

        $selectedParent = User::find($parentId);
        $isOnline = $selectedParent ? $selectedParent->isOnline() : false;

        return response()->json([
            'timestamp'    => Carbon::now()->toISOString(),
            'messages'     => $newMessages->map(function ($m) use ($teacherId) {
                $isMine = (int) $m->sender_id === (int) $teacherId;
                $isDeletedForMe = $m->hiddenForUsers->contains('id', $teacherId);
                $isUnsent = (bool) $m->is_unsent;
                $isTombstone = $isDeletedForMe || $isUnsent;
                $displayText = $m->getDisplayTextForUser($teacherId);

                return [
                    'id'                => $m->id,
                    'sender_id'         => (int) $m->sender_id,
                    'receiver_id'       => (int) $m->receiver_id,
                    'sender_name'       => $m->sender?->name ?? 'User',
                    'content'           => $isTombstone ? null : $m->content,
                    'message_text'      => $isTombstone ? null : $m->message_text,
                    'display_text'      => $displayText,
                    'is_edited'         => (bool) $m->is_edited,
                    'is_unsent'         => $isUnsent,
                    'is_deleted_for_me' => $isDeletedForMe,
                    'is_tombstone'      => $isTombstone,
                    'is_read'           => (bool) $m->is_read,
                    'can_edit'          => $isMine && !$isTombstone && $m->canBeEditedBy($teacherId),
                    'can_unsend'        => $isMine && !$isTombstone && $m->canBeUnsentBy($teacherId),
                    'time'              => $m->created_at->format('h:i A'),
                    'is_today'          => $m->created_at->isToday(),
                    'updated_at'        => $m->updated_at->toISOString(),
                ];
            })->values(),
            'read_ids'     => $readIds,
            'unread_count' => $totalUnread,
            'is_online'    => $isOnline,
            'status_label' => $isOnline ? 'Active' : 'Inactive',
        ]);
    }
}
