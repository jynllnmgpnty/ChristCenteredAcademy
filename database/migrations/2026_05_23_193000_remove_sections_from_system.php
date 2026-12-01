<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Drop section_id column from 'grades' table
        Schema::table('grades', function (Blueprint $table) {
            if (Schema::hasColumn('grades', 'section_id')) {
                $table->dropColumn('section_id');
            }
        });

        // 2. Drop section_id column from 'students' table
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'section_id')) {
                $table->dropColumn('section_id');
            }
        });

        // 3. Drop section_id column from 'subject_assignments' table
        Schema::table('subject_assignments', function (Blueprint $table) {
            if (Schema::hasColumn('subject_assignments', 'section_id')) {
                $table->dropColumn('section_id');
            }
        });

        // 4. Drop the 'sections' table completely
        Schema::dropIfExists('sections');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate the sections table
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('grade_level');
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('capacity')->default(30);
            $table->timestamps();
        });

        // Re-add section_id to core tables
        Schema::table('subject_assignments', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->after('subject_id');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->after('grade_level');
        });

        Schema::table('grades', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->after('subject_id');
        });
    }
};
