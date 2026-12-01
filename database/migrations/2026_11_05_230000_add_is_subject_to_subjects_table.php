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
        Schema::table('subjects', function (Blueprint $table) {
            $table->boolean('is_subject')->default(true)->after('description');
        });

        // Automatically backfill existing non-academic periods / routines to is_subject = false
        $routineKeywords = [
            'arrival',
            'assembly',
            'flag ceremony',
            'recess',
            'lunch',
            'break',
            'dismissal',
            'routine',
            'homeroom routine',
            'dispersal',
            'clean-up',
            'cleanup',
            'quiet time',
        ];

        foreach ($routineKeywords as $keyword) {
            DB::table('subjects')
                ->where(function ($q) use ($keyword) {
                    $q->whereRaw('LOWER(name) LIKE ?', ["%{$keyword}%"])
                      ->orWhereRaw('LOWER(code) LIKE ?', ["%{$keyword}%"]);
                })
                ->update(['is_subject' => false]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropColumn('is_subject');
        });
    }
};

