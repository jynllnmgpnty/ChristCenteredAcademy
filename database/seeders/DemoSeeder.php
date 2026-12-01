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
use App\Models\Payment;
use App\Models\Message;
use App\Models\Announcement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Admin User
        $admin = User::updateOrCreate(
            ['email' => 'admin@ccalipacity.edu.ph'],
            [
                'name' => 'Principal Office',
                'first_name' => 'Principal',
                'last_name' => 'Office',
                'role' => 'admin',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        // 1.1 Create School Year
        $schoolYear = SchoolYear::updateOrCreate(
            ['name' => '2024-2025'],
            [
                'start_date' => Carbon::create(2024, 8, 1),
                'end_date' => Carbon::create(2025, 5, 31),
                'is_current' => true,
            ]
        );

        // 2. Create Teachers & Adviser
        $teacherAna = User::updateOrCreate(
            ['email' => 'ana.reyes@ccalipacity.edu.ph'],
            [
                'name' => 'Ms. Ana Reyes',
                'first_name' => 'Ana',
                'last_name' => 'Reyes',
                'role' => 'teacher',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $teacherCarlo = User::updateOrCreate(
            ['email' => 'carlo.santos@ccalipacity.edu.ph'],
            [
                'name' => 'Mr. Carlo Santos',
                'first_name' => 'Carlo',
                'last_name' => 'Santos',
                'role' => 'teacher',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $teacherLiza = User::updateOrCreate(
            ['email' => 'liza.gomez@ccalipacity.edu.ph'],
            [
                'name' => 'Ms. Liza Gomez',
                'first_name' => 'Liza',
                'last_name' => 'Gomez',
                'role' => 'teacher',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        // 3. Section creation skipped (Section model removed)

        // 4. Create Subjects
        $subjectMath = Subject::updateOrCreate(
            ['code' => 'MATH4'],
            [
                'name' => 'Mathematics 4',
                'grade_level' => 'Grade 4',
                'description' => 'Grade 4 Mathematics',
            ]
        );

        $subjectSci = Subject::updateOrCreate(
            ['code' => 'SCI4'],
            [
                'name' => 'Science 4',
                'grade_level' => 'Grade 4',
                'description' => 'Grade 4 General Science',
            ]
        );

        $subjectEng = Subject::updateOrCreate(
            ['code' => 'ENG4'],
            [
                'name' => 'English 4',
                'grade_level' => 'Grade 4',
                'description' => 'Grade 4 English Language',
            ]
        );

        // 5. Assign Subjects
        SubjectAssignment::updateOrCreate([
            'teacher_id' => $teacherAna->id,
            'subject_id' => $subjectMath->id,
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'Grade 4',
        ]);

        SubjectAssignment::updateOrCreate([
            'teacher_id' => $teacherCarlo->id,
            'subject_id' => $subjectSci->id,
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'Grade 4',
        ]);

        SubjectAssignment::updateOrCreate([
            'teacher_id' => $teacherLiza->id,
            'subject_id' => $subjectEng->id,
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'Grade 4',
        ]);

        // 6. Create Student User (Juan Miguel Dela Cruz)
        $studentUser = User::updateOrCreate(
            ['email' => 'student@ccalipacity.edu.ph'],
            [
                'name' => 'Juan Miguel Dela Cruz',
                'first_name' => 'Juan Miguel',
                'last_name' => 'Dela Cruz',
                'role' => 'student',
                'student_id_number' => '2024-0004',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $student = Student::updateOrCreate(
            ['student_number' => '2024-0004'],
            [
                'user_id' => $studentUser->id,
                'lrn' => '123456789012',
                'grade_level' => 'Grade 4',
                'date_of_birth' => Carbon::create(2014, 5, 23),
                'gender' => 'male',
                'address' => '123 St. John Street, Lipa City',
                'guardian_name' => 'Maria Dela Cruz',
                'guardian_phone' => '09123456789',
                'enrollment_status' => 'enrolled',
                'school_year_id' => $schoolYear->id,
                'date_enrolled' => Carbon::create(2024, 6, 15),
            ]
        );

        // 7. Create Parent Account (Maria Dela Cruz)
        $parentUser = User::updateOrCreate(
            ['email' => 'parent@ccalipacity.edu.ph'],
            [
                'name' => 'Maria Dela Cruz',
                'first_name' => 'Maria',
                'last_name' => 'Dela Cruz',
                'role' => 'parent',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $parent = \App\Models\ParentRecord::updateOrCreate(
            ['user_id' => $parentUser->id],
            [
                'first_name' => 'Maria',
                'last_name' => 'Dela Cruz',
                'email' => $parentUser->email,
                'phone' => '09123456789',
            ]
        );

        if (!$parent->students()->where('student_id', $student->id)->exists()) {
            $parent->students()->attach($student->id, [
                'relationship' => 'Mother'
            ]);
        }

        // 8. Add Grades exactly matching the mock image (average 91.25: Q1=89.50, Q2=91.75, Q3=92.00, Q4=91.75)
        // We will seed these as separate quarters for Mathematics 4
        Grade::updateOrCreate([
            'student_id' => $student->id,
            'subject_id' => $subjectMath->id,
            'school_year_id' => $schoolYear->id,
            'quarter' => 1,
        ], [
            'grade_value' => 89.50,
            'encoded_by' => $teacherAna->id,
            'encoded_at' => Carbon::create(2024, 10, 20),
        ]);

        Grade::updateOrCreate([
            'student_id' => $student->id,
            'subject_id' => $subjectMath->id,
            'school_year_id' => $schoolYear->id,
            'quarter' => 2,
        ], [
            'grade_value' => 91.75,
            'encoded_by' => $teacherAna->id,
            'encoded_at' => Carbon::create(2024, 12, 18),
        ]);

        Grade::updateOrCreate([
            'student_id' => $student->id,
            'subject_id' => $subjectMath->id,
            'school_year_id' => $schoolYear->id,
            'quarter' => 3,
        ], [
            'grade_value' => 92.00,
            'encoded_by' => $teacherAna->id,
            'encoded_at' => Carbon::create(2025, 3, 15),
        ]);

        Grade::updateOrCreate([
            'student_id' => $student->id,
            'subject_id' => $subjectMath->id,
            'school_year_id' => $schoolYear->id,
            'quarter' => 4,
        ], [
            'grade_value' => 91.75,
            'encoded_by' => $teacherAna->id,
            'encoded_at' => Carbon::create(2025, 5, 20),
        ]);

        // 9. Add Fee Structure & Student Fee matching the official Finance Engine / Table B schedule
        $feeTuition = FeeStructure::updateOrCreate(
            ['name' => 'Tuition Fee (SY 2026-2027)', 'grade_level' => 'Grade 4', 'school_year_id' => $schoolYear->id],
            [
                'amount' => 19000.00,
                'fee_type' => 'tuition',
            ]
        );

        $feeOther = FeeStructure::updateOrCreate(
            ['name' => 'Other School Fees (SY 2026-2027)', 'grade_level' => 'Grade 4', 'school_year_id' => $schoolYear->id],
            [
                'amount' => 11900.00,
                'fee_type' => 'other',
            ]
        );

        // Core Student Fee linkings
        $studentFeeTuition = StudentFee::updateOrCreate(
            ['student_id' => $student->id, 'fee_structure_id' => $feeTuition->id],
            [
                'school_year_id' => $schoolYear->id,
                'total_amount' => 19000.00,
                'amount_paid' => 19000.00,
                'balance' => 0.00,
                'status' => 'paid',
            ]
        );

        $studentFeeOther = StudentFee::updateOrCreate(
            ['student_id' => $student->id, 'fee_structure_id' => $feeOther->id],
            [
                'school_year_id' => $schoolYear->id,
                'total_amount' => 11900.00,
                'amount_paid' => 11900.00,
                'balance' => 0.00,
                'status' => 'paid',
            ]
        );

        // 10. Add Payment History matching these fees
        Payment::updateOrCreate(
            ['or_number' => 'OR-2026-1145'],
            [
                'student_id' => $student->id,
                'student_fee_id' => $studentFeeTuition->id,
                'amount' => 5700.00,
                'payment_date' => Carbon::create(2026, 6, 15),
                'payment_method' => 'cash',
                'remarks' => 'Tuition Installments June-Aug',
            ]
        );

        Payment::updateOrCreate(
            ['or_number' => 'OR-2026-1789'],
            [
                'student_id' => $student->id,
                'student_fee_id' => $studentFeeTuition->id,
                'amount' => 5700.00,
                'payment_date' => Carbon::create(2026, 9, 15),
                'payment_method' => 'cash',
                'remarks' => 'Tuition Installments Sept-Nov',
            ]
        );

        Payment::updateOrCreate(
            ['or_number' => 'OR-2026-2432'],
            [
                'student_id' => $student->id,
                'student_fee_id' => $studentFeeTuition->id,
                'amount' => 3800.00,
                'payment_date' => Carbon::create(2026, 12, 15),
                'payment_method' => 'cash',
                'remarks' => 'Tuition Installments Dec-Jan',
            ]
        );

        Payment::updateOrCreate(
            ['or_number' => 'OR-2026-3101'],
            [
                'student_id' => $student->id,
                'student_fee_id' => $studentFeeOther->id,
                'amount' => 9600.00,
                'payment_date' => Carbon::create(2026, 7, 15),
                'payment_method' => 'cash',
                'remarks' => 'OSF Installment Payments',
            ]
        );

        // 11. Add direct messages from Teachers & Adviser to Parent
        // Ms. Ana Reyes (Math Teacher)
        Message::create([
            'sender_id' => $teacherAna->id,
            'receiver_id' => $parentUser->id,
            'message_text' => 'Hello! I wanted to let you know that Juan is doing well in Math class. He scored very highly on his recent quiz!',
            'is_read' => false,
            'created_at' => Carbon::create(2025, 5, 20, 10, 30),
        ]);

        Message::create([
            'sender_id' => $teacherAna->id,
            'receiver_id' => $parentUser->id,
            'message_text' => 'Juan is doing well in Math class...',
            'is_read' => false,
            'created_at' => Carbon::create(2025, 5, 20, 10, 32),
        ]);

        // Mr. Carlo Santos (Adviser)
        Message::create([
            'sender_id' => $teacherCarlo->id,
            'receiver_id' => $parentUser->id,
            'message_text' => 'Reminder: Please submit the field trip permission form by Friday so Juan can join us.',
            'is_read' => false,
            'created_at' => Carbon::create(2025, 5, 18, 14, 15),
        ]);

        // Ms. Liza Gomez (English Teacher)
        Message::create([
            'sender_id' => $teacherLiza->id,
            'receiver_id' => $parentUser->id,
            'message_text' => 'Great improvement in reading comprehension! Keep up the excellent work supporting him at home.',
            'is_read' => true,
            'created_at' => Carbon::create(2025, 5, 15, 9, 45),
        ]);

        // 12. Add announcements exactly matching the mock image
        Announcement::updateOrCreate(
            ['title' => 'Schedule of Quarterly Exams'],
            [
                'content' => 'Please review the posted schedule of quarterly exams for all grade levels. Make sure students have their exam permits.',
                'target_audience' => 'all',
                'is_published' => true,
                'created_by' => $admin->id,
                'published_at' => Carbon::create(2025, 5, 10),
            ]
        );

        Announcement::updateOrCreate(
            ['title' => 'Library Service Update'],
            [
                'content' => 'The library will be extending its operating hours during exam week. Student assistants will be present.',
                'target_audience' => 'all',
                'is_published' => true,
                'created_by' => $admin->id,
                'published_at' => Carbon::create(2025, 5, 8),
            ]
        );

        Announcement::updateOrCreate(
            ['title' => 'ID Validation for SY 2024-2025'],
            [
                'content' => 'All students must have their IDs validated at the IT Office before the start of the next term.',
                'target_audience' => 'all',
                'is_published' => true,
                'created_by' => $admin->id,
                'published_at' => Carbon::create(2025, 5, 5),
            ]
        );

        // 13. Create Kindergarten Section
        // Kindergarten Section creation skipped

        // 14. Create Kindergarten Subject
        $subjectKinder = Subject::updateOrCreate(
            ['code' => 'KIND1'],
            [
                'name' => 'Developmental Progress Checklist',
                'grade_level' => 'Kindergarten',
                'description' => 'Kindergarten Progress checklist mapping',
            ]
        );

        // 15. Assign Kindergarten Subject to Carlo Santos
        SubjectAssignment::updateOrCreate([
            'teacher_id' => $teacherCarlo->id,
            'subject_id' => $subjectKinder->id,
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'Kindergarten',
        ]);

        // 16. Create Kindergarten Student User
        $studentUserKinder = User::updateOrCreate(
            ['email' => 'baby.student@ccalipacity.edu.ph'],
            [
                'name' => 'Baby Dela Cruz',
                'first_name' => 'Baby',
                'last_name' => 'Dela Cruz',
                'role' => 'student',
                'student_id_number' => '2024-0005',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $studentKinder = Student::updateOrCreate(
            ['student_number' => '2024-0005'],
            [
                'user_id' => $studentUserKinder->id,
                'lrn' => '123456789013',
                'grade_level' => 'Kindergarten',
                'date_of_birth' => Carbon::create(2020, 5, 23),
                'gender' => 'female',
                'address' => '123 St. John Street, Lipa City',
                'guardian_name' => 'Maria Dela Cruz',
                'guardian_phone' => '09123456789',
                'enrollment_status' => 'enrolled',
                'school_year_id' => $schoolYear->id,
                'date_enrolled' => Carbon::create(2024, 6, 15),
            ]
        );

        // 17. Link Kindergarten Student to parent
        if (!$parent->students()->where('student_id', $studentKinder->id)->exists()) {
            $parent->students()->attach($studentKinder->id, [
                'relationship' => 'Mother'
            ]);
        }

        // 18. Seed some initial Kindergarten Grades: Q1=3.00 (C), Q2=2.00 (D)
        Grade::updateOrCreate([
            'student_id' => $studentKinder->id,
            'subject_id' => $subjectKinder->id,
            'school_year_id' => $schoolYear->id,
            'quarter' => 1,
        ], [
            'grade_value' => 3.00,
            'encoded_by' => $teacherCarlo->id,
            'encoded_at' => Carbon::create(2024, 10, 20),
        ]);

        Grade::updateOrCreate([
            'student_id' => $studentKinder->id,
            'subject_id' => $subjectKinder->id,
            'school_year_id' => $schoolYear->id,
            'quarter' => 2,
        ], [
            'grade_value' => 2.00,
            'encoded_by' => $teacherCarlo->id,
            'encoded_at' => Carbon::create(2024, 12, 18),
        ]);

        // 19. Seed Kindergarten Fee structures and fees (0 balance to avoid locking report cards)
        $feeTuitionKinder = FeeStructure::updateOrCreate(
            ['name' => 'Tuition Fee (SY 2026-2027) - Kinder', 'grade_level' => 'Kindergarten', 'school_year_id' => $schoolYear->id],
            [
                'amount' => 17000.00,
                'fee_type' => 'tuition',
            ]
        );

        StudentFee::updateOrCreate(
            ['student_id' => $studentKinder->id, 'fee_structure_id' => $feeTuitionKinder->id],
            [
                'school_year_id' => $schoolYear->id,
                'total_amount' => 17000.00,
                'amount_paid' => 17000.00,
                'balance' => 0.00,
                'status' => 'paid',
            ]
        );

        // 20. Initial Published Announcements
        Announcement::updateOrCreate(
            ['title' => 'Start of Enrollment SY 2026-2027'],
            [
                'content' => 'Official enrollment for Kindergarten to Grade 6 for School Year 2026-2027 is now open. Visit the admissions office or submit document requests online.',
                'target_audience' => 'all',
                'is_published' => true,
                'created_by' => $admin->id,
                'published_at' => Carbon::now()->subDays(5),
            ]
        );

        Announcement::updateOrCreate(
            ['title' => 'Brigada School Clean Up Drive'],
            [
                'content' => 'Join our faculty, parents, and community volunteers for our annual Brigada clean up and classroom preparation day.',
                'target_audience' => 'all',
                'is_published' => true,
                'created_by' => $admin->id,
                'published_at' => Carbon::now()->subDays(3),
            ]
        );

        Announcement::updateOrCreate(
            ['title' => 'End of Regular Enrollment Period'],
            [
                'content' => 'Reminder to all returning parents: regular enrollment ends soon. Please settle initial fees or submit required documents at the registrar office.',
                'target_audience' => 'all',
                'is_published' => true,
                'created_by' => $admin->id,
                'published_at' => Carbon::now()->subDays(2),
            ]
        );

        Announcement::updateOrCreate(
            ['title' => 'Orientation & Parents-Teachers Fellowship'],
            [
                'content' => 'Welcome parents and students to the new academic year! Orientation and class policy briefings will be held at the school chapel.',
                'target_audience' => 'all',
                'is_published' => true,
                'created_by' => $admin->id,
                'published_at' => Carbon::now()->subDays(1),
            ]
        );
    }
}
