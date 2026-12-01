<?php

namespace Database\Seeders;

use App\Models\EnrollmentHistory;
use Illuminate\Database\Seeder;

class EnrollmentHistoryAnalyticsSeeder extends Seeder
{
    /**
     * Seed deterministic multi-year data for testing the Room Expansion analytics.
     *
     * This intentionally targets the previous five completed/current school years
     * so the training command has a chronological validation set.
     */
    public function run(): void
    {
        $years = [
            '2022-2023' => 0.86,
            '2023-2024' => 0.91,
            '2024-2025' => 0.96,
            '2025-2026' => 1.00,
            '2026-2027' => 1.05,
        ];

        $baseEnrollment = [
            'Kinder' => 28,
            'Grade 1' => 31,
            'Grade 2' => 34,
            'Grade 3' => 36,
            'Grade 4' => 39,
            'Grade 5' => 41,
            'Grade 6' => 44,
        ];

        $previous = [];
        foreach ($years as $schoolYear => $growthFactor) {
            foreach ($baseEnrollment as $grade => $base) {
                $enrolled = (int) round($base * $growthFactor);
                $previousEnrolled = $previous[$grade] ?? max(1, $enrolled - 3);
                $retained = (int) round($previousEnrolled * 0.94);
                $transferIn = $grade === 'Kinder' ? 0 : 3;
                $newEnrollees = max(0, $enrolled - $retained - $transferIn);
                $transferOut = max(1, (int) round($enrolled * 0.03));
                $dropped = max(1, (int) round($enrolled * 0.02));
                // Kindergarten standard is 25 pupils max (DepEd Order 47); Grades 1-6 standard is 30
                $sectionCap = $grade === 'Kinder' ? 25 : 30;
                $sections = max(1, (int) ceil($enrolled / $sectionCap));

                EnrollmentHistory::updateOrCreate(
                    [
                        'school_year' => $schoolYear,
                        'grade_level' => $grade,
                    ],
                    [
                        'enrolled_count' => $enrolled,
                        'new_enrollees' => $newEnrollees,
                        'retained_count' => $retained,
                        'transfer_in_count' => $transferIn,
                        'transfer_out_count' => $transferOut,
                        'dropped_count' => $dropped,
                        'graduated_count' => $grade === 'Grade 6' ? $retained : 0,
                        'section_count' => $sections,
                        'room_count' => $sections,
                    ]
                );

                $previous[$grade] = $enrolled;
            }
        }

        $this->command?->info('Seeded 35 enrollment-history rows for S.Y. 2022-2023 through 2026-2027.');
    }
}
