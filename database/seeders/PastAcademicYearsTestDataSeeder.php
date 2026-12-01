<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\FeeStructure;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PastAcademicYearsTestDataSeeder extends Seeder
{
    /**
     * Seed past academic years (2022-2023, 2023-2024, 2024-2025, 2025-2026)
     * and active 2026-2027 with dump students (active, archived profiles, and archived enrollments)
     * to rigorously verify payment encoding student filtering.
     */
    public function run(): void
    {
        // 1. Ensure School Years (2022 to 2027)
        $yearsConfig = [
            '2022-2023' => ['start' => '2022-08-01', 'end' => '2023-05-31', 'is_current' => false],
            '2023-2024' => ['start' => '2023-08-01', 'end' => '2024-05-31', 'is_current' => false],
            '2024-2025' => ['start' => '2024-08-01', 'end' => '2025-05-31', 'is_current' => false],
            '2025-2026' => ['start' => '2025-08-01', 'end' => '2026-05-31', 'is_current' => false],
            '2026-2027' => ['start' => '2026-08-01', 'end' => '2027-05-31', 'is_current' => true],
        ];

        $schoolYears = [];
        foreach ($yearsConfig as $name => $conf) {
            $sy = SchoolYear::firstOrCreate(
                ['name' => $name],
                [
                    'start_date' => Carbon::parse($conf['start']),
                    'end_date'   => Carbon::parse($conf['end']),
                    'is_current' => $conf['is_current'],
                ]
            );

            // Ensure is_current matches intended state
            if ($sy->is_current !== $conf['is_current']) {
                $sy->update(['is_current' => $conf['is_current']]);
            }

            $schoolYears[$name] = $sy;
        }

        // 2. Ensure Fee Structure for Grade 6 in each school year
        $feeStructures = [];
        foreach ($schoolYears as $name => $sy) {
            $fee = FeeStructure::firstOrCreate(
                [
                    'school_year_id' => $sy->id,
                    'grade_level'    => 'Grade 6',
                    'name'           => 'Tuition Fee',
                ],
                [
                    'fee_type'    => 'tuition',
                    'amount'      => 19000.00,
                    'description' => "Annual Grade 6 Tuition Fee for S.Y. {$name}",
                    'is_active'   => true,
                ]
            );
            $feeStructures[$name] = $fee;
        }

        // 3. Helper to create a student with fee and enrollment
        $seedStudent = function(
            SchoolYear $sy,
            FeeStructure $fee,
            string $lrn,
            string $studentNumber,
            string $firstName,
            string $lastName,
            string $studentEnrollmentStatus,
            string $enrollmentRecordStatus
        ) {
            // Find or create student
            $student = Student::where('lrn', $lrn)->orWhere('student_number', $studentNumber)->first();
            if (!$student) {
                $email = strtolower(str_replace([' ', '-'], '', $studentNumber)) . '@test.cca.edu.ph';
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name'     => "{$firstName} {$lastName}",
                        'role'     => 'student',
                        'password' => Hash::make('password123'),
                    ]
                );

                $student = Student::create([
                    'user_id'           => $user->id,
                    'first_name'        => $firstName,
                    'last_name'         => $lastName,
                    'lrn'               => $lrn,
                    'student_number'    => $studentNumber,
                    'grade_level'       => 'Grade 6',
                    'school_year_id'    => $sy->id,
                    'enrollment_status' => $studentEnrollmentStatus,
                    'payment_scheme'    => 'installment',
                ]);
            } else {
                $student->update([
                    'first_name'        => $firstName,
                    'last_name'         => $lastName,
                    'grade_level'       => 'Grade 6',
                    'school_year_id'    => $sy->id,
                    'enrollment_status' => $studentEnrollmentStatus,
                ]);
            }

            // Create or update enrollment
            Enrollment::updateOrCreate(
                [
                    'student_id'     => $student->id,
                    'school_year_id' => $sy->id,
                ],
                [
                    'grade_level'       => 'Grade 6',
                    'enrollment_status' => $enrollmentRecordStatus,
                    'payment_scheme'    => 'installment',
                ]
            );

            // Create or update student fee with balance
            StudentFee::updateOrCreate(
                [
                    'student_id'       => $student->id,
                    'fee_structure_id' => $fee->id,
                    'school_year_id'   => $sy->id,
                ],
                [
                    'total_amount' => 19000.00,
                    'amount_paid'  => 5000.00,
                    'balance'      => 14000.00,
                    'status'       => 'partial',
                ]
            );

            return $student;
        };

        // 4. Seed Dump Data for Past Years (2022-2023, 2023-2024, 2024-2025, 2025-2026)
        $pastYears = ['2022-2023', '2023-2024', '2024-2025', '2025-2026'];
        foreach ($pastYears as $yearName) {
            $sy = $schoolYears[$yearName];
            $fee = $feeStructures[$yearName];
            $yPrefix = substr($yearName, 2, 2); // e.g. "22" for 2022

            // a) Active past student
            $seedStudent(
                $sy,
                $fee,
                "TEST-LRN-{$yPrefix}-ACT",
                "SN-{$yPrefix}-ACT",
                "Learner{$yPrefix}",
                "PastActive",
                'enrolled',
                'enrolled'
            );

            // b) Archived at student profile level
            $seedStudent(
                $sy,
                $fee,
                "TEST-LRN-{$yPrefix}-ARC1",
                "SN-{$yPrefix}-ARC1",
                "Learner{$yPrefix}",
                "PastArchivedProfile",
                'archived',
                'enrolled'
            );

            // c) Archived at enrollment record level
            $seedStudent(
                $sy,
                $fee,
                "TEST-LRN-{$yPrefix}-ARC2",
                "SN-{$yPrefix}-ARC2",
                "Learner{$yPrefix}",
                "PastArchivedEnrollment",
                'enrolled',
                'archived'
            );
        }

        // 5. Seed Dump Data for Current Active Year (2026-2027)
        $currentSy = $schoolYears['2026-2027'];
        $currentFee = $feeStructures['2026-2027'];

        // a) Ensure at least one distinct active test learner for 2026
        $seedStudent(
            $currentSy,
            $currentFee,
            "TEST-LRN-26-ACT",
            "SN-26-ACT",
            "Learner26",
            "CurrentActive",
            'enrolled',
            'enrolled'
        );

        // b) Archived profile in current active year
        $seedStudent(
            $currentSy,
            $currentFee,
            "TEST-LRN-26-ARC1",
            "SN-26-ARC1",
            "Learner26",
            "CurrentArchivedProfile",
            'archived',
            'enrolled'
        );

        // c) Archived enrollment in current active year
        $seedStudent(
            $currentSy,
            $currentFee,
            "TEST-LRN-26-ARC2",
            "SN-26-ARC2",
            "Learner26",
            "CurrentArchivedEnrollment",
            'enrolled',
            'archived'
        );
    }
}
