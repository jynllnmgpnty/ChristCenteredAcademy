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
            $table->integer('age_upon_enrollment')->nullable();
            $table->integer('siblings_count')->nullable();
            $table->string('parental_status')->nullable();
            $table->string('residency_status')->nullable();
            $table->string('home_ownership')->nullable();
            $table->json('father_profile')->nullable();
            $table->json('mother_profile')->nullable();
            $table->json('guardian_profile')->nullable();
            $table->text('dev_flags_physical')->nullable();
            $table->text('dev_flags_social')->nullable();
            $table->text('dev_flags_emotional')->nullable();
            $table->text('dev_flags_cognitive')->nullable();
            $table->text('dev_flags_speech')->nullable();
            $table->text('disciplinary_history')->nullable();
            $table->string('marketing_referral')->nullable();
            $table->json('document_checklist')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'age_upon_enrollment',
                'siblings_count',
                'parental_status',
                'residency_status',
                'home_ownership',
                'father_profile',
                'mother_profile',
                'guardian_profile',
                'dev_flags_physical',
                'dev_flags_social',
                'dev_flags_emotional',
                'dev_flags_cognitive',
                'dev_flags_speech',
                'disciplinary_history',
                'marketing_referral',
                'document_checklist'
            ]);
        });
    }
};
