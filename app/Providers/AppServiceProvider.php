<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Safe WebAuthn Algorithm bindings (prevents RS1 deprecation halt & sodium missing error on localhost)
        if (class_exists(\Cose\Algorithm\ManagerFactory::class)) {
            $this->app->singleton(\Cose\Algorithm\ManagerFactory::class, function () {
                $factory = new \Cose\Algorithm\ManagerFactory();

                $algorithms = [
                    \Cose\Algorithm\Signature\RSA\RS256::class,
                    \Cose\Algorithm\Signature\RSA\RS384::class,
                    \Cose\Algorithm\Signature\RSA\RS512::class,
                    \Cose\Algorithm\Signature\RSA\PS256::class,
                    \Cose\Algorithm\Signature\RSA\PS384::class,
                    \Cose\Algorithm\Signature\RSA\PS512::class,
                    \Cose\Algorithm\Signature\ECDSA\ES256::class,
                    \Cose\Algorithm\Signature\ECDSA\ES256K::class,
                    \Cose\Algorithm\Signature\ECDSA\ES384::class,
                    \Cose\Algorithm\Signature\ECDSA\ES512::class,
                ];

                foreach ($algorithms as $algorithm) {
                    try {
                        if (class_exists($algorithm)) {
                            $factory->add((string) $algorithm::identifier(), new $algorithm());
                        }
                    } catch (\Throwable $e) {}
                }

                // Strictly confine deprecated SHA-1 / RS1 signature algorithm to local environment (FIND-03)
                if ($this->app->environment('local')) {
                    try {
                        if (class_exists(\Cose\Algorithm\Signature\RSA\RS1::class)) {
                            $factory->add(
                                (string) \Cose\Algorithm\Signature\RSA\RS1::identifier(),
                                new \Cose\Algorithm\Signature\RSA\RS1(acknowledgeInsecureAlgorithm: true)
                            );
                        }
                    } catch (\Throwable $e) {}
                }

                if (extension_loaded('sodium')) {
                    $eddsa = [
                        \Cose\Algorithm\Signature\EdDSA\Ed256::class,
                        \Cose\Algorithm\Signature\EdDSA\Ed512::class,
                        \Cose\Algorithm\Signature\EdDSA\Ed25519::class,
                        \Cose\Algorithm\Signature\EdDSA\EdDSA::class,
                    ];
                    foreach ($eddsa as $algorithm) {
                        try {
                            if (class_exists($algorithm)) {
                                $factory->add((string) $algorithm::identifier(), new $algorithm());
                            }
                        } catch (\Throwable $e) {}
                    }
                }

                return $factory;
            });

            $this->app->bind(\Cose\Algorithm\Manager::class, function ($app) {
                return $app[\Cose\Algorithm\ManagerFactory::class]
                    ->generate(...$app['config']->get('webauthn.public_key_credential_parameters'));
            });
        }

        if (class_exists(\Webauthn\CeremonyStep\CeremonyStepManagerFactory::class)) {
            $this->app->extend(\Webauthn\CeremonyStep\CeremonyStepManagerFactory::class, function ($factory, $app) {
                try {
                    $hosts = ['localhost', '127.0.0.1'];
                    $configuredHost = parse_url((string) config('app.url'), PHP_URL_HOST);
                    if ($configuredHost) {
                        $hosts[] = $configuredHost;
                    }
                    if ($app->environment('local')) {
                        $hosts[] = $app->make('request')->host();
                    }
                    $factory->setSecuredRelyingPartyId(array_unique($hosts));
                } catch (\Throwable $e) {}
                return $factory;
            });
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (!$this->app->environment('local') && ($this->app->environment('production') || env('APP_ENV') === 'production' || str_contains((string) env('APP_URL', ''), 'https://'))) {
            \Illuminate\Support\Facades\URL::forceScheme('https');

            if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
                $_SERVER['HTTPS'] = 'on';
                request()->server->set('HTTPS', 'on');
            }
        }

        // Auto-heal missing storage directories on shared hosting
        $storagePaths = [
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('framework/cache/data'),
            storage_path('logs'),
        ];
        foreach ($storagePaths as $path) {
            if (!is_dir($path)) {
                @mkdir($path, 0775, true);
            }
        }

        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.cca');
        \Illuminate\Pagination\Paginator::defaultSimpleView('vendor.pagination.cca');

        // Prevent N+1 queries and silent attribute discards in local development and testing
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        $this->configureRateLimiting();
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        // 1. Hardened Login: Campus NAT safe + Student ID Number aware
        RateLimiter::for('login', function (Request $request) {
            $rawInput = trim((string) ($request->input('login') ?? $request->input('email') ?? ''));
            $identifier = Str::transliterate(Str::lower($rawInput));
            $compositeKey = $identifier . '|' . $request->ip();

            $redirectResponse = function (Request $request, array $headers) {
                $retryAfter = $headers['Retry-After'] ?? 60;
                $minutes = (int) max(1, ceil($retryAfter / 60));
                $message = "Too many login attempts. Please wait {$minutes} minute(s) before trying again.";

                $portal = $request->input('portal') ?: $request->query('portal');
                $fallbackUrl = $portal ? route('login', ['portal' => $portal]) : route('login');
                $previousUrl = url()->previous();
                $targetUrl = ($previousUrl && $previousUrl !== url()->current()) ? $previousUrl : $fallbackUrl;

                return redirect()->to($targetUrl)
                    ->withInput($request->only('login', 'email', 'remember', 'portal'))
                    ->with('error', $message)
                    ->withErrors([
                        'login' => $message,
                    ]);
            };

            $limits = [
                // Burst limit: 5 attempts/min for this specific user on this IP
                Limit::perMinute(5)->by('login_user_ip:' . $compositeKey)->response($redirectResponse),

                // Sustained limit: 20 attempts/hour for this specific user on this IP
                Limit::perHour(20)->by('login_user_ip_hr:' . $compositeKey)->response($redirectResponse),

                // High campus ceiling: Up to 50 attempts/min from the same IP (prevents campus NAT lockouts)
                Limit::perMinute(50)->by('login_ip:' . $request->ip())->response($redirectResponse),
            ];

            // Account-wide limit across all IPs (strictly guarded so empty inputs never collide)
            if ($identifier !== '') {
                $limits[] = Limit::perHour(30)->by('login_account:' . $identifier)->response($redirectResponse);
            }

            return $limits;
        });

        // 1b. Dedicated 2FA / WebAuthn Biometric Rate Limiter (FIND-01/02 isolation)
        // Isolated per user + IP so simultaneous logins across multiple devices do not pool into the same bucket
        $twoFactorLimiterCallback = function (Request $request) {
            $userKey = $request->user()?->id ?: $request->input('email') ?: 'guest';
            $compositeTwoFactorKey = $userKey . '|' . $request->ip();

            return Limit::perMinute(60)->by('two_factor_auth:' . $compositeTwoFactorKey)->response(function (Request $request, array $headers) {
                $retryAfter = $headers['Retry-After'] ?? 60;
                $minutes = (int) max(1, ceil($retryAfter / 60));
                $message = "Too many verification attempts. Please wait {$minutes} minute(s) before trying again.";

                if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                    return response()->json([
                        'message' => $message,
                        'retry_after' => $retryAfter,
                    ], 429);
                }

                return back()
                    ->with('error', $message)
                    ->withErrors(['login' => $message]);
            });
        };

        RateLimiter::for('webauthn-login', $twoFactorLimiterCallback);
        RateLimiter::for('2fa', $twoFactorLimiterCallback);

        // 2. Forgot Password (Protects SMTP reputation & prevents email enumeration)
        RateLimiter::for('forgot-password', function (Request $request) {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));

            return [
                Limit::perMinute(3)->by('forgot_ip:' . $request->ip()),
                Limit::perHour(10)->by('forgot_ip_hr:' . $request->ip()),
                Limit::perHour(3)->by('forgot_email:' . $email),
            ];
        });

        // 3. Password Reset Submission (Tokens)
        RateLimiter::for('reset-password', function (Request $request) {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));
            $key = 'reset:' . $email . '|' . $request->ip();

            return [
                Limit::perMinute(5)->by($key),
                Limit::perHour(15)->by($key),
            ];
        });

        // 4. Contact Form & Chatbot Handoff
        RateLimiter::for('contact', function (Request $request) {
            return [
                Limit::perMinute(2)->by('contact_min:' . $request->ip()),
                Limit::perHour(5)->by('contact_hr:' . $request->ip()),
            ];
        });

        // 5. Gemini AI Chatbot (Multi-tier: Burst + Hourly Quota)
        RateLimiter::for('chatbot', function (Request $request) {
            $sessionKey = $request->input('conversationId')
                ?: ($request->hasSession() ? $request->session()->getId() : ($request->cookie(config('session.cookie')) ?: 'guest_client'));

            $clientKey = 'chatbot_client:' . $sessionKey . '|' . $request->ip();

            return [
                Limit::perMinute(8)->by($clientKey)->response(function (Request $request, array $headers) {
                    $retryAfter = $headers['Retry-After'] ?? 60;
                    return response()->json([
                        'reply'         => "⏳ **Mabilis po ang inyong pagpapadala ng mensahe / You're sending messages too quickly.**\n\n"
                            . "Pakiusap pong maghintay nang mga **{$retryAfter} segundo** bago magpadala muli ng tanong. Salamat po sa inyong pasensya! 😊",
                        'answer'        => "You are sending messages too quickly. Please wait {$retryAfter} seconds before submitting another inquiry.",
                        'isRateLimited' => true,
                        'retryAfter'    => (int) $retryAfter,
                        'offerHandoff'  => false,
                        'suggestions'   => [
                            'Admission Requirements',
                            'Tuition & Fees',
                            'Academic Programs',
                        ],
                        'intent'        => 'rate_limited',
                        'resolved'      => false,
                    ], 429, $headers);
                }),
                Limit::perHour(60)->by($clientKey)->response(function (Request $request, array $headers) {
                    $retryMins = max(1, (int) ceil(($headers['Retry-After'] ?? 3600) / 60));
                    return response()->json([
                        'reply'         => "⏳ **Naabot na po ang orasang limitasyon ng mga katanungan / Hourly inquiry limit reached.**\n\n"
                            . "Pakiusap pong maghintay nang mga **{$retryMins} minuto** bago magpatuloy, o maaari po kayong makipag-ugnayan sa aming opisina o mag-Live Chat sa aming administrator. Salamat po! 😊",
                        'answer'        => "Hourly inquiry limit reached. Please wait {$retryMins} minutes before continuing or contact an administrator via Live Chat.",
                        'isRateLimited' => true,
                        'retryAfter'    => (int) ($headers['Retry-After'] ?? 3600),
                        'offerHandoff'  => true,
                        'suggestions'   => [
                            '💬 Live Chat with Admin',
                            'Contact School Office',
                        ],
                        'intent'        => 'hourly_rate_limited',
                        'resolved'      => false,
                    ], 429, $headers);
                }),
                Limit::perMinute(30)->by('chatbot_global_ip:' . $request->ip()),
            ];
        });

        // 6. Live Chat Transfer & Polling Limits
        RateLimiter::for('chat-transfer-action', function (Request $request) {
            $sessionKey = $request->hasSession() ? $request->session()->getId() : 'stateless';
            return [
                Limit::perMinutes(5, 2)->by('xfer_action:' . $sessionKey . '|' . $request->ip()),
                Limit::perHour(6)->by('xfer_action_hr:' . $sessionKey . '|' . $request->ip()),
            ];
        });

        RateLimiter::for('chat-transfer-poll', function (Request $request) {
            $sessionKey = $request->hasSession() ? $request->session()->getId() : 'stateless';
            return Limit::perMinute(25)->by('xfer_poll:' . $sessionKey . '|' . $request->ip());
        });

        RateLimiter::for('chat-transfer-message', function (Request $request) {
            $sessionKey = $request->hasSession() ? $request->session()->getId() : 'stateless';
            return [
                Limit::perMinute(15)->by('xfer_msg:' . $sessionKey . '|' . $request->ip()),
                Limit::perHour(200)->by('xfer_msg_hr:' . $sessionKey . '|' . $request->ip()),
            ];
        });

        // 7. Official Document Requests (Students & Parents)
        RateLimiter::for('document-requests', function (Request $request) {
            $key = 'doc_req:' . (optional($request->user())->id ?: $request->ip());
            return [
                Limit::perMinutes(10, 3)->by($key),
                Limit::perDay(10)->by($key),
            ];
        });

        // 8. Admin Reports & Exports
        RateLimiter::for('exports', function (Request $request) {
            $key = 'admin_export:' . (optional($request->user())->id ?: $request->ip());
            return [
                Limit::perMinute(3)->by($key),
                Limit::perHour(30)->by($key),
            ];
        });
    }
}
