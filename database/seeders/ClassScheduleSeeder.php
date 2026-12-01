<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\ClassSchedule;
use App\Models\SchoolYear;
use App\Models\User;
use Carbon\Carbon;

class ClassScheduleSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure School Year 2024-2025 exists
        $schoolYear2024 = SchoolYear::firstOrCreate(
            ['name' => '2024-2025'],
            [
                'start_date' => Carbon::create(2024, 8, 1),
                'end_date' => Carbon::create(2025, 5, 31),
                'is_current' => true,
            ]
        );

        // 2. Ensure School Year 2025-2026 exists for testing the Academic Year filter
        SchoolYear::firstOrCreate(
            ['name' => '2025-2026'],
            [
                'start_date' => Carbon::create(2025, 8, 1),
                'end_date' => Carbon::create(2026, 5, 31),
                'is_current' => false,
            ]
        );

        // 3. Find Teachers
        $teacherAna = User::where('email', 'ana.reyes@ccalipacity.edu.ph')->first() 
            ?? User::where('role', 'teacher')->first();

        $teacherCarlo = User::where('email', 'carlo.santos@ccalipacity.edu.ph')->first() 
            ?? User::where('role', 'teacher')->skip(1)->first() 
            ?? $teacherAna;

        $teacherLiza = User::where('email', 'liza.gomez@ccalipacity.edu.ph')->first() 
            ?? User::where('role', 'teacher')->skip(2)->first() 
            ?? $teacherAna;

        // 4. Ensure Subjects for Grade 4
        $math = Subject::firstOrCreate(
            ['code' => 'MATH4'],
            ['name' => 'Mathematics 4', 'grade_level' => 'Grade 4', 'description' => 'Grade 4 Mathematics']
        );

        $science = Subject::firstOrCreate(
            ['code' => 'SCI4'],
            ['name' => 'Science 4', 'grade_level' => 'Grade 4', 'description' => 'Grade 4 General Science']
        );

        $english = Subject::firstOrCreate(
            ['code' => 'ENG4'],
            ['name' => 'English 4', 'grade_level' => 'Grade 4', 'description' => 'Grade 4 English Language']
        );

        $filipino = Subject::firstOrCreate(
            ['code' => 'FIL4'],
            ['name' => 'Filipino 4', 'grade_level' => 'Grade 4', 'description' => 'Grade 4 Wikang Filipino']
        );

        $ap = Subject::firstOrCreate(
            ['code' => 'AP4'],
            ['name' => 'Araling Panlipunan 4', 'grade_level' => 'Grade 4', 'description' => 'Grade 4 Araling Panlipunan']
        );

        // 5. Create or Get Subject Assignments
        $assignments = [
            [
                'subject' => $math,
                'teacher' => $teacherAna,
                'schedules' => [
                    ['day' => 'Monday', 'start' => '07:00:00', 'end' => '08:00:00', 'room' => 'Room 201'],
                    ['day' => 'Thursday', 'start' => '07:00:00', 'end' => '08:00:00', 'room' => 'Room 201'],
                ]
            ],
            [
                'subject' => $science,
                'teacher' => $teacherCarlo,
                'schedules' => [
                    ['day' => 'Monday', 'start' => '09:00:00', 'end' => '10:00:00', 'room' => 'Science Laboratory'],
                    ['day' => 'Tuesday', 'start' => '09:00:00', 'end' => '10:00:00', 'room' => 'Science Laboratory'],
                ]
            ],
            [
                'subject' => $english,
                'teacher' => $teacherLiza,
                'schedules' => [
                    ['day' => 'Wednesday', 'start' => '10:00:00', 'end' => '11:00:00', 'room' => 'Room 202'],
                    ['day' => 'Friday', 'start' => '10:00:00', 'end' => '11:00:00', 'room' => 'Room 202'],
                ]
            ],
            [
                'subject' => $filipino,
                'teacher' => $teacherAna,
                'schedules' => [
                    ['day' => 'Tuesday', 'start' => '13:00:00', 'end' => '14:00:00', 'room' => 'Room 201'],
                    ['day' => 'Thursday', 'start' => '13:00:00', 'end' => '14:00:00', 'room' => 'Room 201'],
                ]
            ],
            [
                'subject' => $ap,
                'teacher' => $teacherLiza,
                'schedules' => [
                    ['day' => 'Wednesday', 'start' => '14:00:00', 'end' => '15:00:00', 'room' => 'Room 201'],
                    ['day' => 'Friday', 'start' => '14:00:00', 'end' => '15:00:00', 'room' => 'Room 201'],
                ]
            ],
        ];

        foreach ($assignments as $item) {
            $assignment = SubjectAssignment::firstOrCreate(
                [
                    'subject_id' => $item['subject']->id,
                    'grade_level' => 'Grade 4',
                    'school_year_id' => $schoolYear2024->id,
                ],
                [
                    'teacher_id' => $item['teacher']->id,
                ]
            );

            // Populate class schedules
            foreach ($item['schedules'] as $sched) {
                ClassSchedule::updateOrCreate(
                    [
                        'subject_assignment_id' => $assignment->id,
                        'day_of_week' => $sched['day'],
                        'start_time' => $sched['start'],
                    ],
                    [
                        'end_time' => $sched['end'],
                        'room' => $sched['room'],
                    ]
                );
            }
        }
    }
}
