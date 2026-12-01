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
        Schema::create('student_academic_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('school_year_id')->constrained('school_years')->onDelete('cascade');
            $table->string('grade_level');
            $table->string('section')->nullable()->default('Regular');
            $table->decimal('general_average', 5, 2)->nullable();
            $table->string('promotion_status')->default('promoted'); // promoted, retained, graduated, transferred_out, dropped
            $table->string('promoted_to_grade_level')->nullable();
            $table->text('remarks')->nullable();
            $table->string('action_taken_by')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'school_year_id'], 'student_sy_unique');
            $table->index(['school_year_id', 'grade_level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_academic_histories');
    }
};
