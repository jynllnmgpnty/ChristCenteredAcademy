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
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number'); // e.g., 'Room 101', 'Room 202'
            $table->string('building')->default('Main Academic Building');
            $table->string('grade_level')->nullable(); // 'Kinder', 'Grade 1', ..., 'Grade 6', or null (Flex/Hall)
            $table->unsignedSmallInteger('capacity')->default(30);
            $table->enum('status', ['active', 'maintenance', 'planned_expansion'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classrooms');
    }
};
