<?php

namespace App\Services;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Services\Analytics\ML\DocumentRequestModelTrainer;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DocumentRequestPredictionService
{
    public const METHOD_BASELINE = 'BASELINE';
    public const METHOD_WORKLOAD_ADJUSTED = 'WORKLOAD_ADJUSTED';
    public const METHOD_HISTORICAL = 'HISTORICAL';
    public const METHOD_RUBIX_ML = 'RUBIX_ML_REGRESSION';

    public const HISTORICAL_THRESHOLD = 10;

    protected DocumentWorkingDayService $workingDayService;
    protected DocumentRequestModelTrainer $modelTrainer;

    public function __construct(
        DocumentWorkingDayService $workingDayService,
        DocumentRequestModelTrainer $modelTrainer
    ) {
        $this->workingDayService = $workingDayService;
        $this->modelTrainer = $modelTrainer;
    }

    /**
     * Compute predicted duration and estimated claiming date.
     */
    public function predict(
        DocumentType $type,
        Carbon $submissionDate,
        int $quantity = 1,
        ?int $excludeRequestId = null
    ): array {
        // Active requests ahead in queue (status: pending or processing, created before this request)
        $activeAheadQuery = DocumentRequest::query()
            ->whereIn('status', ['pending', 'processing'])
            ->where('created_at', '<', $submissionDate);

        if ($excludeRequestId) {
            $activeAheadQuery->where('id', '!=', $excludeRequestId);
        }

        $activeAhead = $activeAheadQuery->count();
        $baseDays = (float) max(1, $type->processing_days ?? 1);
        $queueDays = 0;
        $method = self::METHOD_BASELINE;
        $totalDays = $baseDays;

        // ── 1. Check Rubix ML Trained Model (Tier 4) ──────────────────────
        if ($this->modelTrainer->isModelAvailable()) {
            $mlPredicted = $this->modelTrainer->predictDuration($type, $quantity, $activeAhead, $submissionDate);
            if ($mlPredicted !== null && $mlPredicted > 0) {
                $totalDays = $mlPredicted;
                $method = self::METHOD_RUBIX_ML;

                $estimatedClaimDate = $this->workingDayService->addWorkingDays($submissionDate, (int) ceil($totalDays));

                return [
                    'predicted_processing_days' => round($totalDays, 1),
                    'predicted_claim_date' => $estimatedClaimDate,
                    'prediction_method' => $method,
                    'base_days' => round($totalDays, 1),
                    'queue_days' => 0,
                    'active_ahead' => $activeAhead,
                    'daily_capacity' => $type->daily_capacity,
                    'prediction_generated_at' => now(),
                ];
            }
        }

        // ── 2. Check Historical Sample (Tier 3) ──────────────────────────
        $completedRecords = $this->getValidCompletedRecords($type->id);
        if ($completedRecords->count() >= self::HISTORICAL_THRESHOLD) {
            $durations = $completedRecords->map(function ($req) {
                return $this->workingDayService->calculateWorkingDaysBetween(
                    Carbon::parse($req->processing_started_at),
                    Carbon::parse($req->ready_at)
                );
            })->sort()->values();

            $baseDays = (float) $this->calculateMedian($durations);
            $method = self::METHOD_HISTORICAL;
        } else {
            // ── 3. Rule-Based Baseline (Tier 1) ──────────────────────────
            $baseDays = (float) max(1, $type->processing_days ?? 1);
            $method = self::METHOD_BASELINE;
        }

        // ── 4. Evaluate Active Workload Queue (Tier 2 Adjustment) ─────────
        if ($type->workload_adjustment_enabled && !empty($type->daily_capacity) && $type->daily_capacity > 0) {
            $queueDays = (int) ceil($activeAhead / (float) $type->daily_capacity);
            $totalDays = $baseDays + $queueDays;
            if ($method === self::METHOD_BASELINE && $queueDays > 0) {
                $method = self::METHOD_WORKLOAD_ADJUSTED;
            }
        } else {
            $queueDays = 0;
            $totalDays = $baseDays;
        }

        $estimatedClaimDate = $this->workingDayService->addWorkingDays($submissionDate, (int) ceil($totalDays));

        return [
            'predicted_processing_days' => round($totalDays, 1),
            'predicted_claim_date' => $estimatedClaimDate,
            'prediction_method' => $method,
            'base_days' => round($baseDays, 1),
            'queue_days' => $queueDays,
            'active_ahead' => $activeAhead,
            'daily_capacity' => $type->daily_capacity,
            'prediction_generated_at' => now(),
        ];
    }

    /**
     * Compute and record the prediction directly onto a DocumentRequest model.
     */
    public function recordPrediction(DocumentRequest $request): DocumentRequest
    {
        $type = $request->documentType ?? DocumentType::findOrFail($request->document_type_id);
        $submissionDate = $request->created_at ? Carbon::parse($request->created_at) : now();

        $prediction = $this->predict($type, $submissionDate, (int) ($request->quantity ?? 1), $request->id);

        $request->predicted_processing_days = $prediction['predicted_processing_days'];
        $request->predicted_claim_date = $prediction['predicted_claim_date'];
        $request->prediction_method = $prediction['prediction_method'];
        $request->prediction_generated_at = $prediction['prediction_generated_at'];

        if (empty($request->appointment_date)) {
            $request->appointment_date = $prediction['predicted_claim_date'];
        }

        $request->save();

        return $request;
    }

    /**
     * Get valid completed records with processing timestamps for a document type.
     */
    public function getValidCompletedRecords(int $documentTypeId): Collection
    {
        return DocumentRequest::query()
            ->where('document_type_id', $documentTypeId)
            ->whereIn('status', ['ready', 'released'])
            ->whereNotNull('processing_started_at')
            ->whereNotNull('ready_at')
            ->get()
            ->filter(function (DocumentRequest $req) {
                return Carbon::parse($req->ready_at)->gte(Carbon::parse($req->processing_started_at));
            })->values();
    }

    /**
     * Calculate statistical median from a collection of numeric values.
     */
    public function calculateMedian(Collection $values): float
    {
        $count = $values->count();
        if ($count === 0) {
            return 1.0;
        }

        $middle = (int) floor($count / 2);
        if ($count % 2 === 1) {
            return (float) $values->get($middle);
        }

        return round(((float) $values->get($middle - 1) + (float) $values->get($middle)) / 2.0, 1);
    }
}

