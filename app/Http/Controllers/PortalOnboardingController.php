<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalOnboardingController extends Controller
{
    /**
     * Dismiss the portal tutorial popup.
     * When permanent=true (user checked "Don't show this again"), stamps onboarding_dismissed_at.
     * When permanent=false (user closed with X/Got It without checking), closes only on current screen.
     */
    public function dismiss(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'permanent' => 'nullable|boolean',
        ]);

        $permanent = (bool) ($validated['permanent'] ?? false);

        // Suppress tutorial popup for the remainder of this session across all other pages
        session(['onboarding_popup_closed_session' => true]);

        if ($permanent && $request->user()) {
            $request->user()->forceFill([
                'onboarding_dismissed_at' => now(),
            ])->saveQuietly();
        }

        return response()->json([
            'ok' => true,
            'permanent' => $permanent,
        ]);
    }
}

