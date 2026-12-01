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
        Schema::table('students', function (Blueprint $table) {
            // Drop legacy global unique constraints
            $table->dropUnique('students_student_number_unique');
            $table->dropUnique('students_lrn_unique');

            // Add composite unique indexes scoped to academic year
            $table->unique(['student_number', 'school_year_id'], 'students_student_number_sy_unique');
            $table->unique(['lrn', 'school_year_id'], 'students_lrn_sy_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_student_number_sy_unique');
            $table->dropUnique('students_lrn_sy_unique');

            $table->unique('student_number', 'students_student_number_unique');
            $table->unique('lrn', 'students_lrn_unique');
        });
    }
};
