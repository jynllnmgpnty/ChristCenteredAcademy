<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LoginController extends Controller
{
    /**
     * Show the application's login form or portal selection screen.
     */
    public function showLoginForm(Request $request, $portal = null)
    {
        $portal = strtolower($portal ?: $request->query('portal', ''));

        // Normalize portal identifier
        $portalMap = [
            'student'  => 'student',
            'parent'   => 'parent',
            'parents'  => 'parent',
            'teacher'  => 'teacher',
            'faculty'  => 'teacher',
            'admin'    => 'admin',
        ];

        $activePortal = $portalMap[$portal] ?? null;

        return view('auth.login', compact('activePortal'));
    }

    /**
     * Handle a login request to the application.
     */
    public function login(Request $request)
    {
        $loginInput = trim($request->input('login') ?? $request->input('email') ?? '');
        
        $request->validate([
            'login'    => ['required_without:email'],
            'email'    => ['required_without:login'],
            'password' => ['required'],
            'terms'    => [
                Rule::when(!app()->environment('testing') || $request->has('test_enforce_terms'), ['accepted']),
            ],
            'cf-turnstile-response' => [
                Rule::when(!app()->environment('testing') || config('services.turnstile.testing_enabled', false), ['required']),
                new Turnstile,
            ],
        ], [
            'terms.accepted' => 'Please check the box to agree to the Terms and Conditions and acknowledge the Privacy Policy before signing in.',
        ]);

        $remember = $request->boolean('remember');
        $password = $request->input('password');

        // Deterministic User Lookup: Exact match on student_id_number, email, username, or full name
        $user = \App\Models\User::where('student_id_number', $loginInput)
            ->orWhere(function ($query) use ($loginInput) {
                if ($loginInput !== '' && !str_contains($loginInput, '@')) {
                    $cleaned = str_replace('-', '', $loginInput);
                    $query->whereRaw("REPLACE(student_id_number, '-', '') = ?", [$cleaned]);
                }
            })
            ->orWhere('email', $loginInput)
            ->orWhere('name', $loginInput)
            ->orWhere(function ($query) use ($loginInput) {
                if ($loginInput !== '' && !str_contains($loginInput, '@')) {
                    $query->where('email', $loginInput . '@ccalipacity.edu.ph')
                          ->orWhere('email', $loginInput . '@cca.edu.ph');
                }
            })
            ->orWhere(function ($query) use ($loginInput) {
                if ($loginInput !== '') {
                    $concatSql = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite'
                        ? "LOWER(first_name || ' ' || last_name)"
                        : "LOWER(CONCAT(first_name, ' ', last_name))";
                    $query->whereRaw("{$concatSql} = ?", [strtolower(trim($loginInput))]);
                }
            })
            ->first();

        $authenticated = false;

        if ($user && \Illuminate\Support\Facades\Hash::check($password, $user->password)) {
            Auth::login($user, $remember);
            $authenticated = true;
        } else {
            // Standard fallback credential attempt
            $loginField = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
            $credentials = [$loginField => $loginInput, 'password' => $password];

            if (Auth::attempt($credentials, $remember) || ($loginField === 'name' && Auth::attempt(['student_id_number' => $loginInput, 'password' => $password], $remember))) {
                $user = Auth::user();
                $authenticated = true;
            }
        }

        if ($authenticated && $user) {
            $request->session()->regenerate();
            $request->session()->forget('onboarding_popup_closed_session');

            if (!$user->is_active) {
                Auth::logout();
                return back()
                    ->with('error', 'Your account has been deactivated. Please contact the administrator.')
                    ->withErrors(['login' => 'Account deactivated.'])
                    ->onlyInput('login');
            }

            // Strict Portal-Role Validation
            $portal = strtolower($request->input('portal', ''));
            $portalMap = [
                'student' => 'student',
                'parent'  => 'parent',
                'parents' => 'parent',
                'teacher' => 'teacher',
                'faculty' => 'teacher',
                'admin'   => 'admin',
            ];

            $expectedRole = $portalMap[$portal] ?? null;

            if ($expectedRole && $user->role !== $expectedRole) {
                $attemptedRole = $user->role;
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $portalDisplayNames = [
                    'student' => 'Student',
                    'parent'  => 'Parents',
                    'teacher' => 'Faculty',
                    'admin'   => 'Admin',
                ];

                $portalName = $portalDisplayNames[$expectedRole] ?? ucfirst($expectedRole);
                $userRoleName = $portalDisplayNames[$attemptedRole] ?? ucfirst($attemptedRole);

                \App\Services\AuditLogger::log(
                    'SECURITY_ALERT',
                    "Cross-portal login blocked: User {$user->email} ({$userRoleName}) attempted to log in through the {$portalName} Portal.",
                    ['user_id' => $user->id, 'attempted_portal' => $portal, 'actual_role' => $attemptedRole]
                );

                return back()
                    ->with('error', 'Invalid credentials for this portal.')
                    ->withErrors(['login' => 'Invalid credentials for this portal.'])
                    ->onlyInput('login');
            }

            \Illuminate\Support\Facades\Cache::put('user-online-' . $user->id, true, now()->addMinutes(3));
            $user->timestamps = false;
            $loginMetaUpdates = ['last_seen_at' => now()];
            if (is_null($user->onboarding_started_at) && is_null($user->last_seen_at)) {
                $loginMetaUpdates['onboarding_started_at'] = now();
            }
            $user->forceFill($loginMetaUpdates)->saveQuietly();

            // Comprehensive rate limiter clearing for this user across all possible login identifiers
            $ip = $request->ip();
            $rawIdentifiers = array_unique(array_filter([
                $request->input('login'),
                $request->input('email'),
                $user->email,
                $user->student_id_number ?? null,
                !empty($user->student_id_number) ? str_replace('-', '', $user->student_id_number) : null,
                $user->name,
            ]));

            foreach ($rawIdentifiers as $rawId) {
                $identifier = \Illuminate\Support\Str::transliterate(\Illuminate\Support\Str::lower($rawId));
                $compositeKey = $identifier . '|' . $ip;
                $keysToClear = [
                    'login_user_ip:' . $compositeKey,
                    'login_user_ip_hr:' . $compositeKey,
                    'login_account:' . $identifier,
                ];
                foreach ($keysToClear as $k) {
                    \Illuminate\Support\Facades\RateLimiter::clear(md5('login' . $k));
                    \Illuminate\Support\Facades\RateLimiter::clear('login:' . $k);
                    \Illuminate\Support\Facades\RateLimiter::clear($k);
                }
            }

            \Illuminate\Support\Facades\RateLimiter::clear(md5('login' . 'login_ip:' . $ip));
            \Illuminate\Support\Facades\RateLimiter::clear('login:login_ip:' . $ip);
            \Illuminate\Support\Facades\RateLimiter::clear('login_ip:' . $ip);

            // Two-Factor Authentication (WebAuthn / Passkeys) Interception
            if ($user->hasWebauthnEnabled()) {
                \App\Services\AuditLogger::log(
                    '2FA_CHALLENGE',
                    "User {$user->email} passed password verification. Biometric 2FA challenge issued.",
                    ['user_id' => $user->id, 'role' => $user->role]
                );

                $targetUrl = match ($user->role) {
                    'admin'   => route('admin.dashboard'),
                    'teacher' => route('teacher.dashboard'),
                    'student' => route('student.dashboard'),
                    'parent'  => route('parent.dashboard'),
                    default   => url('/'),
                };
                session()->put('url.intended', $targetUrl);

                return redirect()->route('webauthn.login');
            }

            \App\Services\AuditLogger::log(
                'LOGIN',
                $user->role === 'admin' 
                    ? 'Administrator logged in successfully.' 
                    : ucfirst($user->role) . ' ' . $user->name . ' logged in successfully.'
            );

            return $this->redirectBasedOnRole($user)
                ->with('success', 'Welcome back, ' . ($user->first_name ?? $user->name) . '! You are now logged in.');
        }

        \App\Services\AuditLogger::log(
            'SECURITY_ALERT',
            'Failed login attempt detected for: ' . $loginInput,
            ['attempted_login' => $loginInput]
        );

        return back()
            ->with('error', 'Invalid credentials. Please verify your login details and try again.')
            ->withErrors(['login' => 'The provided credentials do not match our records.'])
            ->onlyInput('login');
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        $isTimeout = $request->query('reason') === 'timeout' || $request->input('reason') === 'timeout';

        if ($user) {
            \Illuminate\Support\Facades\Cache::forget('user-online-' . $user->id);
            $user->timestamps = false;
            $user->forceFill(['last_seen_at' => now()->subMinutes(10)])->saveQuietly();

            \App\Services\AuditLogger::log(
                'LOGOUT',
                ucfirst($user->role) . ' ' . $user->name . ($isTimeout ? ' logged out due to session inactivity timeout.' : ' logged out successfully.')
            );

            // Clear user rate limit counters so subsequent login starts fresh
            $ip = $request->ip();
            $rawIdentifiers = array_unique(array_filter([
                $user->email,
                $user->student_id_number ?? null,
                !empty($user->student_id_number) ? str_replace('-', '', $user->student_id_number) : null,
                $user->name,
            ]));

            foreach ($rawIdentifiers as $rawId) {
                $identifier = \Illuminate\Support\Str::transliterate(\Illuminate\Support\Str::lower($rawId));
                $compositeKey = $identifier . '|' . $ip;
                $keysToClear = [
                    'login_user_ip:' . $compositeKey,
                    'login_user_ip_hr:' . $compositeKey,
                    'login_account:' . $identifier,
                ];
                foreach ($keysToClear as $k) {
                    \Illuminate\Support\Facades\RateLimiter::clear(md5('login' . $k));
                    \Illuminate\Support\Facades\RateLimiter::clear('login:' . $k);
                    \Illuminate\Support\Facades\RateLimiter::clear($k);
                }
            }
        }

        Auth::logout();

        // Clear IP rate limit counters on logout so next login starts completely fresh
        $ip = $request->ip();
        \Illuminate\Support\Facades\RateLimiter::clear(md5('login' . 'login_ip:' . $ip));
        \Illuminate\Support\Facades\RateLimiter::clear('login:login_ip:' . $ip);
        \Illuminate\Support\Facades\RateLimiter::clear('login_ip:' . $ip);

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $flashMessage = $isTimeout
            ? 'Your session expired due to 5 minutes of inactivity to protect your account. Please sign in again.'
            : 'You have been logged out successfully. See you again!';

        return redirect('/')->with('info', $flashMessage);
    }

    /**
     * Determine where to redirect the user after login based on their role.
     */
    protected function redirectBasedOnRole($user)
    {
        $defaultRoute = match (true) {
            $user->isAdmin()   => route('admin.dashboard'),
            $user->isTeacher() => route('teacher.profile.index'),
            $user->isStudent() => route('student.dashboard'),
            $user->isParent()  => route('parent.dashboard'),
            default            => url('/'),
        };

        // If an intended destination URL was captured prior to login
        $intendedUrl = session()->get('url.intended');
        if ($intendedUrl) {
            $intendedPath = parse_url($intendedUrl, PHP_URL_PATH) ?? '';
            // Security verification: ensure intended URL strictly belongs to the user's authenticated portal perimeter
            $isAuthorizedRolePath = match ($user->role) {
                'admin'   => str_starts_with($intendedPath, '/admin'),
                'teacher' => str_starts_with($intendedPath, '/teacher'),
                'student' => str_starts_with($intendedPath, '/student'),
                'parent'  => str_starts_with($intendedPath, '/parent'),
                default   => false,
            };

            if ($isAuthorizedRolePath) {
                return redirect()->intended($defaultRoute);
            }

            session()->forget('url.intended');
        }

        return redirect()->intended($defaultRoute);
    }
}

