<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES', '*');
        $proxies = ($trustedProxies === '*' || $trustedProxies === null || $trustedProxies === '') 
            ? '*' 
            : array_map('trim', explode(',', (string) $trustedProxies));

        $middleware->trustProxies(
            at: $proxies,
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR |
                \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST |
                \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT |
                \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO |
                \Illuminate\Http\Request::HEADER_X_FORWARDED_AWS_ELB
        );

        $middleware->validateCsrfTokens(except: [
            'api/chatbot/query',
            'api/chat',
            'api/chatbot/handoff',
            'api/chatbot/transfer/*',
            'api/mcp',
        ]);

        $middleware->appendToGroup('web', [
            \App\Http\Middleware\SecurityHeadersMiddleware::class,
            \App\Http\Middleware\EnsurePasswordIsChanged::class,
            \App\Http\Middleware\UpdateUserActivityMiddleware::class,
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'parent.profile' => \App\Http\Middleware\ParentAccessMiddleware::class,
            'admin.can' => \App\Http\Middleware\AdminRbacMiddleware::class,
            'must.change.password' => \App\Http\Middleware\EnsurePasswordIsChanged::class,
            'prevent.concurrent.exports' => \App\Http\Middleware\PreventConcurrentExportsMiddleware::class,
            'webauthn.verified' => \App\Http\Middleware\EnsureWebauthnVerified::class,
        ]);

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if ($request->is('parent*') || $request->routeIs('parent.*')) {
                return route('login', ['portal' => 'parent']);
            }
            if ($request->is('student*') || $request->routeIs('student.*')) {
                return route('login', ['portal' => 'student']);
            }
            if ($request->is('teacher*') || $request->routeIs('teacher.*')) {
                return route('login', ['portal' => 'teacher']);
            }
            if ($request->is('admin*') || $request->routeIs('admin.*')) {
                return route('login', ['portal' => 'admin']);
            }
            return route('login');
        });

        $middleware->redirectUsersTo(function (\Illuminate\Http\Request $request) {
            $user = $request->user();
            return match ($user?->role) {
                'admin'   => route('admin.dashboard'),
                'teacher' => route('teacher.dashboard'),
                'student' => route('student.dashboard'),
                'parent'  => route('parent.dashboard'),
                default   => '/',
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Intercept 429 on Login, WebAuthn, and Logout routes
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, \Illuminate\Http\Request $request) {
            if ($request->is('logout*') || $request->routeIs('logout*')) {
                return redirect('/')->with('info', 'You have been logged out successfully.');
            }

            if ($request->is('login*') || $request->routeIs('login*')) {
                $retryAfter = $e->getHeaders()['Retry-After'] ?? 60;
                $minutes = (int) max(1, ceil($retryAfter / 60));
                $message = "Too many attempts. Please wait {$minutes} minute(s) before trying again.";

                if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                    return response()->json([
                        'message' => $message,
                        'retry_after' => $retryAfter,
                    ], 429);
                }

                $portal = $request->input('portal') ?: $request->query('portal') ?: ($request->segment(2) ?? null);
                $fallbackUrl = $portal ? route('login', ['portal' => $portal]) : route('login');
                $previousUrl = url()->previous();
                $targetUrl = ($previousUrl && $previousUrl !== url()->current()) ? $previousUrl : $fallbackUrl;

                $redirect = redirect()->to($targetUrl);

                if ($request->hasSession()) {
                    if (! $redirect->getSession()) {
                        $redirect->setSession($request->session());
                    }
                    $redirect->withInput($request->except(['password', 'password_confirmation', '_token']))
                        ->with('error', $message)
                        ->withErrors(['login' => $message]);
                }

                return $redirect;
            }

            if (! $request->expectsJson() && ! $request->isXmlHttpRequest()) {
                return response()->view('errors.429', ['exception' => $e], 429);
            }

            return null;
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, \Illuminate\Http\Request $request) {
            if ($e->status === 429) {
                if ($request->is('logout*') || $request->routeIs('logout*')) {
                    return redirect('/')->with('info', 'You have been logged out successfully.');
                }

                if ($request->is('login*') || $request->routeIs('login*')) {
                    $message = $e->validator->errors()->first() ?: 'Too many attempts. Please wait 1 minute(s) before trying again.';

                    if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                        return response()->json([
                            'message' => $message,
                            'errors' => $e->errors(),
                        ], 429);
                    }

                    $portal = $request->input('portal') ?: $request->query('portal') ?: ($request->segment(2) ?? null);
                    $fallbackUrl = $portal ? route('login', ['portal' => $portal]) : route('login');
                    $previousUrl = url()->previous();
                    $targetUrl = ($previousUrl && $previousUrl !== url()->current()) ? $previousUrl : $fallbackUrl;

                    $redirect = redirect()->to($targetUrl);

                    if ($request->hasSession()) {
                        if (! $redirect->getSession()) {
                            $redirect->setSession($request->session());
                        }
                        $redirect->withInput($request->except(['password', 'password_confirmation', '_token']))
                            ->with('error', $message)
                            ->withErrors(['login' => $message]);
                    }

                    return $redirect;
                }

                if (! $request->expectsJson() && ! $request->isXmlHttpRequest()) {
                    return response()->view('errors.429', ['exception' => $e], 429);
                }
            }

            return null;
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() === 429) {
                if ($request->is('logout*') || $request->routeIs('logout*')) {
                    return redirect('/')->with('info', 'You have been logged out successfully.');
                }

                if ($request->is('login*') || $request->routeIs('login*') || $request->is('webauthn*')) {
                    $retryAfter = $e->getHeaders()['Retry-After'] ?? 60;
                    $minutes = (int) max(1, ceil($retryAfter / 60));
                    $message = "Too many attempts. Please wait {$minutes} minute(s) before trying again.";

                    if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                        return response()->json([
                            'message' => $message,
                            'retry_after' => $retryAfter,
                        ], 429);
                    }

                    $portal = $request->input('portal') ?: $request->query('portal') ?: ($request->segment(2) ?? null);
                    $fallbackUrl = $portal ? route('login', ['portal' => $portal]) : route('login');
                    $previousUrl = url()->previous();
                    $targetUrl = ($previousUrl && $previousUrl !== url()->current()) ? $previousUrl : $fallbackUrl;

                    $redirect = redirect()->to($targetUrl);

                    if ($request->hasSession()) {
                        if (! $redirect->getSession()) {
                            $redirect->setSession($request->session());
                        }
                        $redirect->withInput($request->except(['password', 'password_confirmation', '_token']))
                            ->with('error', $message)
                            ->withErrors(['login' => $message]);
                    }

                    return $redirect;
                }

                if (! $request->expectsJson() && ! $request->isXmlHttpRequest()) {
                    return response()->view('errors.429', ['exception' => $e], 429);
                }
                return null;
            }

            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'CSRF token mismatch or your session has expired. Please refresh and try again.',
                ], 419);
            }

            $portal = $request->input('portal');
            $loginUrl = $portal ? route('login', ['portal' => $portal]) : route('login');
            $previousUrl = url()->previous();
            $targetUrl = ($previousUrl && $previousUrl !== url()->current()) ? $previousUrl : $loginUrl;

            $redirect = redirect()->to($targetUrl);

            if ($request->hasSession()) {
                if (! $redirect->getSession()) {
                    $redirect->setSession($request->session());
                }
                $redirect->withInput($request->except(['password', 'password_confirmation', '_token']))
                    ->with('error', 'Your session expired or timed out. Please try logging in again.');
            }

            return $redirect;
        });
    })->create();
