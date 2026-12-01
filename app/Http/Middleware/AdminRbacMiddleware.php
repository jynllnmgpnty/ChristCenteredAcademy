<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class AdminRbacMiddleware
{
    /**
     * Handle an incoming request for role-based admin module authorization.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$permissions
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized portal access.');
        }

        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            return redirect()->route('login')->withErrors(['email' => 'Your account is disabled.']);
        }

        // If user is super admin, grant unconditional access
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // If specific permissions are requested, verify that the user has at least one
        if (!empty($permissions)) {
            $hasAccess = false;
            foreach ($permissions as $permission) {
                // Support comma-separated strings inside a single parameter
                $individualPermissions = explode(',', $permission);
                foreach ($individualPermissions as $perm) {
                    if ($user->hasAdminPermission(trim($perm))) {
                        $hasAccess = true;
                        break 2;
                    }
                }
            }

            if (!$hasAccess) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Access Denied: You do not have permission to perform this administrative action.',
                    ], 403);
                }

                $firstPerm = trim($permissions[0]);
                $moduleLabel = \App\Models\User::ADMIN_MODULE_DEFINITIONS[$firstPerm]['label'] ?? 'this module';

                return redirect()->route('admin.dashboard')->with(
                    'error',
                    "Access Denied: Your administrative account ({$user->admin_role_title}) does not have permission to access {$moduleLabel}."
                );
            }
        }

        return $next($request);
    }
}
