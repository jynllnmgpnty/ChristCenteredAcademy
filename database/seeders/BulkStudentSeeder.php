<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Student;
use App\Models\SchoolYear;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class BulkStudentSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Get active School Year
        $schoolYear = SchoolYear::where('is_current', true)->first();
        if (!$schoolYear) {
            $schoolYear = SchoolYear::firstOrCreate(
                ['name' => '2024-2025'],
                [
                    'start_date' => Carbon::create(2024, 8, 1),
                    'end_date' => Carbon::create(2025, 5, 31),
                    'is_current' => true,
                ]
            );
        }

        // 2. Fetch or create a default Teacher/Adviser for the sections
        $adviser = User::where('role', 'teacher')->first();
        if (!$adviser) {
            $adviser = User::create([
                'name' => 'Mr. Carlo Santos',
                'first_name' => 'Carlo',
                'last_name' => 'Santos',
                'email' => 'carlo.santos@ccalipacity.edu.ph',
                'role' => 'teacher',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);
        }

        // 3. Grade levels definition
        $gradeLevels = [
            'Kindergarten' => 'St. Clare',
            'Grade 1' => 'St. Luke',
            'Grade 2' => 'St. Mark',
            'Grade 3' => 'St. Matthew',
            'Grade 4' => 'St. John',
            'Grade 5' => 'St. Paul',
            'Grade 6' => 'St. Peter'
        ];

        // 4. Set up arrays of realistic names for generating 91 unique students
        $lastNames = [
            'Dela Cruz', 'Santos', 'Reyes', 'Diaz', 'Gonzales', 'Ramos', 'Aquino', 'Garcia', 'Mendoza', 'Valdez',
            'Castillo', 'Flores', 'Villanueva', 'Bautista', 'Castro', 'Torres', 'Fernandez', 'Cruz', 'Salazar', 'Santiago',
            'Perez', 'Guerrero', 'Pascual', 'Bermudez', 'Tolentino', 'Manalo', 'del Rosario', 'Espiritu', 'Corpuz', 'Aquino'
        ];

        $maleFirstNames = [
            'Angelo', 'Christian', 'John', 'Mark', 'Miguel', 'Gabriel', 'Joshua', 'Daniel', 'Nathaniel', 'Joseph',
            'Samuel', 'David', 'Kenneth', 'James', 'Alden', 'Joaquin', 'Francis', 'Paul', 'Justine', 'Patrick',
            'Jayson', 'Ethan', 'Jacob', 'Alexander', 'Lucas', 'Matthew', 'Nathan', 'Liam', 'Kyle', 'Karl'
        ];

        $femaleFirstNames = [
            'Maria', 'Angel', 'Patricia', 'Sofia', 'Chloe', 'Samantha', 'Princess', 'Nicole', 'Janine', 'Andrea',
            'Alyssa', 'Camille', 'Bea', 'Kathryn', 'Liza', 'Bianca', 'Julia', 'Gabbi', 'Maine', 'Cheska',
            'Hannah', 'Sophia', 'Olivia', 'Isabella', 'Mia', 'Charlotte', 'Amelia', 'Ella', 'Grace', 'Chloe'
        ];

        $relationships = ['Mother', 'Father', 'Guardian', 'Aunt', 'Uncle'];
        $addresses = [
            'Mataasnakahoy, Lipa City', 'Brgy. Sabang, Lipa City', 'Brgy. Marawoy, Lipa City',
            'Brgy. Tambo, Lipa City', 'Poblacion, Lipa City', 'Brgy. Balintawak, Lipa City',
            'Brgy. Bugtong, Lipa City', 'Brgy. Pinagkawitan, Lipa City', 'Brgy. Inosluban, Lipa City'
        ];

        $genders = ['male', 'female'];

        $this->command->info('Generating 91 students...');

        // 5. Generate and insert exactly 91 students
        for ($i = 1; $i <= 91; $i++) {
            // Pick gender
            $gender = $genders[array_rand($genders)];
            $firstName = ($gender === 'male') ? $maleFirstNames[array_rand($maleFirstNames)] : $femaleFirstNames[array_rand($femaleFirstNames)];
            
            // Randomize names slightly if index exceeds array to ensure uniqueness
            $lastName = $lastNames[array_rand($lastNames)];
            if ($i > 30) {
                $lastName .= ' ' . $lastNames[($i % count($lastNames))];
            }
            
            $middleName = $lastNames[array_rand($lastNames)];

            // Generate unique Student Number starting from 1001 to prevent collisions
            $studentNumSuffix = str_pad(1000 + $i, 4, '0', STR_PAD_LEFT);
            $studentNumber = "2024-$studentNumSuffix";
            
            // Generate unique LRN (12 digits)
            $lrn = "50000000" . str_pad($i, 4, '0', STR_PAD_LEFT);

            // Select Grade Level
            $levelsList = array_keys($gradeLevels);
            $gradeLevel = $levelsList[$i % count($levelsList)];

            // Create corresponding User account
            $email = "student" . str_replace('-', '', $studentNumber) . "@ccalipacity.edu.ph";
            $user = User::create([
                'name' => "$firstName $lastName",
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'role' => 'student',
                'student_id_number' => $studentNumber,
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);

            // Create Student profile
            Student::create([
                'user_id' => $user->id,
                'student_number' => $studentNumber,
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'lrn' => $lrn,
                'grade_level' => $gradeLevel,
                'date_of_birth' => Carbon::now()->subYears(rand(5, 12))->subDays(rand(1, 365)),
                'gender' => $gender,
                'address' => $addresses[array_rand($addresses)],
                'guardian_name' => $lastNames[array_rand($lastNames)] . ", " . (($gender === 'male') ? $femaleFirstNames[array_rand($femaleFirstNames)] : $maleFirstNames[array_rand($maleFirstNames)]),
                'guardian_phone' => '09' . rand(100000000, 999999999),
                'guardian_relationship' => $relationships[array_rand($relationships)],
                'enrollment_status' => 'enrolled',
                'school_year_id' => $schoolYear->id,
                'date_enrolled' => Carbon::now()->subMonths(rand(1, 10)),
            ]);
        }

        $this->command->info('Successfully seeded 91 student records with active portals!');
    }
}
