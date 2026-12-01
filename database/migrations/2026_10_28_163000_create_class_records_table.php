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
        Schema::create('class_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_assignment_id')->constrained('subject_assignments')->cascadeOnDelete();
            $table->unsignedTinyInteger('quarter'); // 1 = Term 1, 2 = Term 2, 3 = Term 3
            $table->string('preset', 50)->default('g4-10-core');
            $table->string('transmute', 20)->default('adjusted'); // 'adjusted' or 'none'
            $table->json('components')->nullable(); // Component headers, weights, scoring modes, columns, HPS, shares
            $table->json('scores')->nullable();     // Raw student scores mapping: { student_id: { col_id: score } }
            $table->timestamps();

            $table->unique(['subject_assignment_id', 'quarter'], 'unique_assignment_term_record');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_records');
    }
};

