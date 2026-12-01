<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;

class AttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teacher = User::where('role', 'teacher')->first() ?? User::where('role', 'admin')->first();
        if (!$teacher) {
            return;
        }

        $students = Student::all();
        if ($students->isEmpty()) {
            return;
        }

        // Generate school days from August 1, 2026 to today (September 28, 2026)
        $startDate = Carbon::create(2026, 8, 1);
        $endDate = Carbon::create(2026, 9, 28);

        $schoolDays = [];
        $curr = $startDate->copy();
        while ($curr->lte($endDate)) {
            if (!$curr->isWeekend()) {
                $schoolDays[] = $curr->copy();
            }
            $curr->addDay();
        }

        $remarksOptions = [
            'late' => [
                'Arrived 8:10 AM - Traffic along Ayala Highway',
                'Arrived 8:15 AM - School bus delay',
                'Arrived 8:05 AM',
                'Tardy 15 minutes',
            ],
            'absent' => [
                'Unexcused absence',
                'Absent - No excuse note provided',
                'Absent without formal notice',
            ],
            'excused' => [
                'Excused - Mild fever, advised to rest',
                'Excused - Dental clinic appointment',
                'Excused - Family emergency notice',
                'Excused - DepEd Academic Meet participant',
            ]
        ];

        foreach ($students as $student) {
            foreach ($schoolDays as $day) {
                $dateStr = $day->format('Y-m-d');

                // Determine realistic status probability (88% present, 5% late, 4% absent, 3% excused)
                $rand = rand(1, 100);
                if ($rand <= 88) {
                    $status = 'present';
                    $remarks = null;
                } elseif ($rand <= 93) {
                    $status = 'late';
                    $remarks = $remarksOptions['late'][array_rand($remarksOptions['late'])];
                } elseif ($rand <= 97) {
                    $status = 'absent';
                    $remarks = $remarksOptions['absent'][array_rand($remarksOptions['absent'])];
                } else {
                    $status = 'excused';
                    $remarks = $remarksOptions['excused'][array_rand($remarksOptions['excused'])];
                }

                Attendance::updateOrCreate(
                    [
                        'student_id'      => $student->id,
                        'attendance_date' => $dateStr,
                    ],
                    [
                        'teacher_id' => $teacher->id,
                        'status'     => $status,
                        'remarks'    => $remarks,
                    ]
                );
            }
        }
    }
}
