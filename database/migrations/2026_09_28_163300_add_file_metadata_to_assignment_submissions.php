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
        Schema::table('assignment_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('assignment_submissions', 'file_name')) {
                $table->string('file_name')->nullable()->after('submission_file');
            }
            if (!Schema::hasColumn('assignment_submissions', 'file_type')) {
                $table->string('file_type', 20)->nullable()->after('file_name');
            }
            if (!Schema::hasColumn('assignment_submissions', 'file_size')) {
                $table->unsignedBigInteger('file_size')->nullable()->after('file_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignment_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('assignment_submissions', 'file_name')) {
                $table->dropColumn('file_name');
            }
            if (Schema::hasColumn('assignment_submissions', 'file_type')) {
                $table->dropColumn('file_type');
            }
            if (Schema::hasColumn('assignment_submissions', 'file_size')) {
                $table->dropColumn('file_size');
            }
        });
    }
};
