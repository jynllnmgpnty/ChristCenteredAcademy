<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Migrate subject_assignments: copy grade_level from sections, then drop FK
        if (!Schema::hasColumn('subject_assignments', 'grade_level')) {
            Schema::table('subject_assignments', function (Blueprint $table) {
                $table->string('grade_level')->nullable()->after('section_id');
            });
        }

        // Copy grade_level from the related section (SQLite-compatible subquery)
        DB::statement('
            UPDATE subject_assignments
            SET grade_level = (
                SELECT grade_level FROM sections
                WHERE sections.id = subject_assignments.section_id
            )
            WHERE section_id IS NOT NULL
        ');

        Schema::table('subject_assignments', function (Blueprint $table) {
            $table->dropForeign(['section_id']);
            $table->dropColumn('section_id');
            $table->string('grade_level')->nullable(false)->change();
        });

        // 2. Drop section_id from students (keep grade_level column which already exists)
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['section_id']);
            $table->dropColumn('section_id');
        });

        // 3. Drop section_id FK from grades table if it exists
        if (Schema::hasColumn('grades', 'section_id')) {
            Schema::table('grades', function (Blueprint $table) {
                $table->dropForeign(['section_id']);
                $table->dropColumn('section_id');
            });
        }
    }

    public function down(): void
    {
        // Restore section_id columns (nullable for rollback safety)
        Schema::table('subject_assignments', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->constrained()->onDelete('set null');
            $table->dropColumn('grade_level');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->constrained()->onDelete('set null');
        });
    }
};

