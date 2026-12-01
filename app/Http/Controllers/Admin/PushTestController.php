<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\GeneralAnnouncementPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PushTestController extends Controller
{
    /**
     * Send a test Web Push notification to a chosen user (Admin-only).
     */
    public function sendTestPush(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $targetUser = isset($validated['user_id'])
            ? User::findOrFail($validated['user_id'])
            : $request->user();

        $subCount = $targetUser->pushSubscriptions()->count();
        if ($subCount === 0) {
            return response()->json([
                'success' => false,
                'message' => "User {$targetUser->name} does not have an active push subscription on any device.",
            ], 422);
        }

        $targetUrl = match ($targetUser->role) {
            'parent'  => route('parent.dashboard', [], false),
            'student' => route('student.dashboard', [], false),
            'teacher' => route('teacher.dashboard', [], false),
            'admin'   => route('admin.dashboard', [], false),
            default   => '/',
        };

        try {
            $targetUser->notifyNow(new GeneralAnnouncementPush(
                "Test push notification for {$targetUser->name}",
                $targetUrl
            ));

            return response()->json([
                'success' => true,
                'message' => "Test push notification sent to {$targetUser->name} ({$subCount} device(s)).",
            ]);
        } catch (\Throwable $e) {
            Log::warning("Admin test web push failed: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to dispatch test push notification.',
            ], 500);
        }
    }
}

