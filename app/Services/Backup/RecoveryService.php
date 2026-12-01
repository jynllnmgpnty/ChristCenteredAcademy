<?php

namespace App\Services\Backup;

use App\Models\SystemBackup;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class RecoveryService
{
    protected DatabaseDumper $dumper;
    protected BackupService $backupService;

    public function __construct(DatabaseDumper $dumper, BackupService $backupService)
    {
        $this->dumper = $dumper;
        $this->backupService = $backupService;
    }

    /**
     * Safely restore application database and files from a verified backup snapshot.
     *
     * @param SystemBackup $backup
     * @param int|null $userId
     * @param bool $createSafetySnapshot
     * @return array
     */
    public function restoreBackup(SystemBackup $backup, ?int $userId = null, bool $createSafetySnapshot = true): array
    {
        $filePath = $backup->full_path;

        if (!file_exists($filePath)) {
            throw new \RuntimeException("Backup archive file not found on disk at: {$filePath}");
        }

        // Integrity Check
        if (!empty($backup->checksum_sha256)) {
            $currentHash = hash_file('sha256', $filePath);
            if ($currentHash !== $backup->checksum_sha256) {
                Log::warning("Backup integrity warning: Checksum mismatch on #{$backup->id} (Expected: {$backup->checksum_sha256}, Got: {$currentHash})");
            }
        }

        $safetySnapshot = null;
        if ($createSafetySnapshot && config('backup.auto_snapshot_before_restore', true)) {
            try {
                $safetySnapshot = $this->backupService->createBackup(
                    'database',
                    "Auto-safety snapshot before restoring #{$backup->id} ({$backup->filename})",
                    $userId
                );
            } catch (\Throwable $e) {
                Log::error("Failed to create pre-restore safety snapshot: " . $e->getMessage());
                // Proceed or abort? For safety, we log error
            }
        }

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log(
                'RECOVERY_INITIATED',
                "Admin initiated restoration from backup '{$backup->filename}' (ID: {$backup->id}).",
                [
                    'backup_id' => $backup->id,
                    'filename' => $backup->filename,
                    'type' => $backup->type,
                    'safety_snapshot_id' => $safetySnapshot?->id,
                ]
            );
        }

        $isDown = false;
        try {
            // Enable maintenance mode during restore if in production or non-local
            if (app()->environment('production')) {
                Artisan::call('down', [
                    '--refresh' => 15,
                    '--secret' => 'cca-system-recovery-secret',
                ]);
                $isDown = true;
            }

            if ($backup->type === 'full') {
                $this->restoreFullArchive($filePath);
            } else {
                $this->dumper->restore($filePath);
            }

            // Post-restore optimization & cache flush
            try {
                Artisan::call('optimize:clear');
            } catch (\Throwable $e) {
                Log::warning('Optimize clear after restore encountered non-fatal notice: ' . $e->getMessage());
            }

            $backup->update([
                'restored_at' => now(),
                'restored_by' => $userId,
            ]);

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log(
                    'RECOVERY_COMPLETED',
                    "Database and system state successfully restored from snapshot '{$backup->filename}'.",
                    ['backup_id' => $backup->id]
                );
            }

            return [
                'success' => true,
                'message' => "Successfully restored system state from backup '{$backup->filename}'.",
                'safety_snapshot' => $safetySnapshot?->filename,
            ];
        } catch (\Throwable $e) {
            Log::critical("DISASTER RECOVERY RESTORE ERROR: " . $e->getMessage(), [
                'backup_id' => $backup->id,
                'trace' => $e->getTraceAsString(),
            ]);

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log(
                    'RECOVERY_FAILED',
                    "Disaster recovery restore attempt failed for '{$backup->filename}': " . $e->getMessage(),
                    ['backup_id' => $backup->id, 'error' => $e->getMessage()]
                );
            }

            throw new \RuntimeException("Restoration failed: " . $e->getMessage(), 0, $e);
        } finally {
            if ($isDown) {
                Artisan::call('up');
            }
        }
    }

    /**
     * Restore a full zip archive (Database SQL + Media uploads).
     */
    protected function restoreFullArchive(string $zipFilePath): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipFilePath) !== true) {
            throw new \RuntimeException("Unable to open full backup zip archive: {$zipFilePath}");
        }

        $extractTemp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cca_extract_' . uniqid();
        @mkdir($extractTemp, 0755, true);

        // Security: Defend against Zip Slip path traversal attacks
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $entryName = $stat['name'] ?? '';
            if (
                str_contains($entryName, '..') ||
                str_starts_with($entryName, '/') ||
                str_starts_with($entryName, '\\') ||
                str_contains($entryName, "\0")
            ) {
                $zip->close();
                $this->cleanTempDirectory($extractTemp);
                throw new \RuntimeException("Zip archive integrity check failed: Detected suspicious path traversal entry '{$entryName}'.");
            }
        }

        $zip->extractTo($extractTemp);
        $zip->close();

        // 1. Restore Database SQL
        $sqlGzCandidates = [
            $extractTemp . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'database.sql.gz',
            $extractTemp . DIRECTORY_SEPARATOR . 'database.sql.gz',
            $extractTemp . DIRECTORY_SEPARATOR . 'database.sql',
        ];

        $restoredDb = false;
        foreach ($sqlGzCandidates as $cand) {
            if (file_exists($cand)) {
                $this->dumper->restore($cand);
                $restoredDb = true;
                break;
            }
        }

        if (!$restoredDb) {
            $this->cleanTempDirectory($extractTemp);
            throw new \RuntimeException("Full backup archive is corrupted or missing database dump.");
        }

        // 2. Restore Storage Media (e.g. storage_media/public -> storage/app/public)
        $extractedMedia = $extractTemp . DIRECTORY_SEPARATOR . 'storage_media' . DIRECTORY_SEPARATOR . 'public';
        if (is_dir($extractedMedia)) {
            $targetMedia = storage_path('app/public');
            $this->copyDirectoryRecursive($extractedMedia, $targetMedia);
        }

        $this->cleanTempDirectory($extractTemp);
    }

    /**
     * Helper to recursively copy directories during restoration.
     */
    protected function copyDirectoryRecursive(string $src, string $dst): void
    {
        if (!is_dir($dst)) {
            @mkdir($dst, 0755, true);
        }

        $dir = opendir($src);
        while (($file = readdir($dir)) !== false) {
            if ($file === '.' || $file === '..') continue;

            $srcFile = $src . DIRECTORY_SEPARATOR . $file;
            $dstFile = $dst . DIRECTORY_SEPARATOR . $file;

            if (is_dir($srcFile)) {
                $this->copyDirectoryRecursive($srcFile, $dstFile);
            } else {
                @copy($srcFile, $dstFile);
            }
        }
        closedir($dir);
    }

    /**
     * Helper to clean up temporary extraction directory.
     */
    protected function cleanTempDirectory(string $dir): void
    {
        if (!is_dir($dir)) return;

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? $this->cleanTempDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
