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
        Schema::table('payment_allocations', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_allocations', 'fee_category')) {
                $table->string('fee_category', 50)->nullable()->after('amount')->index(); // 'tuition', 'osf', 'others'
            }
            if (!Schema::hasColumn('payment_allocations', 'period_label')) {
                $table->string('period_label', 100)->nullable()->after('fee_category'); // e.g. 'June', 'July', 'Downpayment'
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_allocations', function (Blueprint $table) {
            $table->dropColumn(['fee_category', 'period_label']);
        });
    }
};

