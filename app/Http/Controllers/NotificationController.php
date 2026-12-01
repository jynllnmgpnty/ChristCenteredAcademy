<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use App\Models\SystemNotification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Display the full Notifications Center page.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $category = $request->query('category', 'all');
        $status   = $request->query('status', 'all');

        $feed = NotificationService::getFeed($user, $category, $status, limit: 50);

        // Gather category stats for user
        $stats = [
            'total'        => $feed['total'],
            'unread'       => NotificationService::getUnreadCount($user),
            'academic'     => SystemNotification::where('notifiable_id', $user->id)->whereJsonContains('data->category', 'academic')->count(),
            'billing'      => SystemNotification::where('notifiable_id', $user->id)->whereJsonContains('data->category', 'billing')->count(),
            'document'     => SystemNotification::where('notifiable_id', $user->id)->whereJsonContains('data->category', 'document')->count(),
            'announcement' => SystemNotification::where('notifiable_id', $user->id)->whereJsonContains('data->category', 'announcement')->count(),
        ];

        return view('notifications.index', [
            'notifications' => $feed['items'],
            'unreadCount'   => $feed['unread_count'],
            'currentFilter' => $category,
            'currentStatus' => $status,
            'stats'         => $stats,
        ]);
    }

    /**
     * Polling endpoint for real-time topbar notifications.
     */
    public function poll(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['unread_count' => 0, 'items' => []], 401);
        }

        $feed = NotificationService::getFeed($user, category: null, status: null, limit: 8);

        return response()->json([
            'unread_count' => $feed['unread_count'],
            'total'        => $feed['total'],
            'items'        => $feed['items'],
            'timestamp'    => now()->toIso8601String(),
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(string $id): JsonResponse
    {
        $user = Auth::user();
        $success = NotificationService::markAsRead($id, $user);

        return response()->json([
            'success'      => $success,
            'unread_count' => NotificationService::getUnreadCount($user),
        ]);
    }

    /**
     * Toggle read status.
     */
    public function toggleRead(string $id): JsonResponse
    {
        $user = Auth::user();
        $isRead = NotificationService::toggleRead($id, $user);

        return response()->json([
            'success'      => true,
            'is_read'      => $isRead,
            'unread_count' => NotificationService::getUnreadCount($user),
        ]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllRead(): JsonResponse
    {
        $user = Auth::user();
        $affected = NotificationService::markAllAsRead($user);

        return response()->json([
            'success'      => true,
            'affected'     => $affected,
            'unread_count' => 0,
        ]);
    }

    /**
     * Clear all read notifications.
     */
    public function clearRead(): JsonResponse
    {
        $user = Auth::user();
        $deleted = NotificationService::clearAllRead($user);

        return response()->json([
            'success' => true,
            'deleted' => $deleted,
        ]);
    }
}
