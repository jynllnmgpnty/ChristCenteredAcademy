<?php

namespace App\Console\Commands;

use App\Models\SchoolYear;
use App\Models\User;
use App\Services\Finance\HistoricalFinancialImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportHistoricalFinancialCommand extends Command
{
    protected $signature = 'finance:import-historical 
                            {file : Path to JSON or CSV file containing digitized accounting records}
                            {--school-year= : Target School Year ID (defaults to current)}
                            {--commit : Commit changes to database (default is dry-run preview)}';

    protected $description = 'Ingest historical pupil accounting records with anti-duplicate guards and balance reconciliation';

    public function handle(HistoricalFinancialImportService $importService): int
    {
        $filePath = $this->argument('file');

        if (!File::exists($filePath)) {
            $this->error("File not found at: {$filePath}");
            return 1;
        }

        $raw = File::get($filePath);
        $records = json_decode($raw, true);

        if (!is_array($records)) {
            $this->error("Invalid file format. Please provide a valid JSON array of pupil accounting records.");
            return 1;
        }

        $schoolYearId = $this->option('school-year') ?: SchoolYear::where('is_current', true)->value('id');
        $sy = SchoolYear::find($schoolYearId);

        if (!$sy) {
            $this->error("Target school year not found.");
            return 1;
        }

        $isCommit = $this->option('commit');
        $dryRun = !$isCommit;

        $actor = User::where('role', 'admin')->first() ?: User::first();

        $this->info("=================================================");
        $this->info("HISTORICAL FINANCIAL RECONCILIATION & IMPORT");
        $this->info("Target School Year: {$sy->name}");
        $this->info("Mode: " . ($dryRun ? "DRY-RUN PREVIEW (No DB changes)" : "LIVE COMMIT"));
        $this->info("Total Records to Evaluate: " . count($records));
        $this->info("=================================================");

        $report = $importService->processBatch($records, $schoolYearId, $actor, $dryRun);

        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Records', $report['total_records']],
                ['Matched Students', $report['matched_students']],
                ['Unmatched Students', $report['unmatched_students']],
                ['Total Gross Assessed', '₱' . number_format($report['total_assessed'], 2)],
                ['Total Approved Discounts', '₱' . number_format($report['total_discounts'], 2)],
                ['Total Posted Payments', '₱' . number_format($report['total_payments'], 2)],
                ['Official Receipts (OR#)', $report['total_or_count']],
                ['Discrepancies / Flags', count($report['discrepancies'])],
            ]
        );

        if (!empty($report['discrepancies'])) {
            $this->warn("\nDiscrepancies Flagged (" . count($report['discrepancies']) . "):");
            foreach ($report['discrepancies'] as $disc) {
                $this->line("  ⚠ {$disc['message']}");
            }
        }

        if (!empty($report['errors'])) {
            $this->error("\nErrors (" . count($report['errors']) . "):");
            foreach ($report['errors'] as $err) {
                $this->line("  ✖ Row {$err['row']} ({$err['name']}): {$err['message']}");
            }
        }

        if ($dryRun) {
            $this->newLine();
            $this->info("Dry-run preview complete. Pass --commit to write changes to database.");
        } else {
            $this->newLine();
            $this->info("✅ Historical financial records successfully committed and reconciled.");
        }

        return 0;
    }
}

