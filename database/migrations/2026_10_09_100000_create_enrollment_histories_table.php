<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollment_histories', function (Blueprint $table) {
            $table->id();
            $table->string('school_year', 20);
            $table->string('grade_level', 30);
            $table->unsignedInteger('enrolled_count');
            $table->unsignedInteger('new_enrollees')->default(0);
            $table->unsignedInteger('retained_count')->default(0);
            $table->unsignedInteger('transfer_in_count')->default(0);
            $table->unsignedInteger('transfer_out_count')->default(0);
            $table->unsignedInteger('dropped_count')->default(0);
            $table->unsignedInteger('graduated_count')->default(0);
            $table->unsignedInteger('section_count')->default(0);
            $table->unsignedInteger('room_count')->default(0);
            $table->timestamps();

            $table->unique(['school_year', 'grade_level']);
            $table->index(['grade_level', 'school_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_histories');
    }
};
