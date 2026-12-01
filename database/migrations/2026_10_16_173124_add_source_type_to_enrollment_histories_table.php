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
        Schema::table('enrollment_histories', function (Blueprint $table) {
            $table->string('source_type', 30)->default('legacy_import')->after('room_count');
            $table->timestamp('archived_at')->nullable()->after('source_type');
            $table->string('archived_by', 191)->nullable()->after('archived_at');
            $table->index('source_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('enrollment_histories', function (Blueprint $table) {
            $table->dropIndex(['source_type']);
            $table->dropColumn(['source_type', 'archived_at', 'archived_by']);
        });
    }
};
