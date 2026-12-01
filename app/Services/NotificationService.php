<?php

namespace App\Services;

use App\Models\User;
use App\Models\SystemNotification;
use App\Models\Message;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

class NotificationService
{
    /**
     * Dispatch a unified system notification to a specific user.
     */
    public static function send(
        User $user,
        string $title,
        string $message,
        string $category = 'system',
        string $priority = 'normal',
        ?string $actionUrl = null,
        ?string $senderName = 'CCA Administration',
        ?string $senderRole = 'admin',
        ?string $icon = null
    ): SystemNotification {
        $notification = new SystemNotification();
        $notification->id = (string) Str::uuid();
        $notification->type = 'App\Notifications\SystemAlert';
        $notification->notifiable_type = get_class($user);
        $notification->notifiable_id = $user->id;
        $notification->data = [
            'title'       => $title,
            'message'     => $message,
            'category'    => $category,
            'priority'    => $priority,
            'action_url'  => SystemNotification::normalizeActionUrl($actionUrl),
            'sender_name' => $senderName,
            'sender_role' => $senderRole,
            'icon'        => $icon ?? SystemNotification::ICONS[$category] ?? 'bell',
        ];
        $notification->read_at = null;
        $notification->created_at = now();
        $notification->updated_at = now();
        $notification->save();

        return $notification;
    }

    /**
     * Dispatch notifications in bulk to a list of users or a role.
     */
    public static function broadcastToRole(
        string $role,
        string $title,
        string $message,
        string $category = 'announcement',
        string $priority = 'normal',
        ?string $actionUrl = null,
        ?string $senderName = 'CCA Administration'
    ): int {
        $users = User::where('role', $role)->get();
        $count = 0;

        foreach ($users as $user) {
            self::send($user, $title, $message, $category, $priority, $actionUrl, $senderName);
            $count++;
        }

        return $count;
    }

