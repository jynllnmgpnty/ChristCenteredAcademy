<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'reference_number')) {
                $table->string('reference_number')->nullable()->after('or_number')->index();
            }
            if (!Schema::hasColumn('payments', 'status')) {
                $table->string('status', 30)->default('posted')->after('payment_method')->index();
            }
            if (!Schema::hasColumn('payments', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('payments', 'voided_by')) {
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('payments', 'void_reason')) {
                $table->text('void_reason')->nullable()->after('voided_by');
            }
            // Allow student_fee_id to be nullable for multi-item allocations
            $table->unsignedBigInteger('student_fee_id')->nullable()->change();

            // Unique index for Official Receipt (OR) numbers
            $table->unique('or_number', 'payments_or_number_unique');
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('student_fee_id')->constrained('student_fees')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['payment_id', 'student_fee_id'], 'payment_allocations_pay_fee_unique');
        });

        // Backfill existing payments into payment_allocations
        $existingPayments = DB::table('payments')->whereNotNull('student_fee_id')->get();
        foreach ($existingPayments as $p) {
            DB::table('payment_allocations')->insertOrIgnore([
                'payment_id'     => $p->id,
                'student_fee_id' => $p->student_fee_id,
                'amount'         => $p->amount,
                'created_at'     => $p->created_at ?? now(),
                'updated_at'     => $p->updated_at ?? now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique('payments_or_number_unique');
            if (Schema::hasColumn('payments', 'voided_by')) {
                $table->dropForeign(['voided_by']);
            }
            $table->dropColumn([
                'reference_number',
                'status',
                'voided_at',
                'voided_by',
                'void_reason',
            ]);
        });
    }
};

