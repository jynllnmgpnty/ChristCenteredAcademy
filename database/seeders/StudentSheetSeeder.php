<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;
use App\Models\SchoolYear;

class StudentSheetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $schoolYear = SchoolYear::first() ?? SchoolYear::create(['name' => '2025-2026', 'is_active' => true]);

        Student::updateOrCreate(
            ['student_number' => '2026-0001'],
            [
                'first_name' => 'Juan',
                'middle_name' => 'Santos',
                'last_name' => 'Dela Cruz',
                'lrn' => '109876543210',
                'grade_level' => 'Grade 6',
                'gender' => 'male',
                'date_of_birth' => '2014-06-15',
                'age_upon_enrollment' => '11',
                'siblings_count' => '2',
                'parental_status' => 'married in church',
                'residency_status' => 'parents',
                'home_ownership' => 'owned',
                'previous_school' => 'Lipa Elementary Central School',
                'date_enrolled' => '2025-06-01',
                'remarks' => 'Enrolled with complete credentials. Outstanding academic potential.',
                'school_year_id' => $schoolYear->id,
                'enrollment_status' => 'enrolled',
                'guardian_name' => 'Alberto Dela Cruz',
                'guardian_phone' => '09171234567',
                'guardian_email' => 'alberto@gmail.com',
                'guardian_relationship' => 'Father',

                'father_profile' => [
                    'name' => 'Alberto Dela Cruz',
                    'phone' => '09171234567',
                    'birthdate' => '1980-04-12',
                    'religion' => 'Catholic',
                    'nationality' => 'Filipino',
                    'education' => 'College Graduate - BS Engineering',
                    'occupation' => 'Mechanical Engineer',
                    'company' => 'Batangas Power Plant Corp',
                    'address' => 'Purok 2, Inosluban, Lipa City, Batangas',
                    'messenger' => 'alberto.delacruz.fb',
                    'email' => 'alberto@gmail.com'
                ],

                'mother_profile' => [
                    'name' => 'Maria Santos Dela Cruz',
                    'phone' => '09189876543',
                    'birthdate' => '1982-09-24',
                    'religion' => 'Catholic',
                    'nationality' => 'Filipino',
                    'education' => 'College Graduate - BS Education',
                    'occupation' => 'High School Teacher',
                    'company' => 'Lipa National High School',
                    'address' => 'Purok 2, Inosluban, Lipa City, Batangas',
                    'messenger' => 'maria.santos.delacruz.fb',
                    'email' => 'maria@gmail.com'
                ],

                'guardian_profile' => [
                    'name' => 'Alberto Dela Cruz',
                    'phone' => '09171234567',
                    'birthdate' => '1980-04-12',
                    'religion' => 'Catholic',
                    'nationality' => 'Filipino',
                    'education' => 'College Graduate - BS Engineering',
                    'occupation' => 'Mechanical Engineer',
                    'company' => 'Batangas Power Plant Corp',
                    'address' => 'Purok 2, Inosluban, Lipa City, Batangas',
                    'messenger' => 'alberto.delacruz.fb',
                    'email' => 'alberto@gmail.com'
                ],

                'dev_flags_physical' => 'Mild peanut allergy. Carries inhaler for occasional asthma triggers.',
                'dev_flags_social' => 'Highly cooperative. Interacts perfectly with peers and active in class group assemblies.',
                'dev_flags_emotional' => 'Generally stable, composed. Expresses feelings clearly without controller outbursts.',
                'dev_flags_cognitive' => 'Outstanding mathematical computation skills. Fast reader, excels in science quizzes.',
                'dev_flags_speech' => 'Highly articulate. Strong vocabulary, speaks confidently during school debates.',
                'disciplinary_history' => 'Never subjected to any disciplinary actions. Maintains exemplary standard conduct.',
                'marketing_referral' => 'friends/neighbors'
            ]
        );
    }
}
