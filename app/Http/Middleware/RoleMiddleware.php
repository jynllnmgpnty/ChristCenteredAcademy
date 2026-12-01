<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $roleAliases = [
            'faculty' => 'teacher',
            'parents' => 'parent',
        ];

        $expectedRole = $roleAliases[$role] ?? $role;

        if (!Auth::check() || (Auth::user()->role !== $expectedRole && Auth::user()->role !== $role)) {
            abort(403, 'Unauthorized access.');
        }

        if (!Auth::user()->is_active) {
            Auth::logout();
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your account is disabled.'], 403);
            }
            return redirect()->route('login')->withErrors(['email' => 'Your account is disabled.']);
        }

        return $next($request);
    }
}
