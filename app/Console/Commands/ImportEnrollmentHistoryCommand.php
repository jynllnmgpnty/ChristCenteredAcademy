<?php

namespace App\Console\Commands;

use App\Models\EnrollmentHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class ImportEnrollmentHistoryCommand extends Command
{
    protected $signature = 'analytics:import-enrollment {path : CSV path with enrollment history columns}';

    protected $description = 'Import school-year enrollment history from a validated CSV file';

    private const REQUIRED_COLUMNS = [
        'school_year',
        'grade_level',
        'enrolled_count',
    ];

    public function handle(): int
    {
        $path = $this->argument('path');
        if (!is_file($path) || !is_readable($path)) {
            $this->error("CSV file not found or unreadable: {$path}");
            return self::FAILURE;
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Could not open CSV file: {$path}");
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            $this->error('The CSV file is empty.');
            return self::FAILURE;
        }

        $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);
        $missing = array_diff(self::REQUIRED_COLUMNS, $headers);
        if ($missing) {
            fclose($handle);
            $this->error('Missing required columns: ' . implode(', ', $missing));
            return self::FAILURE;
        }

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $row = array_combine($headers, array_pad($values, count($headers), null));
            $validator = Validator::make($row, [
                'school_year' => ['required', 'string', 'max:20'],
                'grade_level' => ['required', 'in:' . implode(',', \App\Services\Analytics\RoomExpansionService::GRADES)],
                'enrolled_count' => ['required', 'integer', 'min:0'],
                'new_enrollees' => ['nullable', 'integer', 'min:0'],
                'retained_count' => ['nullable', 'integer', 'min:0'],
                'transfer_in_count' => ['nullable', 'integer', 'min:0'],
                'transfer_out_count' => ['nullable', 'integer', 'min:0'],
                'dropped_count' => ['nullable', 'integer', 'min:0'],
                'graduated_count' => ['nullable', 'integer', 'min:0'],
                'section_count' => ['nullable', 'integer', 'min:0'],
                'room_count' => ['nullable', 'integer', 'min:0'],
            ]);

            if ($validator->fails()) {
                fclose($handle);
                $this->error("Invalid row {$line}: " . $validator->errors()->first());
                return self::FAILURE;
            }

            $cleanRow = $validator->validated();
            foreach ([
                'new_enrollees',
                'retained_count',
                'transfer_in_count',
                'transfer_out_count',
                'dropped_count',
                'graduated_count',
                'section_count',
                'room_count',
            ] as $field) {
                $cleanRow[$field] = isset($cleanRow[$field]) && $cleanRow[$field] !== '' && $cleanRow[$field] !== null
                    ? (int) $cleanRow[$field]
                    : 0;
            }

            $rows[] = array_merge($cleanRow, [
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        fclose($handle);

        EnrollmentHistory::upsert(
            $rows,
            ['school_year', 'grade_level'],
            ['enrolled_count', 'new_enrollees', 'retained_count', 'transfer_in_count', 'transfer_out_count', 'dropped_count', 'graduated_count', 'section_count', 'room_count', 'updated_at']
        );

        $this->info("Imported " . count($rows) . ' enrollment history rows.');
        return self::SUCCESS;
    }
}
