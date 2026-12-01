<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountSettingsController extends Controller
{
    /**
     * Display the Account Settings and 2FA management screen.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        try {
            $webauthnKeys = $user ? $user->webauthnKeys()->latest()->get() : collect();
        } catch (\Throwable $e) {
            $webauthnKeys = collect();
        }

        $portalMeta = match ($user->role) {
            'admin'   => ['name' => 'Administrator', 'badge' => 'Admin Portal', 'color' => '#cf0707', 'dashboard_route' => 'admin.dashboard'],
            'teacher' => ['name' => 'Faculty / Teacher', 'badge' => 'Faculty Portal', 'color' => '#143a91', 'dashboard_route' => 'teacher.dashboard'],
            'student' => ['name' => 'Student', 'badge' => 'Student Portal', 'color' => '#07095a', 'dashboard_route' => 'student.dashboard'],
            'parent'  => ['name' => 'Parent / Guardian', 'badge' => 'Parent Portal', 'color' => '#d4a843', 'dashboard_route' => 'parent.dashboard'],
            default   => ['name' => 'Portal User', 'badge' => 'Portal', 'color' => '#07095a', 'dashboard_route' => 'home'],
        };

        return view('settings.index', compact('user', 'webauthnKeys', 'portalMeta'));
    }

    /**
     * Delete a single registered WebAuthn device.
     */
    public function destroyWebauthn(Request $request, int $id)
    {
        $user = Auth::user();
        $key = $user->webauthnKeys()->where('id', $id)->first();

        if (!$key) {
            return back()->with('error', 'Device authenticator not found or already removed.');
        }

        $deviceName = $key->name ?: 'Biometric Authenticator';
        $key->delete();

        AuditLogger::log(
            'SECURITY_2FA_DEVICE_REMOVED',
            "User {$user->email} removed WebAuthn 2FA device: {$deviceName}."
        );

        $remaining = $user->webauthnKeys()->count();
        $msg = $remaining > 0
            ? "Device '{$deviceName}' removed. You have {$remaining} registered device(s) remaining."
            : "Device '{$deviceName}' removed. Biometric 2FA is now deactivated for your account.";

        return back()->with('success', $msg);
    }

    /**
     * Clear all registered WebAuthn devices to disable 2FA.
     */
    public function clearAllWebauthn(Request $request)
    {
        $user = Auth::user();
        $count = $user->webauthnKeys()->count();

        if ($count === 0) {
            return back()->with('info', 'No active 2FA devices found on your account.');
        }

        $user->webauthnKeys()->delete();

        AuditLogger::log(
            'SECURITY_2FA_DISABLED',
            "User {$user->email} deactivated Two-Factor Authentication (removed {$count} device(s))."
        );

        return back()->with('success', 'Two-Factor Authentication has been successfully deactivated.');
    }

    /**
     * Emergency administrator reset of a user's 2FA credentials.
     */
    public function adminResetUserWebauthn(Request $request, int $userId)
    {
        $admin = Auth::user();
        if ($admin->role !== 'admin') {
            abort(403, 'Access denied.');
        }

        $targetUser = \App\Models\User::findOrFail($userId);
        $count = $targetUser->webauthnKeys()->count();

        if ($count === 0) {
            return back()->with('info', "User {$targetUser->name} does not have active 2FA devices registered.");
        }

        $targetUser->webauthnKeys()->delete();

        AuditLogger::log(
            'SECURITY_ADMIN_RESET_2FA',
            "Administrator {$admin->email} reset 2FA credentials for user {$targetUser->email} (removed {$count} device(s)).",
            ['admin_id' => $admin->id, 'target_user_id' => $targetUser->id]
        );

        return back()->with('success', "Two-Factor Authentication has been reset for {$targetUser->name}. All {$count} biometric device(s) have been removed.");
    }
}
