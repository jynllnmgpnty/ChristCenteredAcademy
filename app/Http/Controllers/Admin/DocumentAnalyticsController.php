<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Services\Analytics\ML\DocumentRequestModelTrainer;
use App\Services\AuditLogger;
use App\Services\DocumentRequestPredictionService;
use App\Services\DocumentWorkingDayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentAnalyticsController extends Controller
{
    protected DocumentWorkingDayService $workingDayService;
    protected DocumentRequestPredictionService $predictionService;
    protected DocumentRequestModelTrainer $modelTrainer;

    public function __construct(
        DocumentWorkingDayService $workingDayService,
        DocumentRequestPredictionService $predictionService,
        DocumentRequestModelTrainer $modelTrainer
    ) {
        $this->workingDayService = $workingDayService;
        $this->predictionService = $predictionService;
        $this->modelTrainer = $modelTrainer;
    }

    public function index(Request $request)
    {
        $documentTypes = DocumentType::orderBy('name')->get();

        // ── 1. Master KPIs ────────────────────────────────────────────────
        $totalRequests = DocumentRequest::count();
        $activeQueue = DocumentRequest::whereIn('status', ['pending', 'processing'])->count();
        
        $completedRecords = DocumentRequest::query()
            ->whereIn('status', ['ready', 'released'])
            ->whereNotNull('processing_started_at')
            ->whereNotNull('ready_at')
            ->get()
            ->filter(function ($req) {
                return Carbon::parse($req->ready_at)->gte(Carbon::parse($req->processing_started_at));
            })->values();

        $completedCount = $completedRecords->count();

        // Actual durations
        $durations = $completedRecords->map(function ($req) {
            return $this->workingDayService->calculateWorkingDaysBetween(
                Carbon::parse($req->processing_started_at),
                Carbon::parse($req->ready_at)
            );
        });

        $avgProcessingDays = $durations->count() > 0 ? round($durations->avg(), 1) : 0.0;

        // On-Time Completion Rate
        $onTimeCount = $completedRecords->filter(function ($req) {
            $effectiveDate = $req->admin_claim_date ?? $req->predicted_claim_date ?? $req->appointment_date;
            if (!$effectiveDate) return true;
            return Carbon::parse($req->ready_at)->startOfDay()->lte(Carbon::parse($effectiveDate)->endOfDay());
        })->count();

        $onTimeRate = $completedCount > 0 ? round(($onTimeCount / $completedCount) * 100, 1) : 100.0;

        // Accuracy & MAE calculation
        $evaluableRecords = $completedRecords->filter(fn($r) => !empty($r->predicted_processing_days));
        $errors = [];
        foreach ($evaluableRecords as $req) {
            $actual = $this->workingDayService->calculateWorkingDaysBetween(
                Carbon::parse($req->processing_started_at),
                Carbon::parse($req->ready_at)
            );
            $errors[] = abs($actual - (float) $req->predicted_processing_days);
        }
        $mae = count($errors) > 0 ? round(array_sum($errors) / count($errors), 2) : 0.0;

        // Workload Capacity Index (only count active document types toward active registrar daily quota)
        $totalDailyCapacity = (int) $documentTypes->where('is_active', true)->sum('daily_capacity');
        $workloadIndex = $totalDailyCapacity > 0 ? round(($activeQueue / $totalDailyCapacity) * 100, 1) : 0.0;

        // ── 2. Performance by Document Type ───────────────────────────────
        $typeStats = $documentTypes->map(function (DocumentType $type) {
            $typeCompleted = DocumentRequest::query()
                ->where('document_type_id', $type->id)
                ->whereIn('status', ['ready', 'released'])
                ->whereNotNull('processing_started_at')
                ->whereNotNull('ready_at')
                ->get()
                ->filter(function ($r) {
                    return Carbon::parse($r->ready_at)->gte(Carbon::parse($r->processing_started_at));
                });

            $typeDurations = $typeCompleted->map(function ($r) {
                return $this->workingDayService->calculateWorkingDaysBetween(
                    Carbon::parse($r->processing_started_at),
                    Carbon::parse($r->ready_at)
                );
            });

            $avgActual = $typeDurations->count() > 0 ? round($typeDurations->avg(), 1) : null;
            $sampleCount = $typeCompleted->count();
            $activeRequests = DocumentRequest::where('document_type_id', $type->id)->whereIn('status', ['pending', 'processing'])->count();

            // Determine active model tier for this type
            if ($this->modelTrainer->isModelAvailable()) {
                $modelTier = 'Rubix ML Regressor';
                $tierBadge = 'rubix';
            } elseif ($sampleCount >= DocumentRequestPredictionService::HISTORICAL_THRESHOLD) {
                $modelTier = 'Historical Median';
                $tierBadge = 'historical';
            } elseif ($type->workload_adjustment_enabled && !empty($type->daily_capacity)) {
                $modelTier = 'Workload-Adjusted FIFO';
                $tierBadge = 'workload';
            } else {
                $modelTier = 'Rule-Based Baseline';
                $tierBadge = 'baseline';
            }

            return [
                'id' => $type->id,
                'name' => $type->is_active ? $type->name : ($type->name . ' (Archived)'),
                'is_active' => (bool) $type->is_active,
                'processing_days' => $type->processing_days,
                'daily_capacity' => $type->daily_capacity,
                'workload_adjustment_enabled' => $type->workload_adjustment_enabled,
                'sample_count' => $sampleCount,
                'avg_actual_days' => $avgActual,
                'model_tier' => $modelTier,
                'tier_badge' => $tierBadge,
                'active_requests' => $activeRequests,
            ];
        })->filter(function (array $stat) {
            return $stat['is_active'] || $stat['sample_count'] > 0 || $stat['active_requests'] > 0;
        })->values();

        // ── 3. Volume Trends (Past 30 Days) ───────────────────────────────
        $startDate = now()->subDays(29)->startOfDay();
        $endDate = now()->endOfDay();

        $dailyStats = [];
        for ($i = 0; $i < 30; $i++) {
            $date = $startDate->copy()->addDays($i)->format('Y-m-d');
            $dailyStats[$date] = [
                'date' => $date,
                'label' => Carbon::parse($date)->format('M d'),
                'submitted' => 0,
                'completed' => 0,
            ];
        }

        $submittedRows = DocumentRequest::query()
            ->selectRaw('DATE(created_at) as req_date, count(*) as cnt')
            ->where('created_at', '>=', $startDate)
            ->groupBy('req_date')
            ->pluck('cnt', 'req_date');

        $completedRows = DocumentRequest::query()
            ->selectRaw('DATE(ready_at) as ready_date, count(*) as cnt')
            ->whereNotNull('ready_at')
            ->where('ready_at', '>=', $startDate)
            ->groupBy('ready_date')
            ->pluck('cnt', 'ready_date');

        foreach ($submittedRows as $date => $cnt) {
            if (isset($dailyStats[$date])) {
                $dailyStats[$date]['submitted'] = (int) $cnt;
            }
        }
        foreach ($completedRows as $date => $cnt) {
            if (isset($dailyStats[$date])) {
                $dailyStats[$date]['completed'] = (int) $cnt;
            }
        }
        $trendLabels = array_column($dailyStats, 'label');
        $trendSubmitted = array_column($dailyStats, 'submitted');
        $trendCompleted = array_column($dailyStats, 'completed');

        // ── 4. Predictive Claiming Schedule (Next 14 Days) ────────────────
        $upcomingForecast = [];
        $forecastCursor = now()->startOfDay();
        for ($d = 0; $d < 14; $d++) {
            $fDate = $forecastCursor->copy()->addDays($d);
            $fDateStr = $fDate->format('Y-m-d');
            $isWorking = $this->workingDayService->isWorkingDay($fDate);

            // Active requests projected to be ready on this day
            $projectedCount = DocumentRequest::query()
                ->whereIn('status', ['pending', 'processing'])
                ->whereRaw('COALESCE(admin_claim_date, predicted_claim_date, appointment_date) = ?', [$fDateStr])
                ->count();

            $upcomingForecast[] = [
                'date' => $fDateStr,
                'label' => $fDate->format('D, M d'),
                'is_working' => $isWorking,
                'count' => $projectedCount,
            ];
        }

        // ── 5. Delay Analysis Breakdown ───────────────────────────────────
        $todayStr = now()->toDateString();
        $delayedRequestsList = DocumentRequest::with(['student', 'documentType'])
            ->where(function ($q) use ($todayStr) {
                $q->whereIn('status', ['pending', 'processing'])
                    ->whereRaw('COALESCE(admin_claim_date, predicted_claim_date, appointment_date) < ?', [$todayStr]);
            })
            ->orWhere(function ($q) {
                $q->whereIn('status', ['ready', 'released'])
                    ->whereNotNull('ready_at')
                    ->whereRaw('date(ready_at) > COALESCE(admin_claim_date, predicted_claim_date, appointment_date)');
            })
            ->latest('id')
            ->take(10)
            ->get();

        // ── 6. Rubix ML Model Metadata ────────────────────────────────────
        $mlMetadata = $this->modelTrainer->getMetadata();
        $isMlAvailable = $this->modelTrainer->isModelAvailable();
        $canTrainMl = $completedCount >= DocumentRequestModelTrainer::MIN_TRAINING_RECORDS;

        return view('admin.analytics.document-requests', compact(
            'totalRequests',
            'activeQueue',
            'completedCount',
            'avgProcessingDays',
            'onTimeRate',
            'mae',
            'workloadIndex',
            'typeStats',
            'trendLabels',
            'trendSubmitted',
            'trendCompleted',
            'upcomingForecast',
            'delayedRequestsList',
            'mlMetadata',
            'isMlAvailable',
            'canTrainMl'
        ));
    }

    /**
     * Trigger Rubix ML training from analytics console.
     */
    public function train()
    {
        try {
            $metadata = $this->modelTrainer->train();

            AuditLogger::log('RUBIX_ML_DOCUMENT_MODEL_TRAINED', "Rubix ML document prediction regressor trained via Analytics Console: version {$metadata['version']}, MAE: ±{$metadata['mae']} days.", $metadata);

            return redirect()->route('admin.analytics.document-requests')->with('success', "Rubix ML Regressor version {$metadata['version']} successfully trained! (Validation MAE: ±{$metadata['mae']} working days, Accuracy: {$metadata['accuracy_rate']}%).");
        } catch (\Throwable $e) {
            return redirect()->route('admin.analytics.document-requests')->with('error', "Could not train Rubix ML model: " . $e->getMessage());
        }
    }

    /**
     * Export document request analytics to CSV.
     */
    public function exportCsv(): StreamedResponse
    {
        $requests = DocumentRequest::with(['student', 'documentType', 'processedBy'])
            ->orderBy('id', 'desc')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="document_request_predictive_analytics_' . date('Ymd_His') . '.csv"',
        ];

        return response()->stream(function () use ($requests) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Tracking Number',
                'Student Name',
                'LRN',
                'Document Type',
                'Quantity',
                'Status',
                'Submitted Date',
                'Predicted Days',
                'Predicted Claim Date',
                'Prediction Method',
                'Admin Claim Date',
                'Processing Started At',
                'Ready At',
                'Actual Working Days',
                'Delay Status',
                'Override Reason',
                'Delay Reason',
            ]);

            foreach ($requests as $req) {
                $actualDays = ($req->processing_started_at && $req->ready_at)
                    ? $this->workingDayService->calculateWorkingDaysBetween(Carbon::parse($req->processing_started_at), Carbon::parse($req->ready_at))
                    : '';

                $studentName = $req->student ? "{$req->student->last_name}, {$req->student->first_name}" : 'N/A';
                $lrn = $req->student->student_number ?? 'N/A';
                $docName = $req->documentType->name ?? 'N/A';

                fputcsv($handle, [
                    $req->tracking_number,
                    $studentName,
                    $lrn,
                    $docName,
                    $req->quantity,
                    $req->status,
                    $req->created_at ? $req->created_at->format('Y-m-d H:i:s') : '',
                    $req->predicted_processing_days,
                    $req->predicted_claim_date ? $req->predicted_claim_date->format('Y-m-d') : '',
                    $req->prediction_method,
                    $req->admin_claim_date ? $req->admin_claim_date->format('Y-m-d') : '',
                    $req->processing_started_at ? $req->processing_started_at->format('Y-m-d H:i:s') : '',
                    $req->ready_at ? $req->ready_at->format('Y-m-d H:i:s') : '',
                    $actualDays,
                    $req->isDelayed() ? 'DELAYED' : 'ON-TIME',
                    $req->prediction_override_reason,
                    $req->delay_reason,
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}

