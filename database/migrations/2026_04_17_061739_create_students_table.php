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
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('lrn')->nullable()->unique();
            $table->string('student_number')->unique();
            $table->string('grade_level');
            $table->foreignId('section_id')->nullable()->constrained()->onDelete('set null');
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();
            $table->text('address')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone')->nullable();
            $table->string('guardian_email')->nullable();
            $table->string('guardian_relationship')->nullable();
            $table->enum('enrollment_status', ['enrolled', 'pending', 'dropped', 'graduated'])->default('pending');
            $table->foreignId('school_year_id')->nullable()->constrained()->onDelete('set null');
            $table->date('date_enrolled')->nullable();
            $table->string('previous_school')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
