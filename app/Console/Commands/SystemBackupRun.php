<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupService;
use Illuminate\Console\Command;

class SystemBackupRun extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:run {--type=database : Backup type (database or full)} {--note= : Optional backup note or label}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a new database or full system backup archive for CCA';

    /**
     * Execute the console command.
     */
    public function handle(BackupService $backupService): int
    {
        $type = $this->option('type') ?: 'database';
        $note = $this->option('note') ?: 'Automated Scheduled Backup';

        $this->info("Initiating {$type} backup generation...");

        try {
            $backup = $backupService->createBackup($type, $note, null);
            $this->info("SUCCESS: Backup created successfully.");
            $this->line(" - Filename: {$backup->filename}");
            $this->line(" - Size: {$backup->formatted_size}");
            $this->line(" - Checksum: {$backup->checksum_sha256}");
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("FAILED: Could not create backup: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
