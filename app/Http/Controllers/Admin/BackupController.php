<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemBackup;
use App\Services\AuditLogger;
use App\Services\Backup\BackupService;
use App\Services\Backup\RecoveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    /**
     * Create an on-demand database or full system backup.
     */
    public function create(Request $request, BackupService $backupService)
    {
        $validated = $request->validate([
            'type' => 'required|in:database,full',
            'note' => 'nullable|string|max:255',
        ]);

        try {
            $backup = $backupService->createBackup(
                $validated['type'],
                $validated['note'] ?? null,
                Auth::id()
            );

            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('success', "Backup '{$backup->filename}' ({$backup->formatted_size}) was generated successfully.");
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('error', 'Backup creation failed: ' . $e->getMessage());
        }
    }

    /**
     * Safely stream backup archive for download.
     */
    public function download(SystemBackup $backup)
    {
        if (!$backup->fileExists()) {
            return back()->with('error', 'The requested backup file does not exist on disk.');
        }

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log(
                'BACKUP_DOWNLOADED',
                "Admin downloaded backup archive '{$backup->filename}' ({$backup->formatted_size}).",
                ['backup_id' => $backup->id, 'filename' => $backup->filename]
            );
        }

        return Storage::disk($backup->disk)->download($backup->path, $backup->filename);
    }

    /**
     * Upload and register an external backup snapshot file.
     */
    public function upload(Request $request, BackupService $backupService)
    {
        $request->validate([
            'backup_file' => 'required|file|max:524288', // Max 512MB
            'note' => 'nullable|string|max:255',
        ]);

        $uploadedFile = $request->file('backup_file');
        $extension = strtolower($uploadedFile->getClientOriginalExtension());
        $isGz = str_ends_with(strtolower($uploadedFile->getClientOriginalName()), '.sql.gz');

        if (!in_array($extension, ['sql', 'zip', 'gz'], true) && !$isGz) {
            return back()->with('error', 'Invalid file type. Supported formats: .sql, .sql.gz, or .zip archive.');
        }

        // Security: Verify header signatures/magic bytes to prevent masked binaries
        $realPath = $uploadedFile->getRealPath();
        $handle = @fopen($realPath, 'rb');
        $magicBytes = $handle ? (string) fread($handle, 4) : '';
        if ($handle) {
            fclose($handle);
        }

        $isValidArchive = false;
        if ($extension === 'zip' && str_starts_with($magicBytes, 'PK')) {
            $isValidArchive = true;
        } elseif (($extension === 'gz' || $isGz) && str_starts_with($magicBytes, "\x1f\x8b")) {
            $isValidArchive = true;
        } elseif ($extension === 'sql') {
            // Plain text SQL dump check: must not be executable binary (ELF/PE) and must be printable text
            $isValidArchive = mb_check_encoding($magicBytes, 'UTF-8') && !str_starts_with($magicBytes, "\x7fELF") && !str_starts_with($magicBytes, "MZ");
        }

        if (!$isValidArchive) {
            return back()->with('error', 'Security validation failed: File content does not match the expected archive or SQL dump format.');
        }

        try {
            $backup = $backupService->importExternalBackup(
                $uploadedFile,
                $request->input('note'),
                Auth::id()
            );

            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('success', "External archive '{$backup->filename}' uploaded and registered successfully.");
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('error', 'Failed to import backup archive: ' . $e->getMessage());
        }
    }

    /**
     * Delete a backup archive with administrator password verification.
     */
    public function destroy(Request $request, SystemBackup $backup, BackupService $backupService)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        if (!Hash::check($request->password, Auth::user()->password)) {
            return back()->with('error', 'Security verification failed: Incorrect administrator password.');
        }

        try {
            $filename = $backup->filename;
            $backupService->deleteBackup($backup);

            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('success', "Backup '{$filename}' has been permanently deleted.");
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('error', 'Failed to delete backup: ' . $e->getMessage());
        }
    }

    /**
     * Restore system database and files from selected snapshot with strict safeguards.
     */
    public function restore(Request $request, SystemBackup $backup, RecoveryService $recoveryService)
    {
        $request->validate([
            'password' => 'required|string',
            'confirmation_code' => 'required|string',
        ]);

        // Sudo password verification
        if (!Hash::check($request->password, Auth::user()->password)) {
            return back()->with('error', 'Security verification failed: Incorrect administrator password.');
        }

        // Exact uppercase confirmation verification
        if (trim($request->confirmation_code) !== 'RESTORE') {
            return back()->with('error', 'Action cancelled: You must type RESTORE in capital letters to confirm restoration.');
        }

        $createSafetySnapshot = $request->boolean('safety_snapshot', true);

        try {
            $result = $recoveryService->restoreBackup(
                $backup,
                Auth::id(),
                $createSafetySnapshot
            );

            $msg = $result['message'];
            if (!empty($result['safety_snapshot'])) {
                $msg .= " (A safety snapshot '{$result['safety_snapshot']}' was created prior to restoration).";
            }

            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('error', 'Restoration encountered an error: ' . $e->getMessage());
        }
    }

    /**
     * Manually trigger retention policy cleanup.
     */
    public function prune(BackupService $backupService)
    {
        try {
            $count = $backupService->pruneBackups();
            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('success', "Pruning completed. Removed {$count} expired backup archive(s).");
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.index', ['tab' => 'backup'])
                ->with('error', 'Pruning failed: ' . $e->getMessage());
        }
    }
}
