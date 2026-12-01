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
        if (Schema::hasTable('students') && Schema::hasColumn('students', 'discount_code')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('discount_code', 255)->nullable()->change();
            });
        }

        if (Schema::hasTable('enrollments') && Schema::hasColumn('enrollments', 'discount_code')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->string('discount_code', 255)->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('students') && Schema::hasColumn('students', 'discount_code')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('discount_code', 50)->nullable()->change();
            });
        }

        if (Schema::hasTable('enrollments') && Schema::hasColumn('enrollments', 'discount_code')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->string('discount_code', 50)->nullable()->change();
            });
        }
    }
};
