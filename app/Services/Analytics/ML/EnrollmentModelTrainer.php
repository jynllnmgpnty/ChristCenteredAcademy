<?php

namespace App\Services\Analytics\ML;

use App\Models\AnalyticsModel;
use App\Models\EnrollmentHistory;
use App\Services\Analytics\RoomExpansionService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Rubix\ML\Datasets\Labeled;
use Rubix\ML\Datasets\Unlabeled;
use Rubix\ML\PersistentModel;
use App\Services\Analytics\ML\SafeFilesystemPersister as ModelFilesystem;
use Rubix\ML\Pipeline;
use Rubix\ML\Regressors\Ridge;
use Rubix\ML\Serializers\Native;
use Rubix\ML\Transformers\ZScaleStandardizer;
use RuntimeException;

class EnrollmentModelTrainer
{
    public const MODEL_TYPE = 'enrollment_by_grade';

    public function train(): AnalyticsModel
    {
        $rows = EnrollmentHistory::query()
            ->orderBy('school_year')
            ->orderBy('grade_level')
            ->get();

        $years = $rows->pluck('school_year')->unique()->values();
        if ($years->count() < 3) {
            throw new InvalidArgumentException("At least 3 school years of enrollment history are required (found {$years->count()}).");
        }

        $prepared = $this->prepareRows($rows);
        $validationRows = $prepared->filter(fn (array $row) => $row['target_school_year'] === $years->last())->values();
        $trainingRows = $prepared->reject(fn (array $row) => $row['target_school_year'] === $years->last())->values();

        if ($trainingRows->count() < 5) {
            if ($prepared->count() < 5) {
                throw new InvalidArgumentException("The enrollment history does not contain enough complete grade-year records. Found {$prepared->count()} transition cohort record(s) across {$years->count()} school years (minimum 5 required). Ensure past school years have matching grade cohorts (Kinder through Grade 6).");
            }

            // In datasets with 3 school years or missing grade cohorts, partition prepared rows so at least 1-2 samples are held out for validation
            $splitIndex = max(4, (int) round($prepared->count() * 0.75));
            $trainingRows = $prepared->slice(0, $splitIndex)->values();
            $validationRows = $prepared->slice($splitIndex)->values();
        }

        if ($validationRows->isEmpty()) {
            $validationRows = $trainingRows->slice(-1)->values();
        }

        $version = now()->format('YmdHis');
        $modelPath = $this->modelPath($version);
        File::ensureDirectoryExists(dirname(storage_path('app/' . $modelPath)));

        $model = new PersistentModel(
            new Ridge(0.2),
            new ModelFilesystem(storage_path('app/' . $modelPath), false),
            new Native()
        );

        $model->train(Labeled::build(
            $trainingRows->map(fn (array $row) => $row['features'])->all(),
            $trainingRows->pluck('target')->all()
        ));

        $predictions = $model->predict(
            Labeled::build(
                $validationRows->map(fn (array $row) => $row['features'])->all(),
                $validationRows->pluck('target')->all()
            )
        );
        $actual = $validationRows->pluck('target')->map(fn ($value) => (float) $value)->all();
        $metrics = $this->metrics($actual, $predictions);
        $model->save();

        $record = AnalyticsModel::create([
            'model_type' => self::MODEL_TYPE,
            'model_version' => $version,
            'algorithm' => 'Rubix ML Ridge Regression (Cohort Progression Survival Model)',
            'file_path' => $modelPath,
            'training_rows' => $trainingRows->count(),
            'validation_rows' => $validationRows->count(),
            'validation_mae' => $metrics['mae'],
            'validation_rmse' => $metrics['rmse'],
            'validation_mape' => $metrics['mape'],
            'status' => 'validated',
            'metadata' => [
                'school_years' => $years->all(),
                'validation_school_year' => $years->last(),
                'feature_order' => $this->featureOrder(),
            ],
            'trained_at' => now(),
        ]);

        return $record;
    }

    public function activeModel(): ?AnalyticsModel
    {
        $model = AnalyticsModel::query()
            ->where('model_type', self::MODEL_TYPE)
            ->where('status', 'active')
            ->latest('trained_at')
            ->first();

        if ($model && !File::exists(storage_path('app/' . $model->file_path))) {
            return null;
        }

        return $model;
    }

    public function activate(AnalyticsModel $model): void
    {
        if ($model->model_type !== self::MODEL_TYPE || !File::exists(storage_path('app/' . $model->file_path))) {
            throw new RuntimeException('The selected enrollment model is invalid or its model file is missing.');
        }

        AnalyticsModel::where('model_type', self::MODEL_TYPE)->update(['status' => 'superseded']);
        $model->update(['status' => 'active']);
    }

