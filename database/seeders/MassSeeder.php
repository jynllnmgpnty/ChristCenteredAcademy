<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Student;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\Grade;
use App\Models\FeeStructure;
use App\Models\StudentFee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Faker\Factory as Faker;

class MassSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();

        // Ensure we have a school year
        $schoolYear = SchoolYear::firstOrCreate(
            ['name' => '2026-2027'],
            [
                'start_date' => Carbon::create(2026, 8, 1),
                'end_date' => Carbon::create(2027, 5, 31),
                'is_current' => true,
            ]
        );

        // 1. Create 10 Teachers
        $teachers = [];
        for ($i = 1; $i <= 10; $i++) {
            $firstName = $faker->firstName;
            $lastName = $faker->lastName;
            $teachers[] = User::firstOrCreate(
                ['email' => strtolower($firstName) . $i . '@ccalipacity.edu.ph'],
                [
                    'name' => "Teacher $firstName $lastName",
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'role' => 'teacher',
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]
            );
        }

        // 2. Grade levels definition
        $grades = ['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'];

        // 3. Create Subjects
        $subjects = [];
        $subjectNames = ['Mathematics', 'Science', 'English', 'Filipino', 'Araling Panlipunan'];
        foreach ($grades as $grade) {
            foreach ($subjectNames as $subjName) {
                $code = strtoupper(substr($subjName, 0, 3)) . substr($grade, -1);
                $subjects[] = Subject::firstOrCreate(
                    ['code' => $code, 'grade_level' => $grade],
                    [
                        'name' => "$subjName $grade",
                        'description' => $faker->sentence,
                    ]
                );
            }
        }

        // 4. Create Fee Structures
        $feeStructures = [];
        foreach ($grades as $grade) {
            $baseCosts = \App\Services\FinanceEngine::getBaseCosts($grade);

            // Tuition Fee structure
            $feeStructures[] = FeeStructure::firstOrCreate(
                ['name' => "Tuition Fee - $grade", 'grade_level' => $grade, 'school_year_id' => $schoolYear->id],
                [
                    'amount' => $baseCosts['tuition'],
                    'fee_type' => 'tuition',
                    'description' => "Standard Tuition Fee for $grade",
                ]
            );

            // Other School Fees (OSF) structure
            $feeStructures[] = FeeStructure::firstOrCreate(
                ['name' => "Other School Fees - $grade", 'grade_level' => $grade, 'school_year_id' => $schoolYear->id],
                [
                    'amount' => $baseCosts['osf'],
                    'fee_type' => 'other',
                    'description' => "Other School Fees (OSF) for $grade",
                ]
            );
        }

        // 5. Create 30 Students (5 per grade)
        for ($i = 1; $i <= 30; $i++) {
            $gradeIndex = $i % 6;
            $grade = $grades[$gradeIndex];
            
            $firstName = $faker->firstName;
            $lastName = $faker->lastName;
            $studentNumber = '2026-' . str_pad($i + 100, 4, '0', STR_PAD_LEFT);
            
            $studentUser = User::firstOrCreate(
                ['email' => "student{$studentNumber}@ccalipacity.edu.ph"],
                [
                    'name' => "$firstName $lastName",
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'role' => 'student',
                    'student_id_number' => $studentNumber,
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]
            );

            $student = Student::firstOrCreate(
                ['student_number' => $studentNumber],
                [
                    'user_id' => $studentUser->id,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'lrn' => preg_replace('/[^0-9]/', '', $faker->numerify('############')),
                    'grade_level' => $grade,
                    'date_of_birth' => clone $faker->dateTimeBetween('-12 years', '-6 years'),
                    'gender' => $faker->randomElement(['male', 'female']),
                    'address' => $faker->address,
                    'guardian_name' => $faker->name,
                    'guardian_phone' => preg_replace('/[^0-9]/', '', $faker->phoneNumber),
                    'enrollment_status' => 'enrolled',
                    'school_year_id' => $schoolYear->id,
                    'date_enrolled' => Carbon::now(),
                ]
            );

            // Add Tuition Fee record
            $tuitionStruct = collect($feeStructures)->where('grade_level', $grade)->where('fee_type', 'tuition')->first();
            $tuitionPaid = $faker->randomFloat(2, 0, $tuitionStruct->amount);
            StudentFee::firstOrCreate(
                ['student_id' => $student->id, 'fee_structure_id' => $tuitionStruct->id],
                [
                    'school_year_id' => $schoolYear->id,
                    'total_amount' => $tuitionStruct->amount,
                    'amount_paid' => $tuitionPaid,
                    'balance' => $tuitionStruct->amount - $tuitionPaid,
                    'status' => $tuitionPaid == $tuitionStruct->amount ? 'paid' : ($tuitionPaid > 0 ? 'partial' : 'unpaid'),
                ]
            );

            // Add OSF Fee record
            $osfStruct = collect($feeStructures)->where('grade_level', $grade)->where('fee_type', 'other')->first();
            $osfPaid = $faker->randomFloat(2, 0, $osfStruct->amount);
            StudentFee::firstOrCreate(
                ['student_id' => $student->id, 'fee_structure_id' => $osfStruct->id],
                [
                    'school_year_id' => $schoolYear->id,
                    'total_amount' => $osfStruct->amount,
                    'amount_paid' => $osfPaid,
                    'balance' => $osfStruct->amount - $osfPaid,
                    'status' => $osfPaid == $osfStruct->amount ? 'paid' : ($osfPaid > 0 ? 'partial' : 'unpaid'),
                ]
            );

            // Add Grades
            $studentSubjects = collect($subjects)->where('grade_level', $grade);
            foreach ($studentSubjects as $subj) {
                Grade::firstOrCreate([
                    'student_id' => $student->id,
                    'subject_id' => $subj->id,
                    'school_year_id' => $schoolYear->id,
                    'quarter' => 1,
                ], [
                    'grade_value' => $faker->randomFloat(2, 75, 99),
                    'encoded_by' => $teachers[$gradeIndex]->id,
                    'encoded_at' => now(),
                ]);
            }
        }
        
        $this->command->info("Data successfully generated! 10 teachers and 30 students created along with fees and grades.");
    }
}
