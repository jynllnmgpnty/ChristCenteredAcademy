<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use LaravelWebauthn\Facades\Webauthn;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebauthnVerified
{
    /**
     * Allowed routes when WebAuthn 2FA verification is pending.
     *
     * @var list<string>
     */
    protected array $allowedRouteNames = [
        'webauthn.login',
        'webauthn.auth',
        'webauthn.auth.options',
        'logout',
        'clear.rate.limit',
    ];

    /**
     * Handle an incoming request.
     * Ensure users with registered WebAuthn credentials pass 2FA verification before accessing portal dashboards.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->hasWebauthnEnabled() && ! Webauthn::check()) {
                $routeName = $request->route()?->getName();

                // If already on an allowed route or webauthn ceremony endpoint, allow passage
                if (
                    in_array($routeName, $this->allowedRouteNames, true) ||
                    $request->is('webauthn*', 'logout*', 'clear-rate-limit')
                ) {
                    return $next($request);
                }

                if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                    return response()->json([
                        'message' => 'Two-Factor Authentication (Biometrics) verification is required.',
                        'requires_2fa' => true,
                        'redirect' => route('webauthn.login'),
                    ], 403);
                }

                // Preserve intended destination URL if not set
                if (! session()->has('url.intended')) {
                    session()->put('url.intended', $request->fullUrl());
                }

                return redirect()->route('webauthn.login');
            }
        }

        return $next($request);
    }
}
