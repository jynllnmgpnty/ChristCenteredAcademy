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
        Schema::create('installment_policies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('grade_level', 50); // e.g. "Kindergarten", "Grade 1", "All"
            $table->foreignId('school_year_id')->constrained('school_years')->restrictOnDelete();
            $table->string('payment_scheme', 30)->default('installment'); // 'installment', 'full_payment'
            $table->decimal('downpayment_amount', 10, 2)->default(5000.00);
            $table->unsignedInteger('number_of_installments')->default(10);
            $table->string('frequency', 30)->default('monthly'); // 'monthly', 'quarterly'
            $table->decimal('monthly_tuition_fee', 10, 2)->nullable(); // e.g. 1500, 1700, 1900
            $table->unsignedInteger('due_day_of_month')->default(15);
            $table->json('breakdown_rules')->nullable(); // structured milestones, e.g. OSF tranches, Activity fee months
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['school_year_id', 'grade_level', 'payment_scheme'], 'inst_policies_sy_grade_scheme_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('installment_policies');
    }
};

