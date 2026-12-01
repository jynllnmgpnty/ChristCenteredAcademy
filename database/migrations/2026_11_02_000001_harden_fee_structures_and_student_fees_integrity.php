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
        Schema::table('fee_structures', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_structures', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('description');
            }
            if (!Schema::hasColumn('fee_structures', 'retired_at')) {
                $table->timestamp('retired_at')->nullable()->after('is_active');
            }
            $table->unique(['school_year_id', 'grade_level', 'name'], 'fee_structures_sy_grade_name_unique');
        });

        Schema::table('student_fees', function (Blueprint $table) {
            if (!Schema::hasColumn('student_fees', 'discount_amount')) {
                $table->decimal('discount_amount', 10, 2)->default(0)->after('balance');
            }
            if (!Schema::hasColumn('student_fees', 'discount_type')) {
                $table->string('discount_type')->nullable()->after('discount_amount');
            }
            if (!Schema::hasColumn('student_fees', 'discount_remarks')) {
                $table->string('discount_remarks')->nullable()->after('discount_type');
            }
            if (!Schema::hasColumn('student_fees', 'adjustment_amount')) {
                $table->decimal('adjustment_amount', 10, 2)->default(0)->after('discount_remarks');
            }
            if (!Schema::hasColumn('student_fees', 'adjustment_remarks')) {
                $table->string('adjustment_remarks')->nullable()->after('adjustment_amount');
            }
            $table->unique(['student_id', 'fee_structure_id', 'school_year_id'], 'student_fees_student_fee_sy_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropUnique('student_fees_student_fee_sy_unique');
            $table->dropColumn([
                'discount_amount',
                'discount_type',
                'discount_remarks',
                'adjustment_amount',
                'adjustment_remarks',
            ]);
        });

        Schema::table('fee_structures', function (Blueprint $table) {
            $table->dropUnique('fee_structures_sy_grade_name_unique');
            $table->dropColumn(['is_active', 'retired_at']);
        });
    }
};

