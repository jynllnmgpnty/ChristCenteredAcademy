<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Classroom;

class ClassroomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            [
                'room_number' => 'Room 101',
                'building'    => 'Main Academic Building - 1st Floor',
                'grade_level' => 'Kinder',
                'capacity'    => 30,
                'status'      => 'active',
                'notes'       => 'Early childhood discovery room with activity corner and reading mat.',
            ],
            [
                'room_number' => 'Room 102',
                'building'    => 'Main Academic Building - 1st Floor',
                'grade_level' => 'Grade 1',
                'capacity'    => 30,
                'status'      => 'active',
                'notes'       => 'Primary elementary room equipped with alphabet and phonics boards.',
            ],
            [
                'room_number' => 'Room 103',
                'building'    => 'Main Academic Building - 1st Floor',
                'grade_level' => 'Grade 2',
                'capacity'    => 30,
                'status'      => 'active',
                'notes'       => 'Primary elementary classroom with standard individual armchairs.',
            ],
            [
                'room_number' => 'Room 201',
                'building'    => 'Main Academic Building - 2nd Floor',
                'grade_level' => 'Grade 3',
                'capacity'    => 30,
                'status'      => 'active',
                'notes'       => 'Equipped with science corner and mathematics learning aids.',
            ],
            [
                'room_number' => 'Room 202',
                'building'    => 'Main Academic Building - 2nd Floor',
                'grade_level' => 'Grade 4',
                'capacity'    => 30,
                'status'      => 'active',
                'notes'       => 'Intermediate elementary classroom with collaborative group desks.',
            ],
            [
                'room_number' => 'Room 203',
                'building'    => 'Main Academic Building - 2nd Floor',
                'grade_level' => 'Grade 5',
                'capacity'    => 30,
                'status'      => 'active',
                'notes'       => 'Intermediate classroom with digital projection screen.',
            ],
            [
                'room_number' => 'Room 204',
                'building'    => 'Main Academic Building - 2nd Floor',
                'grade_level' => 'Grade 6',
                'is_shared'   => false,
                'capacity'    => 30,
                'status'      => 'active',
                'notes'       => 'Graduating batch homeroom with DepEd completer display.',
            ],
            [
                'room_number' => 'Multi-Purpose Hall',
                'building'    => 'Annex Building - Ground Floor',
                'grade_level' => null, // Multi-purpose / Flexible space
                'is_shared'   => true,
                'capacity'    => 40,
                'status'      => 'active',
                'notes'       => 'Flexible activity hall. Shared venue for multiple classes or events.',
            ],
            [
                'room_number' => 'Canteen',
                'building'    => 'Main Academic Building - Ground Floor',
                'grade_level' => null,
                'is_shared'   => true,
                'capacity'    => 60,
                'status'      => 'active',
                'notes'       => 'Shared school canteen and dining area. Open for all classes without room conflict.',
            ],
            [
                'room_number' => 'Ground Floor',
                'building'    => 'Main Academic Building - Ground Floor',
                'grade_level' => null,
                'is_shared'   => true,
                'capacity'    => 80,
                'status'      => 'active',
                'notes'       => 'Shared ground floor open space for PE, assembly, recess, and multi-grade activities.',
            ],
        ];

        foreach ($rooms as $room) {
            Classroom::updateOrCreate(
                ['room_number' => $room['room_number']],
                $room
            );
        }
    }
}
