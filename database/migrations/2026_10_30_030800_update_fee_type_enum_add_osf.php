<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Convert fee_type from enum('tuition','miscellaneous','other') to a free-text
     * varchar(100) column. Existing values are migrated:
     *   'miscellaneous' → 'OSF'
     *   'other'         → 'OSF'
     *   'tuition'       → 'Tuition'
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            // SQLite doesn't support ALTER COLUMN; rebuild via temporary table
            DB::statement('PRAGMA foreign_keys = OFF');

            DB::statement('CREATE TABLE fee_structures_temp AS SELECT * FROM fee_structures');

            // Migrate existing values
            DB::table('fee_structures_temp')->where('fee_type', 'miscellaneous')->update(['fee_type' => 'OSF']);
            DB::table('fee_structures_temp')->where('fee_type', 'other')->update(['fee_type' => 'OSF']);
            DB::table('fee_structures_temp')->where('fee_type', 'tuition')->update(['fee_type' => 'Tuition']);

            Schema::drop('fee_structures');

            Schema::create('fee_structures', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('grade_level');
                $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
                $table->decimal('amount', 10, 2);
                $table->string('fee_type', 100)->default('Tuition');
                $table->text('description')->nullable();
                $table->timestamps();
            });

            DB::statement('
                INSERT INTO fee_structures (id, name, grade_level, school_year_id, amount, fee_type, description, created_at, updated_at)
                SELECT id, name, grade_level, school_year_id, amount, fee_type, description, created_at, updated_at
                FROM fee_structures_temp
            ');

            Schema::drop('fee_structures_temp');

            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            // PostgreSQL / generic SQL: drop enum CHECK constraint if present and convert to VARCHAR(100)
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE fee_structures DROP CONSTRAINT IF EXISTS fee_structures_fee_type_check');
                DB::statement("ALTER TABLE fee_structures ALTER COLUMN fee_type TYPE VARCHAR(100), ALTER COLUMN fee_type SET NOT NULL, ALTER COLUMN fee_type SET DEFAULT 'Tuition'");
            } else {
                Schema::table('fee_structures', function (Blueprint $table) {
                    $table->string('fee_type', 100)->default('Tuition')->change();
                });
            }

            DB::table('fee_structures')->where('fee_type', 'miscellaneous')->update(['fee_type' => 'OSF']);
            DB::table('fee_structures')->where('fee_type', 'other')->update(['fee_type' => 'OSF']);
            DB::table('fee_structures')->where('fee_type', 'tuition')->update(['fee_type' => 'Tuition']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');

            DB::statement('CREATE TABLE fee_structures_temp AS SELECT * FROM fee_structures');

            // Map back to original enum values
            DB::table('fee_structures_temp')->whereRaw("LOWER(fee_type) = 'osf'")->update(['fee_type' => 'miscellaneous']);
            DB::table('fee_structures_temp')->whereRaw("LOWER(fee_type) = 'tuition'")->update(['fee_type' => 'tuition']);
            DB::table('fee_structures_temp')
                ->whereNotIn('fee_type', ['tuition', 'miscellaneous', 'other'])
                ->update(['fee_type' => 'other']);

            Schema::drop('fee_structures');

            Schema::create('fee_structures', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('grade_level');
                $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
                $table->decimal('amount', 10, 2);
                $table->enum('fee_type', ['tuition', 'miscellaneous', 'other'])->default('tuition');
                $table->text('description')->nullable();
                $table->timestamps();
            });

            DB::statement('
                INSERT INTO fee_structures (id, name, grade_level, school_year_id, amount, fee_type, description, created_at, updated_at)
                SELECT id, name, grade_level, school_year_id, amount, fee_type, description, created_at, updated_at
                FROM fee_structures_temp
            ');

            Schema::drop('fee_structures_temp');

            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            DB::table('fee_structures')->whereRaw("LOWER(fee_type) = 'osf'")->update(['fee_type' => 'miscellaneous']);
            DB::table('fee_structures')->whereRaw("LOWER(fee_type) = 'tuition'")->update(['fee_type' => 'tuition']);
            DB::table('fee_structures')
                ->whereNotIn('fee_type', ['tuition', 'miscellaneous', 'other'])
                ->update(['fee_type' => 'other']);

            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE fee_structures DROP CONSTRAINT IF EXISTS fee_structures_fee_type_check');
                DB::statement("ALTER TABLE fee_structures ALTER COLUMN fee_type TYPE VARCHAR(32), ALTER COLUMN fee_type SET NOT NULL, ALTER COLUMN fee_type SET DEFAULT 'tuition'");
                DB::statement("ALTER TABLE fee_structures ADD CONSTRAINT fee_structures_fee_type_check CHECK (fee_type::text = ANY (ARRAY['tuition'::character varying, 'miscellaneous'::character varying, 'other'::character varying]::text[]))");
            } else {
                Schema::table('fee_structures', function (Blueprint $table) {
                    $table->enum('fee_type', ['tuition', 'miscellaneous', 'other'])->default('tuition')->change();
                });
            }
        }
    }
};
