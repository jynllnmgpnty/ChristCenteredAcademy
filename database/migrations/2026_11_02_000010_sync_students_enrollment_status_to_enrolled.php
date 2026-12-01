<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Decouples academic enrollment from portal login confirmation:
     * Marks all registered learners as officially enrolled while preserving
     * their independent portal credential dispatch queue (credentials_sent_at).
     */
    public function up(): void
    {
        DB::table('students')
            ->where('enrollment_status', 'pending')
            ->update(['enrollment_status' => 'enrolled']);

        DB::table('enrollments')
            ->where('enrollment_status', 'pending')
            ->update(['enrollment_status' => 'enrolled']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reversible only for records without credentials_sent_at if ever rolled back
        DB::table('students')
            ->where('enrollment_status', 'enrolled')
            ->whereNull('credentials_sent_at')
            ->update(['enrollment_status' => 'pending']);

        DB::table('enrollments')
            ->where('enrollment_status', 'enrolled')
            ->whereIn('student_id', function ($query) {
                $query->select('id')->from('students')->whereNull('credentials_sent_at');
            })
            ->update(['enrollment_status' => 'pending']);
    }
};

