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
        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'class_id')) {
                $table->unsignedBigInteger('class_id')->nullable();
            }
            if (!Schema::hasColumn('assignments', 'topic')) {
                $table->string('topic')->nullable();
            }
            if (!Schema::hasColumn('assignments', 'type')) {
                $table->string('type')->default('assignment')->after('title'); // assignment, activity, announcement
            }
            if (!Schema::hasColumn('assignments', 'instructions')) {
                $table->text('instructions')->nullable();
            }
            if (!Schema::hasColumn('assignments', 'attachment_file')) {
                $table->string('attachment_file')->nullable();
            }
            if (!Schema::hasColumn('assignments', 'attachment_name')) {
                $table->string('attachment_name')->nullable();
            }
            if (!Schema::hasColumn('assignments', 'points')) {
                $table->integer('points')->nullable();
            }
            if (!Schema::hasColumn('assignments', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable();
            }
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('assignment_submissions', 'status_updated_at')) {
                $table->dateTime('status_updated_at')->nullable()->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            if (Schema::hasColumn('assignments', 'type')) {
                $table->dropColumn('type');
            }
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('assignment_submissions', 'status_updated_at')) {
                $table->dropColumn('status_updated_at');
            }
        });
    }
};
