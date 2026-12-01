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
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('type', 30)->default('percentage'); // 'percentage', 'fixed_amount'
            $table->decimal('amount', 10, 2)->default(0.00); // 20.00 for 20%, or 1000.00 for ₱1000
            $table->string('applies_to_category', 50)->default('all'); // 'all', 'Tuition', 'OSF', etc.
            $table->string('applicable_grade_level', 50)->nullable(); // null = all levels
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->boolean('is_combinable')->default(false);
            $table->boolean('requires_approval')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('student_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('discount_id')->nullable()->constrained('discounts')->nullOnDelete();
            $table->foreignId('school_year_id')->constrained('school_years')->restrictOnDelete();
            $table->string('discount_name');
            $table->string('discount_type', 30)->default('percentage');
            $table->decimal('discount_value', 10, 2)->default(0.00);
            $table->decimal('calculated_amount', 10, 2)->default(0.00);
            $table->string('status', 30)->default('approved'); // 'approved', 'pending', 'rejected'
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'school_year_id'], 'stu_disc_student_sy_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_discounts');
        Schema::dropIfExists('discounts');
    }
};

