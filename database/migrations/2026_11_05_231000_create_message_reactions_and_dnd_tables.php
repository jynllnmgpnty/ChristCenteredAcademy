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
        // 1. Add dnd_enabled to users table
        if (!Schema::hasColumn('users', 'dnd_enabled')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('dnd_enabled')->default(false)->after('is_active');
            });
        }

        // 2. Create message_reactions table
        if (!Schema::hasTable('message_reactions')) {
            Schema::create('message_reactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('message_id')->constrained('messages')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('reaction', 16); // 'like', 'heart', 'laugh', 'wow', 'sad', 'pray'
                $table->timestamps();

                $table->unique(['message_id', 'user_id', 'reaction']);
                $table->index(['message_id', 'reaction']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_reactions');

        if (Schema::hasColumn('users', 'dnd_enabled')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('dnd_enabled');
            });
        }
    }
};

