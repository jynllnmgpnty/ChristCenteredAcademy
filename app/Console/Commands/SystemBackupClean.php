<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupService;
use Illuminate\Console\Command;

class SystemBackupClean extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:clean';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune old backup archives according to retention policies';

    /**
     * Execute the console command.
     */
    public function handle(BackupService $backupService): int
    {
        $this->info("Scanning and pruning expired backups...");

        try {
            $deleted = $backupService->pruneBackups();
            $this->info("Cleanup completed. Pruned {$deleted} expired backup(s).");
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("Cleanup failed: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
