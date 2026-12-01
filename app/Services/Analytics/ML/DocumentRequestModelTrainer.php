<?php

namespace App\Services\Analytics\ML;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Services\DocumentWorkingDayService;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Rubix\ML\Datasets\Labeled;
use Rubix\ML\Datasets\Unlabeled;
use Rubix\ML\PersistentModel;
use Rubix\ML\Pipeline;
use Rubix\ML\Regressors\Ridge;
use Rubix\ML\Serializers\Native;
use Rubix\ML\Transformers\ZScaleStandardizer;
use RuntimeException;

class DocumentRequestModelTrainer
{
    public const MIN_TRAINING_RECORDS = 15;
    public const MODEL_PATH = 'models/document_requests/latest.model';
    public const METADATA_PATH = 'models/document_requests/metadata.json';

    protected DocumentWorkingDayService $workingDayService;

    public function __construct(DocumentWorkingDayService $workingDayService)
    {
        $this->workingDayService = $workingDayService;
    }

    /**
     * Train, evaluate, and persist the Rubix ML regressor for document request processing durations.
     */
    public function train(): array
    {
        $records = DocumentRequest::query()
            ->with('documentType')
            ->whereIn('status', ['ready', 'released'])
            ->whereNotNull('processing_started_at')
            ->whereNotNull('ready_at')
            ->orderBy('id', 'asc')
            ->get();

        $validRecords = $records->filter(function (DocumentRequest $req) {
            return $req->ready_at && $req->processing_started_at &&
                Carbon::parse($req->ready_at)->gte(Carbon::parse($req->processing_started_at));
        })->values();

        if ($validRecords->count() < self::MIN_TRAINING_RECORDS) {
            throw new RuntimeException(
                "Insufficient completed document request records for Rubix ML training. Found {$validRecords->count()} record(s), minimum " . self::MIN_TRAINING_RECORDS . " required."
            );
        }

        $samples = [];
        $targets = [];

        foreach ($validRecords as $req) {
            $started = Carbon::parse($req->processing_started_at);
            $ready = Carbon::parse($req->ready_at);
            $created = Carbon::parse($req->created_at ?? $started);

            $duration = $this->workingDayService->calculateWorkingDaysBetween($started, $ready);

            // Active queue ahead at the moment this request was created
            $queueAhead = DocumentRequest::query()
                ->whereIn('status', ['pending', 'processing'])
                ->where('created_at', '<', $created)
                ->where('id', '!=', $req->id)
                ->count();

            $isPeakMonth = in_array($created->month, [4, 5, 6, 7, 8, 9]) ? 1.0 : 0.0;
            $dayOfWeek = (float) $created->dayOfWeek; // 1 = Monday ... 5 = Friday
            $baseDays = (float) ($req->documentType?->processing_days ?? 2);

            $samples[] = [
                $baseDays,
                (float) max(1, $req->quantity),
                (float) $queueAhead,
                $dayOfWeek,
                $isPeakMonth,
            ];
            $targets[] = (float) max(0.5, $duration);
        }

        $totalCount = count($samples);
        $splitIndex = max(10, (int) round($totalCount * 0.8));
        $trainSamples = array_slice($samples, 0, $splitIndex);
        $trainTargets = array_slice($targets, 0, $splitIndex);

        $valSamples = array_slice($samples, $splitIndex);
        $valTargets = array_slice($targets, $splitIndex);

        if (empty($valSamples)) {
            $valSamples = array_slice($trainSamples, -2);
            $valTargets = array_slice($trainTargets, -2);
        }

        $fullPath = storage_path('app/' . self::MODEL_PATH);
        File::ensureDirectoryExists(dirname($fullPath));

        $estimator = new PersistentModel(
            new Pipeline([
                new ZScaleStandardizer(),
            ], new Ridge(0.2)),
            new SafeFilesystemPersister($fullPath),
            new Native()
        );

        $trainDataset = new Labeled($trainSamples, $trainTargets);
        $estimator->train($trainDataset);

        // Validation evaluation
        $valDataset = new Unlabeled($valSamples);
        $predictions = $estimator->predict($valDataset);

        $errors = [];
        $withinTolerance = 0;
        foreach ($predictions as $idx => $pred) {
            $actual = $valTargets[$idx];
            $absError = abs($pred - $actual);
            $errors[] = $absError;
            if ($absError <= 1.0) { // within 1 working day tolerance
                $withinTolerance++;
            }
        }

        $mae = count($errors) > 0 ? array_sum($errors) / count($errors) : 0.0;
        $accuracyRate = count($valTargets) > 0 ? round(($withinTolerance / count($valTargets)) * 100, 1) : 100.0;

        $metadata = [
            'version' => now()->format('YmdHis'),
            'algorithm' => 'Rubix ML Ridge Regressor with Z-Scale Standardization',
            'features' => ['base_processing_days', 'quantity', 'queue_depth', 'day_of_week', 'is_peak_period'],
            'total_samples' => $totalCount,
            'train_samples' => count($trainSamples),
            'val_samples' => count($valSamples),
            'mae' => round($mae, 2),
            'accuracy_rate' => $accuracyRate,
            'trained_at' => now()->toIso8601String(),
        ];

        File::put(storage_path('app/' . self::METADATA_PATH), json_encode($metadata, JSON_PRETTY_PRINT));

        // Save persistent model to disk
        $estimator->save();

        return $metadata;
    }

    /**
     * Determine if a valid Rubix ML model artifact is present on disk.
     */
    public function isModelAvailable(): bool
    {
        return File::exists(storage_path('app/' . self::MODEL_PATH)) &&
               File::exists(storage_path('app/' . self::METADATA_PATH));
    }

    /**
     * Retrieve trained model metadata if available.
     */
    public function getMetadata(): ?array
    {
        $metaPath = storage_path('app/' . self::METADATA_PATH);
        if (!File::exists($metaPath)) {
            return null;
        }

        $json = @file_get_contents($metaPath);
        return $json ? json_decode($json, true) : null;
    }

    /**
     * Run inference using the trained Rubix ML regressor.
     * Returns predicted processing duration in working days, or null if model unavailable/fails.
     */
    public function predictDuration(DocumentType|int $docType, int $quantity, int $queueAhead, Carbon $submissionDate): ?float
    {
        if (!$this->isModelAvailable()) {
            return null;
        }

        try {
            $estimator = PersistentModel::load(
                new SafeFilesystemPersister(storage_path('app/' . self::MODEL_PATH)),
                new Native()
            );

            if ($docType instanceof DocumentType) {
                $baseDays = (float) ($docType->processing_days ?? 2);
            } else {
                $found = DocumentType::find($docType);
                $baseDays = (float) ($found?->processing_days ?? 2);
            }

            $isPeakMonth = in_array($submissionDate->month, [4, 5, 6, 7, 8, 9]) ? 1.0 : 0.0;
            $dayOfWeek = (float) $submissionDate->dayOfWeek;

            $featureVector = [
                $baseDays,
                (float) max(1, $quantity),
                (float) max(0, $queueAhead),
                $dayOfWeek,
                $isPeakMonth,
            ];

            $dataset = new Unlabeled([$featureVector]);
            $predictions = $estimator->predict($dataset);

            $predictedVal = (float) ($predictions[0] ?? 1.0);
            return max(1.0, round($predictedVal, 1));
        } catch (\Throwable $e) {
            Log::warning("Rubix ML document prediction error: {$e->getMessage()}. Gracefully falling back to statistical/rule engine.");
            return null;
        }
    }
}
