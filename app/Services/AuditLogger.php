<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /**
     * Log a user action to the database in real-time.
     *
     * @param string $action The action key (e.g. LOGIN, LOGOUT, UPDATE_GRADE, SECURITY_ALERT)
     * @param string $description A human-readable description of what happened.
     * @param array $payload Additional context data.
     * @return AuditLog
     */
    public static function log(string $action, string $description, array $payload = []): AuditLog
    {
        $user = Auth::user();

        return AuditLog::create([
            'user_id' => $user ? $user->id : null,
            'user_name' => $user ? $user->name : 'Guest User',
            'user_role' => $user ? $user->role : 'guest',
            'action' => $action,
            'description' => $description,
            'ip_address' => Request::ip() ?? '127.0.0.1',
            'user_agent' => Request::header('User-Agent') ?? 'Unknown',
            'payload' => $payload,
            'created_at' => now(),
        ]);
    }
}
