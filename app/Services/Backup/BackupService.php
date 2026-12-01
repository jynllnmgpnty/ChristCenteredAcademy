<?php

namespace App\Services\Backup;

use App\Models\SystemBackup;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupService
{
    protected DatabaseDumper $dumper;

    public function __construct(DatabaseDumper $dumper)
    {
        $this->dumper = $dumper;
    }

    /**
     * Create a new system or database backup snapshot.
     *
     * @param string $type 'database' or 'full'
     * @param string|null $note Administrative note or tag
     * @param int|null $userId Initiating administrator user ID
     */
    public function createBackup(string $type = 'database', ?string $note = null, ?int $userId = null): SystemBackup
    {
        $diskName = config('backup.disk', 'local');
        $directory = config('backup.directory', 'backups');
        $timestamp = date('Y-m-d_His');

        $disk = Storage::disk($diskName);
        $disk->makeDirectory($directory);

        if ($type === 'full') {
            $filename = "cca_full_backup_{$timestamp}.zip";
            $relativePath = "{$directory}/full/{$filename}";
            $absolutePath = $disk->path($relativePath);

            $this->createFullArchive($absolutePath);
        } else {
            $type = 'database';
            $filename = "cca_db_backup_{$timestamp}.sql.gz";
            $relativePath = "{$directory}/database/{$filename}";
            $absolutePath = $disk->path($relativePath);

            $this->dumper->dump($absolutePath, true);
        }

        if (!file_exists($absolutePath) || filesize($absolutePath) === 0) {
            throw new \RuntimeException("Backup generated empty file or failed to write to: {$absolutePath}");
        }

        $sizeBytes = filesize($absolutePath);
        $checksum = hash_file('sha256', $absolutePath);

        $backup = SystemBackup::create([
            'filename' => $filename,
            'disk' => $diskName,
            'path' => $relativePath,
            'type' => $type,
            'size_bytes' => $sizeBytes,
            'checksum_sha256' => $checksum,
            'status' => 'completed',
            'created_by' => $userId,
            'note' => $note,
        ]);

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log(
                'BACKUP_CREATED',
                "Created {$type} backup '{$filename}' (" . $backup->formatted_size . ").",
                [
                    'backup_id' => $backup->id,
                    'type' => $type,
                    'size' => $sizeBytes,
                    'checksum' => $checksum,
                ]
            );
        }

        // Apply retention pruning in background
        $this->pruneBackups();

        return $backup;
    }

    /**
     * Create full zip bundle containing database dump and public media assets.
     */
    protected function createFullArchive(string $destZipPath): void
    {
        $zipDir = dirname($destZipPath);
        if (!is_dir($zipDir)) {
            @mkdir($zipDir, 0755, true);
        }

        $tempSqlGz = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cca_bundle_db_' . uniqid() . '.sql.gz';
        $this->dumper->dump($tempSqlGz, true);

        $zip = new ZipArchive();
        if ($zip->open($destZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            if (file_exists($tempSqlGz)) @unlink($tempSqlGz);
            throw new \RuntimeException("Unable to create zip archive at: {$destZipPath}");
        }

        // Add database dump into root of archive
        $zip->addFile($tempSqlGz, 'database/database.sql.gz');

        // Add uploaded media & assets
        $mediaDirs = config('backup.storage_media_paths', ['app/public']);
        foreach ($mediaDirs as $subPath) {
            $absPath = storage_path($subPath);
            if (is_dir($absPath)) {
                $this->addFolderToZip($zip, $absPath, 'storage_media/' . basename($subPath));
            }
        }

        $zip->close();
        if (file_exists($tempSqlGz)) {
            @unlink($tempSqlGz);
        }
    }

    /**
     * Recursively add a folder to ZipArchive.
     */
    protected function addFolderToZip(ZipArchive $zip, string $folder, string $zipPath): void
    {
        $dir = opendir($folder);
        if (!$dir) return;

        while (($file = readdir($dir)) !== false) {
            if ($file === '.' || $file === '..') continue;

            $fullPath = $folder . DIRECTORY_SEPARATOR . $file;
            $localZipPath = $zipPath . '/' . $file;

            if (is_dir($fullPath)) {
                $this->addFolderToZip($zip, $fullPath, $localZipPath);
            } elseif (is_file($fullPath)) {
                $zip->addFile($fullPath, $localZipPath);
            }
        }

        closedir($dir);
    }

    /**
     * Safely delete a backup file and its database record.
     */
    public function deleteBackup(SystemBackup $backup): bool
    {
        $disk = Storage::disk($backup->disk);
        if ($disk->exists($backup->path)) {
            $disk->delete($backup->path);
        }

        $backupName = $backup->filename;
        $backupId = $backup->id;
        $backup->delete();

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log(
                'BACKUP_DELETED',
                "Deleted backup archive '{$backupName}' (ID: {$backupId}).",
                ['filename' => $backupName]
            );
        }

        return true;
    }

    /**
     * Store and register an externally uploaded backup file.
     */
    public function importExternalBackup(UploadedFile $file, ?string $note = null, ?int $userId = null): SystemBackup
    {
        $originalExt = strtolower($file->getClientOriginalExtension());
        $isGz = str_ends_with(strtolower($file->getClientOriginalName()), '.sql.gz');

        $type = 'database';
        if ($originalExt === 'zip') {
            $type = 'full';
        }

        $diskName = config('backup.disk', 'local');
        $directory = config('backup.directory', 'backups');
        $timestamp = date('Y-m-d_His');
        $cleanOriginalName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());

        $finalFilename = "imported_{$timestamp}_{$cleanOriginalName}";
        $subFolder = $type === 'full' ? 'full' : 'database';
        $relativePath = "{$directory}/{$subFolder}/{$finalFilename}";

        $disk = Storage::disk($diskName);
        $disk->putFileAs("{$directory}/{$subFolder}", $file, $finalFilename);

        $absPath = $disk->path($relativePath);
        $sizeBytes = filesize($absPath);
        $checksum = hash_file('sha256', $absPath);

        $backup = SystemBackup::create([
            'filename' => $finalFilename,
            'disk' => $diskName,
            'path' => $relativePath,
            'type' => $type,
            'size_bytes' => $sizeBytes,
            'checksum_sha256' => $checksum,
            'status' => 'completed',
            'created_by' => $userId,
            'note' => $note ?: 'Externally uploaded backup archive',
        ]);

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log(
                'BACKUP_IMPORTED',
                "Imported external backup '{$finalFilename}' (" . $backup->formatted_size . ").",
                [
                    'backup_id' => $backup->id,
                    'original_name' => $file->getClientOriginalName(),
                ]
            );
        }

        return $backup;
    }

    /**
     * Prune old backups based on retention policy while preserving latest minimum.
     */
    public function pruneBackups(): int
    {
        $retentionDays = config('backup.retention_days', 30);
        $minPreserved = config('backup.min_preserved', 3);

        $totalCount = SystemBackup::count();
        if ($totalCount <= $minPreserved) {
            return 0;
        }

        $preserveIds = SystemBackup::orderByDesc('created_at')
            ->limit($minPreserved)
            ->pluck('id')
            ->toArray();

        $cutoffDate = now()->subDays($retentionDays);

        $expiredBackups = SystemBackup::whereNotIn('id', $preserveIds)
            ->where('created_at', '<', $cutoffDate)
            ->get();

        $deletedCount = 0;
        foreach ($expiredBackups as $backup) {
            $this->deleteBackup($backup);
            $deletedCount++;
        }

        return $deletedCount;
    }
}
