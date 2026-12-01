<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Under the permanent-profile model, a student number and LRN identify a
     * person for life, not a person-year row. Restore the global uniques while
     * remaining safe for databases where the composite indexes already ran.
     */
    public function up(): void
    {
        $indexes = Schema::getIndexListing('students');

        Schema::table('students', function (Blueprint $table) use ($indexes) {
            if (in_array('students_student_number_sy_unique', $indexes, true)) {
                $table->dropUnique('students_student_number_sy_unique');
            }
            if (in_array('students_lrn_sy_unique', $indexes, true)) {
                $table->dropUnique('students_lrn_sy_unique');
            }
        });

        $indexes = Schema::getIndexListing('students');

        Schema::table('students', function (Blueprint $table) use ($indexes) {
            if (!in_array('students_student_number_unique', $indexes, true)) {
                $table->unique('student_number', 'students_student_number_unique');
            }
            if (!in_array('students_lrn_unique', $indexes, true)) {
                $table->unique('lrn', 'students_lrn_unique');
            }
        });
    }

    /**
     * Reverse the migration back to the composite year-scoped indexes.
     */
    public function down(): void
    {
        $indexes = Schema::getIndexListing('students');

        Schema::table('students', function (Blueprint $table) use ($indexes) {
            if (in_array('students_student_number_unique', $indexes, true)) {
                $table->dropUnique('students_student_number_unique');
            }
            if (in_array('students_lrn_unique', $indexes, true)) {
                $table->dropUnique('students_lrn_unique');
            }
        });

        $indexes = Schema::getIndexListing('students');

        Schema::table('students', function (Blueprint $table) use ($indexes) {
            if (!in_array('students_student_number_sy_unique', $indexes, true)) {
                $table->unique(['student_number', 'school_year_id'], 'students_student_number_sy_unique');
            }
            if (!in_array('students_lrn_sy_unique', $indexes, true)) {
                $table->unique(['lrn', 'school_year_id'], 'students_lrn_sy_unique');
            }
        });
    }
};
