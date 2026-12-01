<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subject_assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('subject_assignments', 'section_id')) {
                $table->foreignId('section_id')->nullable()->after('subject_id');
            }
        });

        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'section_id')) {
                $table->foreignId('section_id')->nullable()->after('grade_level');
            }
        });

        Schema::table('grades', function (Blueprint $table) {
            if (!Schema::hasColumn('grades', 'section_id')) {
                $table->foreignId('section_id')->nullable()->after('subject_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            if (Schema::hasColumn('grades', 'section_id')) {
                $table->dropColumn('section_id');
            }
        });

        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'section_id')) {
                $table->dropColumn('section_id');
            }
        });

        Schema::table('subject_assignments', function (Blueprint $table) {
            if (Schema::hasColumn('subject_assignments', 'section_id')) {
                $table->dropColumn('section_id');
            }
        });
    }
};
