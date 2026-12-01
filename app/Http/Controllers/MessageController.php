<?php

namespace App\Http\Controllers;

use App\Models\ConversationSetting;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\MessageUserDeletion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    /**
     * Edit message content within a 15-minute window.
     */
    public function update(Request $request, Message $message): JsonResponse
    {
        $authId = Auth::id();

        // 1. Verify Message Ownership
        if ((int) $message->sender_id !== (int) $authId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You can only edit your own messages.'
            ], 403);
        }

        // 2. Reject Unsent Messages
        if ($message->is_unsent) {
            return response()->json([
                'success' => false,
                'message' => 'Unsent messages cannot be edited.'
            ], 422);
        }

        // 3. Enforce 15-Minute Window
        if ($message->created_at->diffInMinutes(Carbon::now()) > 15) {
            return response()->json([
                'success' => false,
                'message' => 'Edit window expired. Messages can only be edited within 15 minutes of sending.'
            ], 422);
        }

        // 4. Validate Input
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        // 5. Update Record (updates updated_at timestamp to notify polling clients)
        $message->update([
            'content'      => $validated['content'],
            'message_text' => $validated['content'],
            'is_edited'    => true,
            'edited_at'    => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Message updated successfully.',
            'data'    => [
                'id'        => $message->id,
                'content'   => $message->content,
                'is_edited' => true,
                'edited_at' => $message->edited_at ? $message->edited_at->toISOString() : Carbon::now()->toISOString(),
            ]
        ]);
    }

    /**
     * Unsend for Everyone: Global Tombstone.
     */
    public function unsend(Message $message): JsonResponse
    {
        $authId = Auth::id();

        // 1. Verify Message Ownership
        if ((int) $message->sender_id !== (int) $authId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You can only unsend your own messages.'
            ], 403);
        }

        // 2. Reject if already unsent
        if ($message->is_unsent) {
            return response()->json([
                'success' => false,
                'message' => 'Message is already unsent.'
            ], 422);
        }

        // 3. Clear content and activate tombstone
        $message->update([
            'content'      => '',
            'message_text' => '',
            'is_unsent'    => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Message unsent for everyone.',
            'data'    => [
                'id'        => $message->id,
                'is_unsent' => true,
            ]
        ]);
    }

    /**
     * Delete for Me: Soft-delete for the requesting user via pivot table.
     */
    public function deleteForMe(Message $message): JsonResponse
    {
        $authId = Auth::id();

        // Ensure user is an actual participant in this message
        if ((int) $message->sender_id !== (int) $authId && (int) $message->receiver_id !== (int) $authId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You are not a participant in this message thread.'
            ], 403);
        }

        // Insert record into message_user_deletions table
        MessageUserDeletion::firstOrCreate([
            'user_id'    => $authId,
            'message_id' => $message->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Message deleted for you.',
            'data'    => [
                'id'                => $message->id,
                'is_deleted_for_me' => true,
                'is_tombstone'      => true,
                'display_text'      => 'You deleted a message',
            ]
        ]);
    }

    /**
     * Watermark-based polling endpoint.
     * Accepts: conversation_id (or peer ID), last_sync (ISO string watermark).
     */
    public function poll(Request $request): JsonResponse
    {
        $authId = Auth::id();

        // Support conversation_id, peer_id, parent_id, teacher_id
        $partnerId = (int) ($request->query('conversation_id')
            ?? $request->query('peer_id')
            ?? $request->query('parent_id')
            ?? $request->query('teacher_id'));

        if (!$partnerId) {
            return response()->json([
                'timestamp' => Carbon::now()->toISOString(),
                'messages'  => [],
            ]);
        }

        $lastSync = $request->query('last_sync');

        // Query messages in this 1-on-1 thread
        $query = Message::where(function ($q) use ($authId, $partnerId) {
            $q->where(function ($q2) use ($authId, $partnerId) {
                $q2->where('sender_id', $authId)->where('receiver_id', $partnerId);
            })->orWhere(function ($q2) use ($authId, $partnerId) {
                $q2->where('sender_id', $partnerId)->where('receiver_id', $authId);
            });
        });

        // Respect cleared_at if user previously deleted this conversation
        $setting = ConversationSetting::where('user_id', $authId)->where('partner_id', $partnerId)->first();
        if ($setting?->cleared_at) {
            $query->where('created_at', '>', $setting->cleared_at);
        }

        // Watermark: capture insertions, edits, or unsends updated after last_sync
        if ($lastSync) {
            try {
                $syncCarbon = Carbon::parse($lastSync)->setTimezone(config('app.timezone'));
                $query->where('updated_at', '>', $syncCarbon);
            } catch (\Throwable $e) {
                // Fall back without date filter if parse fails
            }
        }

        $messages = $query->with(['sender:id,name', 'hiddenForUsers', 'reactions'])
            ->orderBy('created_at', 'asc')
            ->get();

        $incomingUnread = $messages->where('sender_id', $partnerId)->where('is_read', false);
        if ($incomingUnread->isNotEmpty()) {
            Message::whereIn('id', $incomingUnread->pluck('id'))->update(['is_read' => true]);
        }

        $currentServerTime = Carbon::now()->toISOString();

        return response()->json([
            'timestamp' => $currentServerTime,
            'messages'  => $messages->map(function (Message $m) use ($authId) {
                $isMine = (int) $m->sender_id === (int) $authId;
                $isDeletedForMe = $m->hiddenForUsers->contains('id', $authId);
                $isUnsent = (bool) $m->is_unsent;
                $isTombstone = $isDeletedForMe || $isUnsent;
                $displayText = $m->getDisplayTextForUser($authId);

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
                    'can_edit'          => $isMine && !$isTombstone && $m->canBeEditedBy($authId),
                    'can_unsend'        => $isMine && !$isTombstone && $m->canBeUnsentBy($authId),
                    'reactions'         => $m->getReactionsSummary($authId),
                    'created_at'        => $m->created_at->toISOString(),
                    'time'              => $m->created_at->format('h:i A'),
                    'time_label'        => $m->created_at->format('h:i A'),
                    'is_today'          => $m->created_at->isToday(),
                    'updated_at'        => $m->updated_at->toISOString(),
                ];
            })->values(),
        ]);
    }

    /**
     * Archive conversation for the authenticated user.
     */
    public function archiveConversation(Request $request, User $partner): JsonResponse
    {
        $authId = Auth::id();

        $setting = ConversationSetting::updateOrCreate(
            ['user_id' => $authId, 'partner_id' => $partner->id],
            ['is_archived' => true, 'archived_at' => Carbon::now()]
        );

        return response()->json([
            'success'     => true,
            'message'     => "Conversation with {$partner->name} archived.",
            'is_archived' => true,
            'partner_id'  => $partner->id,
        ]);
    }

    /**
     * Unarchive conversation for the authenticated user.
     */
    public function unarchiveConversation(Request $request, User $partner): JsonResponse
    {
        $authId = Auth::id();

        $setting = ConversationSetting::updateOrCreate(
            ['user_id' => $authId, 'partner_id' => $partner->id],
            ['is_archived' => false, 'archived_at' => null]
        );

        return response()->json([
            'success'     => true,
            'message'     => "Conversation with {$partner->name} unarchived.",
            'is_archived' => false,
            'partner_id'  => $partner->id,
        ]);
    }

    /**
     * Delete entire conversation thread for the authenticated user (Clear Chat).
     */
    public function deleteConversation(Request $request, User $partner): JsonResponse
    {
        $authId = Auth::id();

        // Find the latest existing message in this thread
        $latestMessage = Message::where(function ($q) use ($authId, $partner) {
            $q->where('sender_id', $authId)->where('receiver_id', $partner->id);
        })->orWhere(function ($q) use ($authId, $partner) {
            $q->where('sender_id', $partner->id)->where('receiver_id', $authId);
        })->latest('created_at')->first();

        // Advance cleared_at strictly beyond the latest message to ensure no past messages or tombstones leak through
        $now = Carbon::now();
        $clearedAt = ($latestMessage && $latestMessage->created_at->gte($now))
            ? $latestMessage->created_at->copy()->addSecond()
            : $now;

        // 1. Update conversation setting with cleared_at timestamp
        ConversationSetting::updateOrCreate(
            ['user_id' => $authId, 'partner_id' => $partner->id],
            ['cleared_at' => $clearedAt, 'is_archived' => false, 'archived_at' => null]
        );

        // 2. Hide all existing messages up to cleared_at for this user in message_user_deletions
        $messageIds = Message::where(function ($q) use ($authId, $partner) {
            $q->where('sender_id', $authId)->where('receiver_id', $partner->id);
        })->orWhere(function ($q) use ($authId, $partner) {
            $q->where('sender_id', $partner->id)->where('receiver_id', $authId);
        })
        ->where('created_at', '<=', $clearedAt)
        ->pluck('id');

        $deletions = $messageIds->map(function ($msgId) use ($authId, $clearedAt) {
            return [
                'user_id'    => $authId,
                'message_id' => $msgId,
                'created_at' => $clearedAt,
                'updated_at' => $clearedAt,
            ];
        })->toArray();

        if (!empty($deletions)) {
            MessageUserDeletion::upsert($deletions, ['user_id', 'message_id'], ['updated_at']);
        }

        return response()->json([
            'success'    => true,
            'message'    => "Chat with {$partner->name} deleted for you.",
            'partner_id' => $partner->id,
            'cleared_at' => $clearedAt->toISOString(),
        ]);
    }

    /**
     * Toggle reaction on a message (thumbs up, heart, laugh, wow, sad, pray).
     */
    public function toggleReaction(Request $request, Message $message): JsonResponse
    {
        $authId = Auth::id();

        // Anti-IDOR Authorization: User must be a participant in this conversation
        if ((int) $message->sender_id !== (int) $authId && (int) $message->receiver_id !== (int) $authId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You cannot react to messages in a conversation you are not part of.'
            ], 403);
        }

        if ($message->is_unsent) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot react to an unsent message.'
            ], 422);
        }

        $validated = $request->validate([
            'reaction' => ['required', 'string', 'in:' . implode(',', array_keys(MessageReaction::VALID_REACTIONS))],
        ]);

        $existing = MessageReaction::where('message_id', $message->id)
            ->where('user_id', $authId)
            ->where('reaction', $validated['reaction'])
            ->first();

        if ($existing) {
            $existing->delete();
            $action = 'removed';
        } else {
            MessageReaction::create([
                'message_id' => $message->id,
                'user_id'    => $authId,
                'reaction'   => $validated['reaction'],
            ]);
            $action = 'added';
        }

        // Touch message updated_at so polling clients receive the updated reaction state
        $message->touch();

        return response()->json([
            'success'    => true,
            'action'     => $action,
            'message_id' => $message->id,
            'reactions'  => $message->fresh(['reactions'])->getReactionsSummary($authId),
        ]);
    }

    /**
     * Toggle Do Not Disturb (DND) mode for the authenticated user.
     */
    public function toggleDnd(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $user->dnd_enabled = !$user->dnd_enabled;
        $user->save();

        return response()->json([
            'success'     => true,
            'dnd_enabled' => (bool) $user->dnd_enabled,
            'message'     => $user->dnd_enabled ? 'Do Not Disturb (DND) turned on.' : 'Do Not Disturb (DND) turned off.',
        ]);
    }
}
