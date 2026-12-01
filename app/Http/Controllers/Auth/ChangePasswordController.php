<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePasswordController extends Controller
{
    /**
     * Show the mandatory change password form.
     */
    public function showChangePasswordForm()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        return view('auth.passwords.change', compact('user'));
    }

    /**
     * Handle the change password submission.
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => [
                'required',
                'string',
                'different:current_password',
                'confirmed',
                Password::min(8)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'new_password.different' => 'Your new password must be different from your current temporary password.',
            'new_password.confirmed' => 'The password confirmation does not match.',
        ]);

        // Verify current/temporary password
        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'The provided current password does not match our records.',
            ]);
        }

        // Update password and clear temporary password flag
        $user->password = Hash::make($validated['new_password']);
        $user->must_change_password = false;
        $user->save();

        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log('password_changed', "User {$user->email} successfully updated their temporary password to a personal password.");
        }

        // Determine destination dashboard based on role
        $destination = match ($user->role) {
            'admin'   => route('admin.dashboard'),
            'teacher' => route('teacher.dashboard'),
            'parent'  => route('parent.dashboard'),
            default   => route('student.dashboard'),
        };

        return redirect($destination)->with(
            'success',
            'Your password has been changed successfully. You now have full access to your portal.'
        );
    }
}
