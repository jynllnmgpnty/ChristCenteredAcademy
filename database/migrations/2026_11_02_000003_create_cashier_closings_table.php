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
        Schema::create('cashier_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('school_year_id')->constrained('school_years')->restrictOnDelete();
            $table->date('closing_date');
            $table->decimal('opening_float', 10, 2)->default(0);
            $table->decimal('gross_collections', 10, 2)->default(0);
            $table->decimal('cash_collections', 10, 2)->default(0);
            $table->decimal('gcash_collections', 10, 2)->default(0);
            $table->decimal('bank_collections', 10, 2)->default(0);
            $table->decimal('check_collections', 10, 2)->default(0);
            $table->decimal('actual_cash_counted', 10, 2)->default(0);
            $table->decimal('cash_variance', 10, 2)->default(0);
            $table->string('status', 30)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['cashier_id', 'closing_date'], 'cashier_closings_cashier_date_idx');
        });

        Schema::create('cashier_closing_denominations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashier_closing_id')->constrained('cashier_closings')->cascadeOnDelete();
            $table->string('denomination', 20);
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['cashier_closing_id', 'denomination'], 'cashier_denominations_closing_denom_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cashier_closing_denominations');
        Schema::dropIfExists('cashier_closings');
    }
};

