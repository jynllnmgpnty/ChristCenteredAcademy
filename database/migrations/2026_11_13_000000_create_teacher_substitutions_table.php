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
        Schema::create('teacher_substitutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_schedule_id')->constrained('class_schedules')->cascadeOnDelete();
            $table->foreignId('subject_assignment_id')->constrained('subject_assignments')->cascadeOnDelete();
            $table->foreignId('original_teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('substitute_teacher_id')->constrained('users')->cascadeOnDelete();
            $table->date('substitute_date');
            $table->string('day_of_week', 20);
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->string('reason', 100);
            $table->text('remarks')->nullable();
            $table->text('lesson_endorsement')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['substitute_date', 'start_time', 'end_time'], 'idx_sub_date_time');
            $table->index(['substitute_teacher_id', 'substitute_date'], 'idx_sub_teacher_date');
            $table->index(['original_teacher_id', 'substitute_date'], 'idx_orig_teacher_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_substitutions');
    }
};

