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
        Schema::create('student_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained('school_years')->restrictOnDelete();
            $table->unsignedInteger('installment_number');
            $table->string('title');
            $table->date('due_date');
            $table->decimal('expected_amount', 10, 2);
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->decimal('balance', 10, 2);
            $table->string('status', 30)->default('pending');
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'school_year_id', 'installment_number'], 'student_installments_stu_sy_num_unique');
            $table->index(['student_id', 'status'], 'student_installments_stu_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_installments');
    }
};

