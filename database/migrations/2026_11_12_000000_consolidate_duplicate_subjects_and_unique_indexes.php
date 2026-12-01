<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Run consolidation command to clean up legacy multi-day duplicate subjects and loads
        Artisan::call('cca:consolidate-duplicate-subjects');

        // 2. Add unique constraint to subjects: (name, grade_level)
        Schema::table('subjects', function (Blueprint $table) {
            $table->unique(['name', 'grade_level'], 'subjects_name_grade_level_unique');
        });

        // 3. Add unique constraint to subject_assignments: (subject_id, grade_level, school_year_id)
        Schema::table('subject_assignments', function (Blueprint $table) {
            $table->unique(['subject_id', 'grade_level', 'school_year_id'], 'subject_assignments_unique_load');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subject_assignments', function (Blueprint $table) {
            $table->dropUnique('subject_assignments_unique_load');
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropUnique('subjects_name_grade_level_unique');
        });
    }
};

