<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('enrollments')) {
            Schema::create('enrollments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->foreignId('school_year_id')->constrained('school_years')->onDelete('cascade');
                $table->string('grade_level', 50);
                $table->unsignedBigInteger('section_id')->nullable();
                $table->string('section', 100)->nullable()->default('Regular');
                $table->string('enrollment_status', 30)->default('enrolled');
                $table->string('payment_scheme', 30)->default('installment');
                $table->date('date_enrolled')->nullable();
                $table->unsignedSmallInteger('age_upon_enrollment')->nullable();
                $table->string('previous_school')->nullable();
                $table->text('remarks')->nullable();
                $table->json('document_checklist')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'school_year_id'], 'student_school_year_unique');
                $table->index(['school_year_id', 'grade_level']);
                $table->index('student_id');
            });
        }

        // Zero-Loss Data Backfill: Populate enrollments from existing students
        if (Schema::hasTable('students')) {
            $students = DB::table('students')->whereNotNull('school_year_id')->get();
            foreach ($students as $stu) {
                DB::table('enrollments')->insertOrIgnore([
                    'student_id'          => $stu->id,
                    'school_year_id'      => $stu->school_year_id,
                    'grade_level'         => $stu->grade_level,
                    'section_id'          => $stu->section_id ?? null,
                    'section'             => 'Regular',
                    'enrollment_status'   => $stu->enrollment_status ?? 'enrolled',
                    'payment_scheme'      => $stu->payment_scheme ?? 'installment',
                    'date_enrolled'       => $stu->date_enrolled ?? null,
                    'age_upon_enrollment' => $stu->age_upon_enrollment ?? null,
                    'previous_school'     => $stu->previous_school ?? null,
                    'remarks'             => $stu->remarks ?? null,
                    'document_checklist'  => $stu->document_checklist ?? null,
                    'created_at'          => $stu->created_at ?? now(),
                    'updated_at'          => $stu->updated_at ?? now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
