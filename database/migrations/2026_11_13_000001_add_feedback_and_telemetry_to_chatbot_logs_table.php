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
        Schema::table('chatbot_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('chatbot_logs', 'user_role')) {
                $table->string('user_role', 32)->nullable()->after('user_id')->index();
            }
            if (!Schema::hasColumn('chatbot_logs', 'feedback')) {
                $table->string('feedback', 20)->nullable()->after('is_resolved')->index();
            }
            if (!Schema::hasColumn('chatbot_logs', 'response_time_ms')) {
                $table->unsignedInteger('response_time_ms')->nullable()->after('feedback');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chatbot_logs', function (Blueprint $table) {
            $cols = [];
            foreach (['user_role', 'feedback', 'response_time_ms'] as $col) {
                if (Schema::hasColumn('chatbot_logs', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

