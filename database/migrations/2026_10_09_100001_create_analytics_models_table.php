<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_models', function (Blueprint $table) {
            $table->id();
            $table->string('model_type', 80);
            $table->string('model_version', 40)->unique();
            $table->string('algorithm', 80);
            $table->string('file_path');
            $table->unsignedInteger('training_rows');
            $table->unsignedInteger('validation_rows')->default(0);
            $table->decimal('validation_mae', 12, 4)->nullable();
            $table->decimal('validation_rmse', 12, 4)->nullable();
            $table->decimal('validation_mape', 12, 4)->nullable();
            $table->string('status', 20)->default('validated');
            $table->json('metadata')->nullable();
            $table->timestamp('trained_at');
            $table->timestamps();

            $table->index(['model_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_models');
    }
};
