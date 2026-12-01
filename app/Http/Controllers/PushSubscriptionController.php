<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /**
     * Store or update a Web Push subscription for the authenticated user.
     * Supports multiple devices per user (keyed by unique endpoint).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint'         => ['required', 'string', 'url', 'max:500'],
            'keys.p256dh'      => ['nullable', 'string', 'max:255'],
            'keys.auth'        => ['nullable', 'string', 'max:255'],
            'public_key'       => ['nullable', 'string', 'max:255'],
            'auth_token'       => ['nullable', 'string', 'max:255'],
            'contentEncoding'  => ['nullable', 'string', 'max:64'],
            'content_encoding' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $publicKey = $validated['keys']['p256dh'] ?? ($validated['public_key'] ?? null);
        $authToken = $validated['keys']['auth'] ?? ($validated['auth_token'] ?? null);
        $contentEncoding = $validated['contentEncoding'] ?? ($validated['content_encoding'] ?? 'aesgcm');

        $subscription = $user->updatePushSubscription(
            $validated['endpoint'],
            $publicKey,
            $authToken,
            $contentEncoding
        );

        return response()->json([
            'success'         => true,
            'message'         => 'Phone push notifications enabled for this device.',
            'subscription_id' => $subscription->id,
        ]);
    }

    /**
     * Remove a Web Push subscription for the authenticated user's current device.
     */
    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'url', 'max:500'],
        ]);

        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $user->deletePushSubscription($validated['endpoint']);

        return response()->json([
            'success' => true,
            'message' => 'Phone push notifications disabled for this device.',
        ]);
    }
}