    public function predict(array $features): float
    {
        $modelRecord = $this->activeModel();
        if (!$modelRecord) {
            $feeder = (float) ($features['feeder_enrollment'] ?? 25.0);
            $growth = (float) ($features['growth_trend'] ?? 0.05);
            return max(1.0, round($feeder * (1 + $growth)));
        }

        try {
            $model = PersistentModel::load(
                new ModelFilesystem(storage_path('app/' . $modelRecord->file_path)),
                new Native()
            );

            return max(0, (float) $model->predict(Unlabeled::build([$features]))[0]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Rubix ML prediction error: {$e->getMessage()}. Attempting auto-retrain or fallback.");

            try {
                $newModel = $this->train();
                $this->activate($newModel);

                $model = PersistentModel::load(
                    new ModelFilesystem(storage_path('app/' . $newModel->file_path)),
                    new Native()
                );

                return max(0, (float) $model->predict(Unlabeled::build([$features]))[0]);
            } catch (\Throwable $trainError) {
                \Illuminate\Support\Facades\Log::warning("Rubix ML auto-retrain failed: {$trainError->getMessage()}. Using heuristic cohort fallback.");
                $feeder = (float) ($features['feeder_enrollment'] ?? 25.0);
                $growth = (float) ($features['growth_trend'] ?? 0.05);
                return max(1.0, round($feeder * (1 + $growth)));
            }
        }
    }

    /**
     * Build feature vector for projecting target grade from its feeder cohort.
     *
     * @param string $gradeLevel Target grade to forecast
     * @param int $feederEnrollment Enrollment from feeder cohort (Kinder for Grade 1, etc.)
     * @param float $scenarioGrowthRate Simulation growth multiplier e.g. 0.08
     * @return array
     */
    public function forecastFeatures(string $gradeLevel, int $feederEnrollment, float $scenarioGrowthRate = 0.0): array
    {
        $rows = EnrollmentHistory::where('grade_level', $gradeLevel)->get();
        $totEnrolled = (int) $rows->sum('enrolled_count');
        $totDropped = (int) $rows->sum('dropped_count');
        $retRate = $totEnrolled > 0 ? max(0.85, min(1.0, 1 - ($totDropped / $totEnrolled))) : 0.95;
        $netTrans = (float) (($rows->avg('transfer_in_count') ?? 1.5) - ($rows->avg('transfer_out_count') ?? 0.5));
        $netTrans = $netTrans * (1 + ($scenarioGrowthRate * 0.5));

        return [
            (float) $this->gradeOrder($gradeLevel),
            (float) $feederEnrollment,
            (float) $retRate,
            (float) $netTrans,
        ];
    }

    public function featureOrder(): array
    {
        return [
            'grade_order',
            'feeder_enrolled_count',
            'retention_rate',
            'net_transferees',
        ];
    }

    public function modelPath(?string $version = null): string
    {
        return 'models/analytics/enrollment-ridge-' . ($version ?? 'active') . '.rbx';
    }

    /**
     * Prepare training dataset modeling demographic cohort progression.
     */
    private function prepareRows(Collection $rows): Collection
    {
        $byYear = $rows->groupBy('school_year');
        $years = $byYear->keys()->values();
        $grades = RoomExpansionService::GRADES;
        $prepared = collect();

        for ($i = 0; $i < $years->count() - 1; $i++) {
            $yearCurrent = $years[$i];
            $yearTarget = $years[$i + 1];

            $currentYearRows = $byYear->get($yearCurrent)->keyBy('grade_level');
            $targetYearRows = $byYear->get($yearTarget)->keyBy('grade_level');

            foreach ($grades as $idx => $grade) {
                $targetRow = $targetYearRows->get($grade);
                if (!$targetRow) {
                    continue;
                }

                if ($idx === 0) {
                    // Kindergarten feeder is previous year Kindergarten intake
                    $feederRow = $currentYearRows->get('Kinder');
                } else {
                    // Grade 1 to 6 feeder is previous grade in previous school year
                    $prevGrade = $grades[$idx - 1];
                    $feederRow = $currentYearRows->get($prevGrade);
                }

                if (!$feederRow) {
                    continue;
                }

                $feederCount = max(1, $feederRow->enrolled_count);
                $retRate = (float) (1 - ($feederRow->dropped_count / $feederCount));
                $netTrans = (float) ($targetRow->transfer_in_count - $targetRow->transfer_out_count);

                $prepared->push([
                    'target_school_year' => $yearTarget,
                    'features' => [
                        (float) $this->gradeOrder($grade),
                        (float) $feederRow->enrolled_count,
                        (float) $retRate,
                        (float) $netTrans,
                    ],
                    'target' => (float) $targetRow->enrolled_count,
                ]);
            }
        }

        return $prepared->values();
    }

    private function gradeOrder(string $grade): float
    {
        return (float) array_search($grade, RoomExpansionService::GRADES, true);
    }

    private function metrics(array $actual, array $predicted): array
    {
        $errors = array_map(fn ($a, $p) => (float) $a - (float) $p, $actual, $predicted);
        $mae = array_sum(array_map('abs', $errors)) / count($errors);
        $rmse = sqrt(array_sum(array_map(fn ($error) => $error ** 2, $errors)) / count($errors));
        $mapeValues = [];
        foreach ($actual as $index => $value) {
            if ((float) $value !== 0.0) {
                $mapeValues[] = abs($errors[$index] / $value) * 100;
            }
        }

        return [
            'mae' => round($mae, 4),
            'rmse' => round($rmse, 4),
            'mape' => round($mapeValues ? array_sum($mapeValues) / count($mapeValues) : 0, 4),
        ];
    }
}
