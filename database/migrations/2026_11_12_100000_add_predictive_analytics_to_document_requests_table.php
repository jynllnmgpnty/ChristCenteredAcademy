<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('document_types', function (Blueprint $table) {
            if (!Schema::hasColumn('document_types', 'daily_capacity')) {
                $table->unsignedInteger('daily_capacity')->nullable()->after('processing_days')->comment('Max processing capacity per working day');
            }
            if (!Schema::hasColumn('document_types', 'workload_adjustment_enabled')) {
                $table->boolean('workload_adjustment_enabled')->default(true)->after('daily_capacity');
            }
        });

        Schema::table('document_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('document_requests', 'tracking_number')) {
                $table->string('tracking_number', 32)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('document_requests', 'processing_started_at')) {
                $table->timestamp('processing_started_at')->nullable()->after('appointment_time');
            }
            if (!Schema::hasColumn('document_requests', 'ready_at')) {
                $table->timestamp('ready_at')->nullable()->after('processing_started_at');
            }
            if (!Schema::hasColumn('document_requests', 'predicted_processing_days')) {
                $table->decimal('predicted_processing_days', 5, 2)->nullable()->after('admin_claim_date');
            }
            if (!Schema::hasColumn('document_requests', 'predicted_claim_date')) {
                $table->date('predicted_claim_date')->nullable()->after('predicted_processing_days');
            }
            if (!Schema::hasColumn('document_requests', 'prediction_method')) {
                $table->string('prediction_method', 32)->nullable()->after('predicted_claim_date');
            }
            if (!Schema::hasColumn('document_requests', 'prediction_generated_at')) {
                $table->timestamp('prediction_generated_at')->nullable()->after('prediction_method');
            }
            if (!Schema::hasColumn('document_requests', 'prediction_override_reason')) {
                $table->text('prediction_override_reason')->nullable()->after('prediction_generated_at');
            }
            if (!Schema::hasColumn('document_requests', 'delay_reason')) {
                $table->text('delay_reason')->nullable()->after('prediction_override_reason');
            }
        });

        // Backfill tracking numbers and initial status timestamps for existing records
        $existing = DB::table('document_requests')->select('id', 'created_at', 'status', 'processed_at', 'released_at', 'appointment_date', 'tracking_number')->get();
        foreach ($existing as $req) {
            $updates = [];

            if (empty($req->tracking_number)) {
                $year = $req->created_at ? Carbon::parse($req->created_at)->format('Y') : date('Y');
                $updates['tracking_number'] = sprintf('DOC-%s-%05d', $year, $req->id);
            }

            if (in_array($req->status, ['processing', 'ready', 'released'])) {
                $updates['processing_started_at'] = $req->processed_at ?? $req->created_at ?? now();
            }

            if (in_array($req->status, ['ready', 'released'])) {
                $updates['ready_at'] = $req->released_at ?? $req->processed_at ?? $req->created_at ?? now();
            }

            if (!empty($req->appointment_date)) {
                $updates['predicted_claim_date'] = $req->appointment_date;
                $updates['prediction_method'] = 'BASELINE';
            }

            if (!empty($updates)) {
                DB::table('document_requests')->where('id', $req->id)->update($updates);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            $cols = [
                'delay_reason',
                'prediction_override_reason',
                'prediction_generated_at',
                'prediction_method',
                'predicted_claim_date',
                'predicted_processing_days',
                'ready_at',
                'processing_started_at',
                'tracking_number',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('document_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('document_types', function (Blueprint $table) {
            if (Schema::hasColumn('document_types', 'workload_adjustment_enabled')) {
                $table->dropColumn('workload_adjustment_enabled');
            }
            if (Schema::hasColumn('document_types', 'daily_capacity')) {
                $table->dropColumn('daily_capacity');
            }
        });
    }
};

