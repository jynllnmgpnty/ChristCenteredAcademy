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
        if (!Schema::hasTable('payment_channels')) {
            Schema::create('payment_channels', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique(); // cash, gcash, bank_transfer
                $table->string('label', 100);
                $table->string('bank_name', 120)->nullable();
                $table->string('account_name', 150)->nullable();
                $table->string('account_number', 100)->nullable();
                $table->string('qr_image_path', 255)->nullable();
                $table->text('instructions')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            DB::table('payment_channels')->insert([
                [
                    'code'           => 'cash',
                    'label'          => 'Cash (School Cashier)',
                    'bank_name'      => null,
                    'account_name'   => 'Christ Centered Academy Finance Desk',
                    'account_number' => null,
                    'qr_image_path'  => null,
                    'instructions'   => 'Please pay directly at the School Cashier Window (Mon–Fri, 8:00 AM – 4:00 PM) and present your Tracking Number.',
                    'is_active'      => true,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ],
                [
                    'code'           => 'gcash',
                    'label'          => 'GCash E-Wallet',
                    'bank_name'      => 'GCash',
                    'account_name'   => 'Christ Centered Academy',
                    'account_number' => null,
                    'qr_image_path'  => null,
                    'instructions'   => 'Scan the GCash QR code or send the exact fee to the official school GCash number below, then submit your GCash Reference Number for cashier verification.',
                    'is_active'      => true,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ],
                [
                    'code'           => 'bank_transfer',
                    'label'          => 'Bank Transfer / Deposit',
                    'bank_name'      => 'Official School Bank Account',
                    'account_name'   => 'Christ Centered Academy of Lipa City Inc.',
                    'account_number' => null,
                    'qr_image_path'  => null,
                    'instructions'   => 'Transfer the exact fee to the official school bank account listed below, then submit your deposit or transaction reference number for verification.',
                    'is_active'      => true,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ],
            ]);
        }

        Schema::table('document_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('document_requests', 'payment_method')) {
                $table->string('payment_method', 32)->nullable()->default('cash')->after('is_paid');
            }
            if (!Schema::hasColumn('document_requests', 'payment_id')) {
                $table->foreignId('payment_id')->nullable()->after('payment_method')->constrained('payments')->nullOnDelete();
            }
            if (!Schema::hasColumn('document_requests', 'parent_payment_reference')) {
                $table->string('parent_payment_reference', 100)->nullable()->after('payment_id');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'document_request_id')) {
                $table->foreignId('document_request_id')->nullable()->after('student_fee_id')->constrained('document_requests')->nullOnDelete();
            }
            if (!Schema::hasColumn('payments', 'payment_category')) {
                $table->string('payment_category', 32)->default('assessed_fee')->after('document_request_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'document_request_id')) {
                $table->dropForeign(['document_request_id']);
                $table->dropColumn('document_request_id');
            }
            if (Schema::hasColumn('payments', 'payment_category')) {
                $table->dropColumn('payment_category');
            }
        });

        Schema::table('document_requests', function (Blueprint $table) {
            if (Schema::hasColumn('document_requests', 'payment_id')) {
                $table->dropForeign(['payment_id']);
                $table->dropColumn('payment_id');
            }
            if (Schema::hasColumn('document_requests', 'payment_method')) {
                $table->dropColumn('payment_method');
            }
            if (Schema::hasColumn('document_requests', 'parent_payment_reference')) {
                $table->dropColumn('parent_payment_reference');
            }
        });

        Schema::dropIfExists('payment_channels');
    }
};

