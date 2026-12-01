<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;
use App\Models\ParentRecord;

class ParentDirectorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $students = Student::all();
        
        foreach ($students as $student) {
            if ($student->guardian_name) {
                // Try to split the name into first and last, roughly.
                $parts = explode(' ', trim($student->guardian_name), 2);
                $firstName = $parts[0];
                $lastName = $parts[1] ?? 'Unknown';
                
                // We could use email/phone to check for existing parents to group siblings,
                // but guardian_name is easiest for this migration.
                $parent = ParentRecord::firstOrCreate(
                    [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                    ],
                    [
                        'email' => $student->guardian_email,
                        'phone' => $student->guardian_phone,
                    ]
                );
                
                // Attach student to parent
                if (!$parent->students()->where('student_id', $student->id)->exists()) {
                    $parent->students()->attach($student->id, [
                        'relationship' => $student->guardian_relationship ?? 'Guardian'
                    ]);
                }
            }
        }
    }
}
