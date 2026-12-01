<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->foreignId('school_year_id')
                ->nullable()
                ->after('id')
                ->constrained('school_years')
                ->nullOnDelete();
            $table->index(['school_year_id', 'start_date']);
        });

        $currentSchoolYearId = DB::table('school_years')->where('is_current', true)->value('id');
        if ($currentSchoolYearId) {
            DB::table('calendar_events')->whereNull('school_year_id')->update(['school_year_id' => $currentSchoolYearId]);
        }
    }

    public function down(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->dropForeign(['school_year_id']);
            $table->dropIndex(['school_year_id', 'start_date']);
            $table->dropColumn('school_year_id');
        });
    }
};
