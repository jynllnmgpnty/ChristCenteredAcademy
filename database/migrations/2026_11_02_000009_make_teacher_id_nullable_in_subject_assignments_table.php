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
        if (Schema::hasTable('subject_assignments') && Schema::hasColumn('subject_assignments', 'teacher_id')) {
            Schema::table('subject_assignments', function (Blueprint $table) {
                $table->unsignedBigInteger('teacher_id')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep nullable on rollback to avoid failing if null-teacher routine schedules exist
    }
};

