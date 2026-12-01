<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class EnsurePasswordIsChanged
{
    /**
     * Handle an incoming request.
     * Ensure users with temporary passwords change their password before accessing portal dashboards.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->must_change_password) {
                // Allowed routes during mandatory password change
                $allowedRouteNames = [
                    'password.change',
                    'password.change.update',
                    'logout',
                ];

                if (!in_array($request->route()?->getName(), $allowedRouteNames, true)) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => 'Password change required before accessing portal features.',
                            'redirect' => route('password.change'),
                        ], 403);
                    }

                    return redirect()->route('password.change')->with(
                        'warning',
                        'Security Alert: You are logged in with a temporary password. You must change your password to a strong personal password before proceeding.'
                    );
                }
            }
        }

        return $next($request);
    }
}
