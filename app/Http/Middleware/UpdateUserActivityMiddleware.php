<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class UpdateUserActivityMiddleware
{
    /**
     * Handle an incoming request.
     * Keeps track of the authenticated user's online activity with minimal database overhead.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            $now = now();

            // Set fast cache key for 3 minutes
            Cache::put('user-online-' . $user->id, true, $now->copy()->addMinutes(3));

            // Throttle database write: touch last_seen_at at most once every 60 seconds
            if (!$user->last_seen_at || $user->last_seen_at->lt($now->copy()->subSeconds(60))) {
                $user->timestamps = false;
                $user->forceFill(['last_seen_at' => $now])->saveQuietly();
            }
        }

        return $next($request);
    }
}
