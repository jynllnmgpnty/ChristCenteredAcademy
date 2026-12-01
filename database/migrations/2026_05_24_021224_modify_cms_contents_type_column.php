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
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cms_contents DROP CONSTRAINT IF EXISTS cms_contents_type_check');
        }

        Schema::table('cms_contents', function (Blueprint $table) {
            $table->string('type')->default('text')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cms_contents DROP CONSTRAINT IF EXISTS cms_contents_type_check');
            DB::statement("ALTER TABLE cms_contents ADD CONSTRAINT cms_contents_type_check CHECK (type::text = ANY (ARRAY['text'::character varying, 'textarea'::character varying, 'url'::character varying]::text[]))");
            return;
        }

        Schema::table('cms_contents', function (Blueprint $table) {
            $table->enum('type', ['text', 'textarea', 'url'])->default('text')->change();
        });
    }
};
