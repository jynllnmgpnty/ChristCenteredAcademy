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
        if (Schema::hasTable('document_requests') && Schema::hasColumn('document_requests', 'payment_method')) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE document_requests DROP CONSTRAINT IF EXISTS document_requests_payment_method_check');
            }

            Schema::table('document_requests', function (Blueprint $table) {
                $table->string('payment_method', 32)->nullable()->default('cash')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep column nullable to prevent breaking in-flight document requests
    }
};

