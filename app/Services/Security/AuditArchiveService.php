<?php

namespace App\Services\Security;

use App\Models\AuditLog;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class AuditArchiveService
{
    /**
     * Storage directory for audit archive packages.
     */
    public function getStoragePath(): string
    {
        $dir = storage_path('app/audit_archives');
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true, true);
        }
        return $dir;
    }

    /**
     * Calculate retention metrics and summary statistics for Audit Trails.
     */
    public function getRetentionMetrics(): array
    {
        $total = AuditLog::count();
        $oldest = AuditLog::min('created_at');
        $newest = AuditLog::max('created_at');

        $now = Carbon::now();

        $older30  = AuditLog::where('created_at', '<', $now->copy()->subDays(30))->count();
        $older60  = AuditLog::where('created_at', '<', $now->copy()->subDays(60))->count();
        $older90  = AuditLog::where('created_at', '<', $now->copy()->subDays(90))->count();
        $older180 = AuditLog::where('created_at', '<', $now->copy()->subDays(180))->count();
        $older365 = AuditLog::where('created_at', '<', $now->copy()->subDays(365))->count();

        $archives = $this->listArchives();
        $totalArchiveSize = array_sum(array_column($archives, 'size_bytes'));

        return [
            'total_active_logs'     => $total,
            'oldest_log_date'       => $oldest ? Carbon::parse($oldest) : null,
            'newest_log_date'       => $newest ? Carbon::parse($newest) : null,
            'count_older_30'        => $older30,
            'count_older_60'        => $older60,
            'count_older_90'        => $older90,
            'count_older_180'       => $older180,
            'count_older_365'       => $older365,
            'archives_count'        => count($archives),
            'archives_total_size'   => $this->formatBytes($totalArchiveSize),
            'archives_list'         => $archives,
        ];
    }

    /**
     * Archive older audit logs to a compressed, verified ZIP package, then purge from DB.
     *
     * @param string $policy '30_days', '60_days', '90_days', '180_days', '365_days', or 'custom'
     * @param string|null $customDate Cutoff date string if policy is 'custom'
     * @param string|null $notes Optional administrator audit notes
     * @return array
     */
    public function archiveAndPurge(string $policy, ?string $customDate = null, ?string $notes = null): array
    {
        $cutoff = $this->resolveCutoffDate($policy, $customDate);
        $policyLabel = $this->getPolicyLabel($policy, $cutoff);

        // Fetch logs older than cutoff
        $logs = AuditLog::where('created_at', '<', $cutoff)
            ->orderBy('id', 'asc')
            ->get();

        $count = $logs->count();
        if ($count === 0) {
            return [
                'success' => false,
                'message' => "No active audit logs found older than {$cutoff->format('F d, Y')} ({$policyLabel}). No records were purged.",
            ];
        }

        $recordIds = $logs->pluck('id')->all();
        $archiveDir = $this->getStoragePath();
        $timestamp = date('Ymd_His');
        $zipFilename = "audit_archive_{$timestamp}_{$count}logs.zip";
        $zipPath = $archiveDir . DIRECTORY_SEPARATOR . $zipFilename;

        // 1. Generate JSON Dump
        $jsonData = $logs->map(function ($log) {
            return [
                'id'          => $log->id,
                'user_id'     => $log->user_id,
                'user_name'   => $log->user_name,
                'user_role'   => $log->user_role,
                'action'      => $log->action,
                'description' => $log->description,
                'ip_address'  => $log->ip_address,
                'user_agent'  => $log->user_agent,
                'payload'     => $log->payload,
                'created_at'  => $log->created_at ? $log->created_at->toIso8601String() : null,
            ];
        })->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $jsonSha256 = hash('sha256', $jsonData);

        // 2. Generate CSV Dump
        $csvHandle = fopen('php://temp', 'r+');
        // UTF-8 BOM
        fputs($csvHandle, "\xEF\xBB\xBF");
        fputcsv($csvHandle, ['Log ID', 'Timestamp', 'User ID', 'User Name', 'User Role', 'Action', 'Description', 'IP Address', 'User Agent', 'Payload']);

        foreach ($logs as $log) {
            fputcsv($csvHandle, [
                $log->id,
                $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : 'N/A',
                $log->user_id ?: 'Guest',
                $this->sanitizeCsv($log->user_name),
                $log->user_role ?: 'guest',
                $this->sanitizeCsv($log->action),
                $this->sanitizeCsv($log->description),
                $log->ip_address ?: '127.0.0.1',
                $this->sanitizeCsv($log->user_agent),
                is_array($log->payload) ? json_encode($log->payload, JSON_UNESCAPED_SLASHES) : ($log->payload ?: ''),
            ]);
        }

        rewind($csvHandle);
        $csvData = stream_get_contents($csvHandle);
        fclose($csvHandle);

        $csvSha256 = hash('sha256', $csvData);

        // 3. Generate Manifest
        $user = Auth::user();
        $manifest = [
            'manifest_version'       => '1.0',
            'archive_file'           => $zipFilename,
            'generated_at'           => now()->toIso8601String(),
            'archived_by'            => [
                'id'    => $user ? $user->id : null,
                'name'  => $user ? $user->name : 'System Administrator',
                'role'  => $user ? $user->role : 'admin',
            ],
            'retention_policy'       => $policyLabel,
            'cutoff_date'            => $cutoff->toIso8601String(),
            'total_records_archived' => $count,
            'date_range'             => [
                'oldest_record_at' => $logs->min('created_at')?->toIso8601String(),
                'newest_record_at' => $logs->max('created_at')?->toIso8601String(),
            ],
            'integrity_checksums'    => [
                'audit_logs_json_sha256' => $jsonSha256,
                'audit_logs_csv_sha256'  => $csvSha256,
            ],
            'administrator_notes'    => $notes ?: 'Official retention policy purge and long-term archival',
        ];
        $manifestJson = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        // 4. Create ZIP package
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Could not create archive ZIP file at [{$zipPath}].");
        }

        $zip->addFromString('manifest.json', $manifestJson);
        $zip->addFromString('audit_logs.json', $jsonData);
        $zip->addFromString('audit_logs.csv', $csvData);
        $zip->close();

        // 5. Verification Phase (Integrity & Record Count Guarantee)
        $this->verifyArchive($zipPath, $count, $jsonSha256, $csvSha256);

        // 6. Safe Deletion (Only executed after 100% verification pass)
        // Chunk deletion in batches of 500 for database query safety
        foreach (array_chunk($recordIds, 500) as $chunkIds) {
            AuditLog::whereIn('id', $chunkIds)->delete();
        }

        $fileSize = filesize($zipPath);
        $fileSizeFormatted = $this->formatBytes($fileSize);

        // 7. Audit the Archival Execution
        AuditLogger::log(
            'AUDIT_LOGS_ARCHIVED',
            "Archived and safely purged {$count} audit log records older than {$cutoff->format('Y-m-d')} ({$policyLabel}). Archive verified: {$zipFilename} ({$fileSizeFormatted}).",
            [
                'archive_file'       => $zipFilename,
                'records_purged'     => $count,
                'cutoff_date'        => $cutoff->toIso8601String(),
                'policy'             => $policyLabel,
                'file_size'          => $fileSizeFormatted,
                'checksum_sha256'    => $jsonSha256,
            ]
        );

        return [
            'success'        => true,
            'message'        => "Successfully archived and purged {$count} audit log records older than {$cutoff->format('M d, Y')}. Compressed package verified ({$fileSizeFormatted}).",
            'filename'       => $zipFilename,
            'records_count'  => $count,
            'file_size'      => $fileSizeFormatted,
            'cutoff_date'    => $cutoff->format('M d, Y'),
            'policy_label'   => $policyLabel,
        ];
    }

    /**
     * Rigorously verify that the ZIP exists, has valid structure, contains all files,
     * matches the exact record count, and passes cryptographic checksum validation.
     *
     * @throws RuntimeException if verification fails
     */
    protected function verifyArchive(string $zipPath, int $expectedCount, string $jsonSha256, string $csvSha256): void
    {
        if (!file_exists($zipPath) || filesize($zipPath) < 120) {
            throw new RuntimeException("Archive verification failed: The generated ZIP file is missing or empty.");
        }

        $zip = new ZipArchive();
        $status = $zip->open($zipPath, ZipArchive::CHECKCONS);
        if ($status !== true) {
            @unlink($zipPath);
            throw new RuntimeException("Archive verification failed: Corrupted ZIP package (Code: {$status}). Active logs were NOT deleted.");
        }

        // Verify required files are present
        $requiredEntries = ['manifest.json', 'audit_logs.json', 'audit_logs.csv'];
        foreach ($requiredEntries as $entry) {
            if ($zip->locateName($entry) === false) {
                $zip->close();
                @unlink($zipPath);
                throw new RuntimeException("Archive verification failed: Missing required entry [{$entry}] inside ZIP. Active logs were NOT deleted.");
            }
        }

        // Verify Manifest
        $manifestContent = $zip->getFromName('manifest.json');
        $manifestData = json_decode($manifestContent, true);
        if (!$manifestData || ($manifestData['total_records_archived'] ?? 0) !== $expectedCount) {
            $zip->close();
            @unlink($zipPath);
            throw new RuntimeException("Archive verification failed: Manifest record count mismatch. Active logs were NOT deleted.");
        }

        // Verify JSON dump contents and checksum
        $extractedJson = $zip->getFromName('audit_logs.json');
        if (hash('sha256', $extractedJson) !== $jsonSha256) {
            $zip->close();
            @unlink($zipPath);
            throw new RuntimeException("Archive verification failed: JSON checksum mismatch. Active logs were NOT deleted.");
        }

        $decodedJson = json_decode($extractedJson, true);
        if (!is_array($decodedJson) || count($decodedJson) !== $expectedCount) {
            $zip->close();
            @unlink($zipPath);
            throw new RuntimeException("Archive verification failed: JSON record count does not match database extract. Active logs were NOT deleted.");
        }

        // Verify CSV dump checksum
        $extractedCsv = $zip->getFromName('audit_logs.csv');
        if (hash('sha256', $extractedCsv) !== $csvSha256) {
            $zip->close();
            @unlink($zipPath);
            throw new RuntimeException("Archive verification failed: CSV checksum mismatch. Active logs were NOT deleted.");
        }

        $zip->close();
    }

    /**
     * List all existing archive ZIP files in storage.
     */
    public function listArchives(): array
    {
        $dir = $this->getStoragePath();
        $files = File::glob($dir . DIRECTORY_SEPARATOR . 'audit_archive_*.zip');

        $archives = [];
        foreach ($files as $filePath) {
            $filename = basename($filePath);
            $size = filesize($filePath);
            $mtime = filemtime($filePath);

            // Attempt to read manifest from ZIP
            $manifest = null;
            $zip = new ZipArchive();
            if ($zip->open($filePath) === true) {
                $manifestContent = $zip->getFromName('manifest.json');
                if ($manifestContent) {
                    $manifest = json_decode($manifestContent, true);
                }
                $zip->close();
            }

            $archives[] = [
                'filename'        => $filename,
                'path'            => $filePath,
                'size_bytes'      => $size,
                'size_formatted'  => $this->formatBytes($size),
                'created_at'      => Carbon::createFromTimestamp($mtime),
                'records_count'   => $manifest['total_records_archived'] ?? null,
                'retention_policy'=> $manifest['retention_policy'] ?? 'Standard Retention',
                'archived_by'     => $manifest['archived_by']['name'] ?? 'Administrator',
                'oldest_record'   => isset($manifest['date_range']['oldest_record_at']) ? Carbon::parse($manifest['date_range']['oldest_record_at'])->format('M d, Y') : null,
                'newest_record'   => isset($manifest['date_range']['newest_record_at']) ? Carbon::parse($manifest['date_range']['newest_record_at'])->format('M d, Y') : null,
            ];
        }

        // Sort newest first
        usort($archives, fn ($a, $b) => $b['created_at']->timestamp <=> $a['created_at']->timestamp);

        return $archives;
    }

    /**
     * Download an archive file with security check.
     */
    public function downloadArchive(string $filename): BinaryFileResponse
    {
        $clean = basename($filename);
        $fullPath = $this->getStoragePath() . DIRECTORY_SEPARATOR . $clean;

        if (!File::exists($fullPath) || !str_ends_with($clean, '.zip')) {
            abort(404, 'Archive package not found.');
        }

        return response()->download($fullPath, $clean, [
            'Content-Type' => 'application/zip',
        ]);
    }

    /**
     * Delete an archive ZIP file from storage.
     */
    public function deleteArchive(string $filename): bool
    {
        $clean = basename($filename);
        $fullPath = $this->getStoragePath() . DIRECTORY_SEPARATOR . $clean;

        if (!File::exists($fullPath) || !str_ends_with($clean, '.zip')) {
            return false;
        }

        $deleted = @unlink($fullPath);
        if ($deleted) {
            AuditLogger::log('AUDIT_ARCHIVE_DELETED', "Permanently deleted audit archive package: {$clean}");
        }

        return $deleted;
    }

    /**
     * Calculate cutoff Carbon instance based on policy.
     */
    protected function resolveCutoffDate(string $policy, ?string $customDate = null): Carbon
    {
        $now = Carbon::now();

        return match ($policy) {
            '30_days'  => $now->subDays(30)->startOfDay(),
            '60_days'  => $now->subDays(60)->startOfDay(),
            '90_days'  => $now->subDays(90)->startOfDay(),
            '180_days' => $now->subDays(180)->startOfDay(),
            '365_days' => $now->subDays(365)->startOfDay(),
            'custom'   => $customDate ? Carbon::parse($customDate)->endOfDay() : $now->subDays(90)->startOfDay(),
            default    => $now->subDays(90)->startOfDay(),
        };
    }

    /**
     * Human-readable label for retention policy.
     */
    protected function getPolicyLabel(string $policy, Carbon $cutoff): string
    {
        return match ($policy) {
            '30_days'  => '30 Days Active Retention',
            '60_days'  => '60 Days Active Retention',
            '90_days'  => '90 Days (Recommended Best Practice)',
            '180_days' => '180 Days (Semi-Annual Compliance)',
            '365_days' => '365 Days (1 Academic Year Retention)',
            'custom'   => "Custom Cutoff (" . $cutoff->format('M d, Y') . ")",
            default    => '90 Days Retention',
        };
    }

    /**
     * Format byte values to human readable string.
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * Sanitize string against formula injection.
     */
    protected function sanitizeCsv($value): string
    {
        $string = is_null($value) ? '' : (string) $value;
        if ($string !== '' && in_array($string[0], ['=', '+', '-', '@'], true)) {
            return "'" . $string;
        }
        return $string;
    }
}
