<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('classrooms') && !Schema::hasColumn('classrooms', 'is_shared')) {
            Schema::table('classrooms', function (Blueprint $table) {
                $table->boolean('is_shared')->default(false)->after('grade_level');
            });

            // Mark existing multi-purpose or open areas as shared (For Everyone)
            DB::table('classrooms')
                ->whereIn(DB::raw('LOWER(room_number)'), [
                    'canteen',
                    'ground floor',
                    'multi-purpose hall',
                    'covered court',
                    'quadrangle',
                    'playground',
                ])
                ->update(['is_shared' => true]);

            // If standard classrooms are already seeded in this environment, ensure Canteen & Ground Floor exist
            if (DB::table('classrooms')->count() > 0) {
                $defaultSharedVenues = [
                    [
                        'room_number' => 'Canteen',
                        'building'    => 'Main Academic Building - Ground Floor',
                        'grade_level' => null,
                        'is_shared'   => true,
                        'capacity'    => 60,
                        'status'      => 'active',
                        'notes'       => 'Shared school canteen / dining & activity area. Open for multiple classes simultaneously without schedule conflict.',
                    ],
                    [
                        'room_number' => 'Ground Floor',
                        'building'    => 'Main Academic Building - Ground Floor',
                        'grade_level' => null,
                        'is_shared'   => true,
                        'capacity'    => 80,
                        'status'      => 'active',
                        'notes'       => 'Shared ground floor open area for assembly, PE, recess, and multi-grade activities.',
                    ],
                ];

                foreach ($defaultSharedVenues as $venue) {
                    $exists = DB::table('classrooms')
                        ->whereRaw('LOWER(room_number) = ?', [strtolower($venue['room_number'])])
                        ->exists();

                    if (!$exists) {
                        DB::table('classrooms')->insert(array_merge($venue, [
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]));
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('classrooms') && Schema::hasColumn('classrooms', 'is_shared')) {
            Schema::table('classrooms', function (Blueprint $table) {
                $table->dropColumn('is_shared');
            });
        }
    }
};

