<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_contents', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();          // e.g. 'home.hero_title'
            $table->string('label');                  // Human-readable label in admin UI
            $table->longText('value')->nullable();    // The actual content
            $table->enum('type', ['text', 'textarea', 'url'])->default('text');
            $table->string('page');                   // 'home', 'about', 'contact', 'general'
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_contents');
    }
};

