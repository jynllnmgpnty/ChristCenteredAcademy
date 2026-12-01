<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The archive action is a profile-level state. The original enum did not
     * include "archived", so SQLite/PostgreSQL CHECK constraints
     * rejected the write. A string column keeps the existing values and adds
     * room for future lifecycle states.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE students DROP CONSTRAINT IF EXISTS students_enrollment_status_check');
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('enrollment_status', 30)->default('pending')->change();
        });
    }

    public function down(): void
    {
        DB::table('students')
            ->where('enrollment_status', 'archived')
            ->update(['enrollment_status' => 'pending']);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE students DROP CONSTRAINT IF EXISTS students_enrollment_status_check');
            DB::statement("ALTER TABLE students ADD CONSTRAINT students_enrollment_status_check CHECK (enrollment_status::text = ANY (ARRAY['enrolled'::character varying, 'pending'::character varying, 'dropped'::character varying, 'graduated'::character varying]::text[]))");
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            $table->enum('enrollment_status', ['enrolled', 'pending', 'dropped', 'graduated'])
                ->default('pending')
                ->change();
        });
    }
};