    /**
     * Retrieve aggregated feed (System Notifications + Direct Messages) for topbar & notifications center.
     */
    public static function getFeed(
        User $user,
        ?string $category = null,
        ?string $status = null,
        int $limit = 50
    ): array {
        $items = collect();

        // 1. Fetch System Notifications
        $query = SystemNotification::where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user));

        // Strict role filtering: financial/billing collection notices are strictly for parent accounts
        if ($user->role === 'student') {
            $query->where(function ($q) {
                $q->whereNull('data->category')
                  ->orWhereNotIn('data->category', ['billing', 'finance']);
            });
        }

        if ($status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($status === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($category && $category !== 'all' && $category !== 'message') {
            $query->whereJsonContains('data->category', $category);
        }

        $notifications = $query->latest()->limit($limit)->get();
        foreach ($notifications as $notif) {
            $items->push($notif->toFeedArray());
        }

        // 2. Fetch Direct Unread/Recent Messages (Unified into notification stream)
        if (!$category || $category === 'all' || $category === 'message') {
            $msgQuery = Message::with('sender')
                ->where('receiver_id', $user->id);

            if ($status === 'unread') {
                $msgQuery->where('is_read', false);
            }

            $messages = $msgQuery->latest()->limit(15)->get();

            foreach ($messages as $msg) {
                $senderName = $msg->sender->name ?? 'User';
                $actionUrl = self::resolveMessageActionUrl($user, $msg);

                $items->push([
                    'id'           => 'msg_' . $msg->id,
                    'type'         => 'message',
                    'title'        => 'Direct Message from ' . $senderName,
                    'message'      => $msg->message_text,
                    'category'     => 'message',
                    'priority'     => 'normal',
                    'icon'         => 'message-square',
                    'accent_color' => '#9333ea',
                    'action_url'   => $actionUrl,
                    'sender_name'  => $senderName,
                    'sender_role'  => $msg->sender->role ?? 'user',
                    'is_read'      => (bool) $msg->is_read,
                    'created_at'   => $msg->created_at ? $msg->created_at->toIso8601String() : now()->toIso8601String(),
                    'time_ago'     => $msg->created_at ? $msg->created_at->diffForHumans() : 'Just now',
                ]);
            }
        }

        // 3. Sort merged items by created_at descending
        $sorted = $items->sortByDesc('created_at')->values();

        // 4. Calculate total unread count
        $unreadSystemQuery = SystemNotification::where('notifiable_id', $user->id)
            ->whereNull('read_at');

        if ($user->role === 'student') {
            $unreadSystemQuery->where(function ($q) {
                $q->whereNull('data->category')
                  ->orWhereNotIn('data->category', ['billing', 'finance']);
            });
        }

        $unreadSystem = $unreadSystemQuery->count();

        $unreadMsgs = Message::where('receiver_id', $user->id)
            ->where('is_read', false)
            ->count();

        $totalUnread = $unreadSystem + $unreadMsgs;

        return [
            'total'        => $sorted->count(),
            'unread_count' => $totalUnread,
            'items'        => $sorted->take($limit)->all(),
        ];
    }

    /**
     * Get real-time unread count.
     */
    public static function getUnreadCount(User $user): int
    {
        $unreadSystemQuery = SystemNotification::where('notifiable_id', $user->id)
            ->whereNull('read_at');

        if ($user->role === 'student') {
            $unreadSystemQuery->where(function ($q) {
                $q->whereNull('data->category')
                  ->orWhereNotIn('data->category', ['billing', 'finance']);
            });
        }

        $unreadSystem = $unreadSystemQuery->count();

        $unreadMsgs = Message::where('receiver_id', $user->id)
            ->where('is_read', false)
            ->count();

        return $unreadSystem + $unreadMsgs;
    }

    /**
     * Mark single notification as read.
     */
    public static function markAsRead(string $id, User $user): bool
    {
        if (str_starts_with($id, 'msg_')) {
            $msgId = str_replace('msg_', '', $id);
            return (bool) Message::where('id', $msgId)->where('receiver_id', $user->id)->update(['is_read' => true]);
        }

        return (bool) SystemNotification::where('id', $id)
            ->where('notifiable_id', $user->id)
            ->update(['read_at' => now()]);
    }

    /**
     * Toggle read status.
     */
    public static function toggleRead(string $id, User $user): bool
    {
        if (str_starts_with($id, 'msg_')) {
            $msgId = str_replace('msg_', '', $id);
            $msg = Message::where('id', $msgId)->where('receiver_id', $user->id)->first();
            if ($msg) {
                $msg->is_read = !$msg->is_read;
                $msg->save();
                return $msg->is_read;
            }
            return false;
        }

        $notif = SystemNotification::where('id', $id)->where('notifiable_id', $user->id)->first();
        if ($notif) {
            $notif->read_at = $notif->read_at ? null : now();
            $notif->save();
            return !is_null($notif->read_at);
        }

        return false;
    }

    /**
     * Mark all notifications as read for user.
     */
    public static function markAllAsRead(User $user): int
    {
        $sysCount = SystemNotification::where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $msgCount = Message::where('receiver_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return $sysCount + $msgCount;
    }

    /**
     * Clear all read notifications for user.
     */
    public static function clearAllRead(User $user): int
    {
        return SystemNotification::where('notifiable_id', $user->id)
            ->whereNotNull('read_at')
            ->delete();
    }

    /**
     * Resolve target chat route URL for direct messages.
     */
    private static function resolveMessageActionUrl(User $user, Message $msg): string
    {
        if ($user->isParent()) {
            return route('parent.messages.index', ['teacher_id' => $msg->sender_id], false);
        }
        if ($user->isTeacher()) {
            return route('teacher.messages.index', ['parent_id' => $msg->sender_id], false);
        }
        if ($user->isAdmin()) {
            return route('admin.messages.index', ['user_id' => $msg->sender_id], false);
        }

        return route('notifications.index', [], false);
    }
}
