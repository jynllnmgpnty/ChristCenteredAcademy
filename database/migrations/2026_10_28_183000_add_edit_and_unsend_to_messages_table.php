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
        Schema::table('messages', function (Blueprint $table) {
            if (!Schema::hasColumn('messages', 'content')) {
                $table->text('content')->nullable()->after('receiver_id');
            }
            if (!Schema::hasColumn('messages', 'is_edited')) {
                $table->boolean('is_edited')->default(false)->after('is_read');
            }
            if (!Schema::hasColumn('messages', 'is_unsent')) {
                $table->boolean('is_unsent')->default(false)->after('is_edited');
            }
            if (!Schema::hasColumn('messages', 'edited_at')) {
                $table->timestamp('edited_at')->nullable()->after('is_unsent');
            }
        });

        // Backfill content column from message_text for existing historical records
        if (Schema::hasColumn('messages', 'message_text')) {
            DB::statement('UPDATE messages SET content = message_text WHERE content IS NULL AND message_text IS NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $colsToDrop = [];
            if (Schema::hasColumn('messages', 'edited_at')) $colsToDrop[] = 'edited_at';
            if (Schema::hasColumn('messages', 'is_unsent')) $colsToDrop[] = 'is_unsent';
            if (Schema::hasColumn('messages', 'is_edited')) $colsToDrop[] = 'is_edited';
            if (Schema::hasColumn('messages', 'content')) $colsToDrop[] = 'content';
            if (!empty($colsToDrop)) {
                $table->dropColumn($colsToDrop);
            }
        });
    }
};
