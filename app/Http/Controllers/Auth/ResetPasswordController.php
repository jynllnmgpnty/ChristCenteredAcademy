<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ResetPasswordController extends Controller
{
    /**
     * Display the password reset form for the given token.
     */
    public function showResetForm(Request $request, string $token)
    {
        $email = $request->query('email', '');
        return view('auth.passwords.reset', compact('token', 'email'));
    }

    /**
     * Reset the given user's password.
     */
    public function reset(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|string',
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
            'cf-turnstile-response' => [
                Rule::when(!app()->environment('testing') || config('services.turnstile.testing_enabled', false), ['required']),
                new Turnstile,
            ],
        ], [
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        // 1. Fetch token record from password_reset_tokens
        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (!$record) {
            return back()->withErrors(['email' => 'This password reset link is invalid or has expired. Please request a new one.'])->withInput();
        }

        // 2. Verify token expiry (60 minutes)
        if (Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();
            return back()->withErrors(['email' => 'This password reset link has expired. For security, links are only valid for 60 minutes.'])->withInput();
        }

        // 3. Verify token authenticity
        if (!Hash::check($validated['token'], $record->token)) {
            return back()->withErrors(['email' => 'Invalid reset token provided. Please request a new link.'])->withInput();
        }

        // 4. Update User Password
        $user = User::where('email', $validated['email'])
            ->orWhere('student_id_number', $validated['email'])
            ->first();
        if (!$user) {
            return back()->withErrors(['email' => 'User account not found.'])->withInput();
        }

        $user->password = Hash::make($validated['password']);
        $user->must_change_password = false;
        $user->save();

        // 5. Invalidate the token
        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        if (class_exists(\App\Services\AuditLogger::class)) {
            $identifier = $user->email ?: $user->student_id_number;
            \App\Services\AuditLogger::log('password_reset_completed', "Password reset completed successfully for {$user->name} ({$identifier}).");
        }

        $portal = $user->role;
        return redirect()->route('login', ['portal' => $portal])->with(
            'success',
            'Your password has been reset successfully! You can now log in using your new password.'
        );
    }
}
