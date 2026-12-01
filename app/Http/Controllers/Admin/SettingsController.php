<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemBackup;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /**
     * Display unified System Settings and Disaster Recovery console.
     */
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'backup');

        // Backup Archives
        $backups = SystemBackup::with(['creator', 'restorer'])
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $totalBackupsCount = SystemBackup::count();
        $totalBackupSizeBytes = SystemBackup::sum('size_bytes');
        $lastBackup = SystemBackup::latest('created_at')->first();
        $lastRestored = SystemBackup::whereNotNull('restored_at')->latest('restored_at')->first();

        // Database Size calculation (PostgreSQL / Supabase & SQLite)
        $dbSizeBytes = 0;
        $connectionName = config('database.default');
        $dbName = config("database.connections.{$connectionName}.database");
        try {
            $driver = DB::connection()->getDriverName();
            if ($driver === 'pgsql') {
                $sizeRow = DB::selectOne('SELECT pg_database_size(current_database()) AS db_size');
                $dbSizeBytes = (int) ($sizeRow->db_size ?? 0);
            } elseif ($driver === 'sqlite' && $dbName && $dbName !== ':memory:' && file_exists($dbName)) {
                $dbSizeBytes = (int) filesize($dbName);
            }
        } catch (\Throwable $e) {
            $dbSizeBytes = 0;
        }

        // System Server Diagnostics
        $systemInfo = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'os' => PHP_OS_FAMILY . ' (' . PHP_OS . ')',
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'PHP CLI / Built-in',
            'database_connection' => $connectionName,
            'database_name' => $dbName ?: 'postgres',
            'database_size_formatted' => $this->formatBytes($dbSizeBytes),
            'environment' => app()->environment(),
            'debug_mode' => config('app.debug') ? 'Enabled' : 'Disabled',
            'timezone' => config('app.timezone', 'Asia/Manila'),
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'queue_driver' => config('queue.default'),
            'mail_driver' => config('mail.default'),
            'max_execution_time' => ini_get('max_execution_time') . 's',
            'memory_limit' => ini_get('memory_limit'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
        ];

        $user = Auth::user();
        try {
            $webauthnKeys = $user ? $user->webauthnKeys()->latest()->get() : collect();
        } catch (\Throwable $e) {
            $webauthnKeys = collect();
        }

        return view('admin.settings.index', compact(
            'activeTab',
            'backups',
            'totalBackupsCount',
            'totalBackupSizeBytes',
            'lastBackup',
            'lastRestored',
            'systemInfo',
            'user',
            'webauthnKeys'
        ));
    }

    /**
     * Purge framework runtime, config, route, and view caches.
     */
    public function clearCache(Request $request)
    {
        try {
            Artisan::call('optimize:clear');

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log(
                    'SYSTEM_CACHE_CLEARED',
                    'Administrator flushed framework config, view, and route caches.'
                );
            }

            return redirect()->route('admin.settings.index', ['tab' => 'maintenance'])
                ->with('success', 'Application cache and compiled artifacts were successfully cleared.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.index', ['tab' => 'maintenance'])
                ->with('error', 'Failed to clear system cache: ' . $e->getMessage());
        }
    }

    /**
     * Helper to format raw bytes into human readable format.
     */
    protected function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $b = (float) $bytes;
        while ($b >= 1024 && $i < count($units) - 1) {
            $b /= 1024;
            $i++;
        }
        return round($b, 2) . ' ' . $units[$i];
    }
}
