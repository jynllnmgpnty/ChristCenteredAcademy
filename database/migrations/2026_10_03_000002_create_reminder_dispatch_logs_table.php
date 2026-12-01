<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_dispatch_logs', function (Blueprint $table) {
            $table->id();
            $table->string('recipient');
            $table->string('channel');
            $table->string('type');
            $table->text('content');
            $table->string('status');
            $table->text('failure_reason')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_dispatch_logs');
    }
};
