<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsModel;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\EnrollmentHistory;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\Analytics\ML\EnrollmentModelTrainer;
use App\Services\Analytics\RoomExpansionService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EnrollmentHistoryController extends Controller
{
    public function index(Request $request)
    {
        $currentSchoolYear = SchoolYear::where('is_current', true)->first();
        $currentSyName = $currentSchoolYear?->name ?: '2026-2027';

        // Auto-synchronize the active operational academic year census from real-time student registrations
        // calibrated against the previous school year's feeder cohort progression data
        if (!$request->filled('school_year') || $request->string('school_year') == $currentSyName) {
            $this->syncActiveSchoolYearHistory($currentSyName);
        }

        $query = EnrollmentHistory::query();
        if ($request->filled('school_year')) {
            $query->where('school_year', $request->string('school_year'));
        }
        if ($request->filled('grade_level')) {
            $query->where('grade_level', $request->string('grade_level'));
        }
        if ($request->filled('source_type')) {
            $query->where('source_type', $request->string('source_type'));
        }

        $history = $query->orderByDesc('school_year')->orderBy('grade_level')->paginate(20)->withQueryString();
        $schoolYears = EnrollmentHistory::query()->select('school_year')->distinct()->orderByDesc('school_year')->pluck('school_year');
        $models = AnalyticsModel::where('model_type', EnrollmentModelTrainer::MODEL_TYPE)->latest('trained_at')->get();
        $activeModel = $models->firstWhere('status', 'active');

        // Current Active School Year Live Metrics (counts all registered active enrollees for active year)
        $currentSyId = $currentSchoolYear?->id;
        if ($currentSyId && Enrollment::where('school_year_id', $currentSyId)->exists()) {
            $liveEnrolledByGrade = Enrollment::where('school_year_id', $currentSyId)
                ->whereIn('enrollment_status', ['enrolled', 'pending'])
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();
        } elseif ($currentSyId) {
            $liveEnrolledByGrade = Student::where('school_year_id', $currentSyId)
                ->whereIn('enrollment_status', ['enrolled', 'pending'])
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();
        } else {
            $liveEnrolledByGrade = Student::whereIn('enrollment_status', ['enrolled', 'pending'])
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();
        }

        $liveTotalEnrolled = array_sum($liveEnrolledByGrade);

        $isCurrentYearArchived = EnrollmentHistory::where('school_year', $currentSyName)
            ->where('source_type', EnrollmentHistory::SOURCE_SYSTEM_ARCHIVED)
            ->exists();

        // Baseline comparison from most recent historical census (excluding active live year)
        $latestHistoricalYear = EnrollmentHistory::where('school_year', '!=', $currentSyName)
            ->orderByDesc('school_year')
            ->value('school_year');

        $latestHistoricalTotal = 0;
        if ($latestHistoricalYear) {
            $latestHistoricalTotal = (int) EnrollmentHistory::where('school_year', $latestHistoricalYear)->sum('enrolled_count');
        }

        $liveGrowthVsHistorical = null;
        if ($latestHistoricalTotal > 0 && $liveTotalEnrolled > 0) {
            $liveGrowthVsHistorical = round((($liveTotalEnrolled - $latestHistoricalTotal) / $latestHistoricalTotal) * 100, 1);
        }

        return view('admin.analytics.enrollment-history', [
            'history' => $history,
            'schoolYears' => $schoolYears,
            'grades' => RoomExpansionService::GRADES,
            'models' => $models,
            'activeModel' => $activeModel,
            'currentSchoolYear' => $currentSchoolYear,
            'currentSyName' => $currentSyName,
            'liveEnrolledByGrade' => $liveEnrolledByGrade,
            'liveTotalEnrolled' => $liveTotalEnrolled,
            'isCurrentYearArchived' => $isCurrentYearArchived,
            'latestHistoricalYear' => $latestHistoricalYear,
            'latestHistoricalTotal' => $latestHistoricalTotal,
            'liveGrowthVsHistorical' => $liveGrowthVsHistorical,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        $currentSy = SchoolYear::where('is_current', true)->first();

        // Enforce: Active current school year cannot be manually entered as legacy census
        if ($currentSy && $validated['school_year'] === $currentSy->name && !$request->boolean('force_legacy')) {
            return back()->withErrors([
                'school_year' => "S.Y. {$validated['school_year']} is currently the active operational academic year. Its ground truth is generated live from student enrollment. Use the 'Snapshot Current S.Y.' action to archive it at the end of the term.",
            ])->withInput();
        }

        $validated['source_type'] = EnrollmentHistory::SOURCE_MANUAL_LEGACY;
        $validated['archived_at'] = now();
        $validated['archived_by'] = $request->user()?->email ?? 'Admin';

        $row = EnrollmentHistory::updateOrCreate(
            ['school_year' => $validated['school_year'], 'grade_level' => $validated['grade_level']],
            $validated
        );

        AuditLogger::log('ENROLLMENT_HISTORY_UPSERT', "Recorded legacy enrollment history for {$row->school_year} / {$row->grade_level} (Source: {$row->source_type}).", ['history_id' => $row->id]);
        return back()->with('success', "Legacy enrollment history saved for {$row->school_year} ({$row->grade_level}). Retrain the Rubix ML model to incorporate it.");
    }

    public function destroy(EnrollmentHistory $enrollmentHistory)
    {
        AuditLogger::log('ENROLLMENT_HISTORY_DELETE', "Deleted enrollment history for {$enrollmentHistory->school_year} / {$enrollmentHistory->grade_level}.", ['history_id' => $enrollmentHistory->id]);
        $enrollmentHistory->delete();
        return back()->with('success', 'Enrollment history row deleted. Retrain the model before using new forecasts.');
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'exists:enrollment_histories,id'],
            'delete_all_matching' => ['nullable', 'boolean'],
            'filter_school_year' => ['nullable', 'string'],
            'filter_grade_level' => ['nullable', 'string'],
            'filter_source_type' => ['nullable', 'string'],
        ]);

        if (!empty($validated['delete_all_matching'])) {
            $query = EnrollmentHistory::query();
            if (!empty($validated['filter_school_year'])) {
                $query->where('school_year', $validated['filter_school_year']);
            }
            if (!empty($validated['filter_grade_level'])) {
                $query->where('grade_level', $validated['filter_grade_level']);
            }
            if (!empty($validated['filter_source_type'])) {
                $query->where('source_type', $validated['filter_source_type']);
            }
            $count = $query->delete();
            AuditLogger::log(
                'ENROLLMENT_HISTORY_BULK_DELETE',
                "Deleted all {$count} matching enrollment history records.",
                [
                    'filter_year' => $validated['filter_school_year'] ?? null,
                    'filter_grade' => $validated['filter_grade_level'] ?? null,
                    'filter_source' => $validated['filter_source_type'] ?? null,
                    'count' => $count,
                ]
            );

            return back()->with('success', "Successfully deleted all {$count} matching enrollment history records. Retrain the model before using new forecasts.");
        }

        if (empty($validated['ids'])) {
            return back()->withErrors(['bulk' => 'No enrollment history records were selected for deletion.']);
        }

        $count = EnrollmentHistory::whereIn('id', $validated['ids'])->delete();
        AuditLogger::log(
            'ENROLLMENT_HISTORY_BULK_DELETE',
            "Deleted {$count} historical enrollment records.",
            ['ids' => $validated['ids'], 'count' => $count]
        );

        return back()->with('success', "Successfully deleted {$count} historical enrollment record(s). Retrain the model before using new forecasts.");
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $handle = fopen($request->file('file')->getRealPath(), 'rb');
        $headers = $handle ? fgetcsv($handle) : false;
        if (!$handle || !$headers) {
            return back()->withErrors(['file' => 'The CSV file is empty or unreadable.']);
        }

        $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);
        $required = ['school_year', 'grade_level', 'enrolled_count'];
        if ($missing = array_diff($required, $headers)) {
            fclose($handle);
            return back()->withErrors(['file' => 'Missing required columns: ' . implode(', ', $missing)]);
        }

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle)) !== false) {
            $line++;
            if (!array_filter($values, fn ($value) => trim((string) $value) !== '')) {
                continue;
            }
            $row = array_combine($headers, array_pad($values, count($headers), null));
            $validator = Validator::make($row, $this->rules());
            if ($validator->fails()) {
                fclose($handle);
                return back()->withErrors(['file' => "Invalid row {$line}: " . $validator->errors()->first()]);
            }
            $cleanRow = $validator->validated();
            foreach ([
                'new_enrollees',
                'retained_count',
                'transfer_in_count',
                'transfer_out_count',
                'dropped_count',
                'graduated_count',
                'section_count',
                'room_count',
            ] as $field) {
                $cleanRow[$field] = isset($cleanRow[$field]) && $cleanRow[$field] !== '' && $cleanRow[$field] !== null
                    ? (int) $cleanRow[$field]
                    : 0;
            }
            $rows[] = $cleanRow;
        }
        fclose($handle);

        $currentSy = SchoolYear::where('is_current', true)->first();
        $currentSyName = $currentSy?->name;
        $skippedCurrentCount = 0;
        $importedCount = 0;

        foreach ($rows as $row) {
            // Guard active live school year from being overwritten by legacy CSV import unless explicit override
            if ($currentSyName && $row['school_year'] === $currentSyName && !$request->boolean('allow_current_sy')) {
                $skippedCurrentCount++;
                continue;
            }

            $row['source_type'] = EnrollmentHistory::SOURCE_LEGACY_IMPORT;
            $row['archived_at'] = now();
            $row['archived_by'] = $request->user()?->email ?? 'Admin';

            EnrollmentHistory::updateOrCreate(
                ['school_year' => $row['school_year'], 'grade_level' => $row['grade_level']],
                $row
            );
            $importedCount++;
        }

        AuditLogger::log('ENROLLMENT_HISTORY_IMPORT', "Imported {$importedCount} legacy census rows (Skipped active S.Y.: {$skippedCurrentCount}).", ['rows' => $importedCount]);

        $msg = "Successfully imported {$importedCount} legacy census rows.";
        if ($skippedCurrentCount > 0) {
            $msg .= " Note: {$skippedCurrentCount} row(s) for active S.Y. {$currentSyName} were protected and skipped (live roster is authoritative).";
        }
        $msg .= " Retrain the Rubix ML model to apply these historical cohorts.";

        return back()->with('success', $msg);
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, array_keys($this->exportRow(new EnrollmentHistory())));
            EnrollmentHistory::orderBy('school_year')->orderBy('grade_level')->each(fn ($row) => fputcsv($file, $this->exportRow($row)));
            fclose($file);
        }, 'cca-enrollment-history.csv', ['Content-Type' => 'text/csv']);
    }

    public function train(EnrollmentModelTrainer $trainer)
    {
        try {
            $model = $trainer->train();
            return back()->with('success', "Model {$model->model_version} trained and validated. Review the metrics, then activate it.");
        } catch (Throwable $exception) {
            return back()->withErrors(['model' => $exception->getMessage()]);
        }
    }

    public function activate(AnalyticsModel $analyticsModel, EnrollmentModelTrainer $trainer)
    {
        try {
            $trainer->activate($analyticsModel);
            AuditLogger::log('ANALYTICS_MODEL_ACTIVATE', "Activated enrollment model {$analyticsModel->model_version}.", ['model_id' => $analyticsModel->id]);
            return back()->with('success', "Model {$analyticsModel->model_version} is now active.");
        } catch (Throwable $exception) {
            return back()->withErrors(['model' => $exception->getMessage()]);
        }
    }

    public function destroyModel(Request $request, AnalyticsModel $analyticsModel)
    {
        $user = $request->user();
        if (!$user || !$user->isAdmin() || (!$user->isSuperAdmin() && !$user->hasAdminPermission('analytics'))) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Unauthorized. Only administrators with analytics permissions can delete ML model artifacts.',
                ], 403);
            }
            abort(403, 'Unauthorized. Only administrators with analytics permissions can delete ML model artifacts.');
        }

        $version = $analyticsModel->model_version;
        $id = $analyticsModel->id;
        $isActive = $analyticsModel->status === 'active';
        $filePath = !empty($analyticsModel->file_path) ? storage_path('app/' . $analyticsModel->file_path) : null;

        try {
            DB::transaction(function () use ($analyticsModel, $filePath) {
                if ($filePath && File::exists($filePath)) {
                    File::delete($filePath);
                }

                $analyticsModel->delete();
            });

            AuditLogger::log(
                'ANALYTICS_MODEL_DELETE',
                "Admin {$user->name} ({$user->email}) deleted Rubix ML model artifact version {$version} (ID: {$id})." . ($isActive ? ' (Model was ACTIVE)' : ''),
                [
                    'model_id'      => $id,
                    'model_version' => $version,
                    'was_active'    => $isActive,
                    'deleted_by'    => $user->email,
                    'deleted_at'    => now()->toDateTimeString(),
                ]
            );

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Rubix ML model version {$version} was deleted successfully from the registry.",
                    'model_id' => $id,
                ]);
            }

            $message = "Rubix ML model version {$version} was deleted successfully from the registry.";
            if ($isActive) {
                $message .= " Note: The deleted model was active in production. Please retrain or activate another version to maintain live ML predictions.";
            }

            return back()->with('success', $message);
        } catch (Throwable $exception) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Failed to delete model: ' . $exception->getMessage(),
                ], 500);
            }
            return back()->withErrors(['model' => 'Failed to delete model: ' . $exception->getMessage()]);
        }
    }

    public function snapshot(Request $request, EnrollmentModelTrainer $trainer)
    {
        $currentSy = SchoolYear::where('is_current', true)->first();
        $targetSchoolYear = $request->input('school_year') ?: ($currentSy?->name ?: '2026-2027');

        $totalLive = Student::whereIn('enrollment_status', ['enrolled', 'pending'])->count();
        if ($totalLive < 1 && !$request->boolean('force')) {
            return back()->withErrors([
                'snapshot' => "No currently enrolled students found in the portal for S.Y. {$targetSchoolYear}. Ensure student enrollment statuses are active before archiving."
            ]);
        }

        $recordsSaved = $this->syncActiveSchoolYearHistory($targetSchoolYear, $request->user()?->email ?? 'Admin');

        $modelMsg = '';
        try {
            $model = $trainer->train();
            $trainer->activate($model);
            $modelMsg = " Retrained and activated Rubix ML model version {$model->model_version} (MAPE {$model->validation_mape}%).";
        } catch (Throwable $e) {
            $modelMsg = " (Note on retraining: " . $e->getMessage() . ")";
        }

        AuditLogger::log('ENROLLMENT_SNAPSHOT', "Snapshotted S.Y. {$targetSchoolYear} from portal ({$totalLive} students across {$recordsSaved} grades).", [
            'school_year' => $targetSchoolYear,
            'total_students' => $totalLive,
            'records_saved' => $recordsSaved,
        ]);

        return back()->with('success', "Successfully snapshotted S.Y. {$targetSchoolYear} ({$totalLive} students across {$recordsSaved} grade levels) into historical records.{$modelMsg}");
    }

    /**
     * Synchronize and calibrate the active school year census in EnrollmentHistory
     * using live student registrations and demographic cohort feeder benchmarks from previous school year.
     */
    public function syncActiveSchoolYearHistory(?string $targetSchoolYear = null, ?string $archivedBy = null): int
    {
        $currentSy = SchoolYear::where('is_current', true)->first();
        $targetSchoolYear = $targetSchoolYear ?: ($currentSy?->name ?: '2026-2027');
        $targetSyModel = SchoolYear::where('name', $targetSchoolYear)->first() ?: $currentSy;
        $targetSyId = $targetSyModel?->id;

        // Live registered & active students grouped by grade level scoped to target school year
        if ($targetSyId && Enrollment::where('school_year_id', $targetSyId)->exists()) {
            $liveEnrolled = Enrollment::where('school_year_id', $targetSyId)
                ->whereIn('enrollment_status', ['enrolled', 'pending'])
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();

            $liveDropped = Enrollment::where('school_year_id', $targetSyId)
                ->where('enrollment_status', 'dropped')
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();

            $liveTransfers = Enrollment::where('school_year_id', $targetSyId)
                ->whereIn('enrollment_status', ['enrolled', 'pending'])
                ->whereHas('student', function ($sq) {
                    $sq->whereNotNull('previous_school')->where('previous_school', '!=', '');
                })
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();
        } elseif ($targetSyId) {
            $liveEnrolled = Student::where('school_year_id', $targetSyId)
                ->whereIn('enrollment_status', ['enrolled', 'pending'])
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();

            $liveDropped = Student::where('school_year_id', $targetSyId)
                ->where('enrollment_status', 'dropped')
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();

            $liveTransfers = Student::where('school_year_id', $targetSyId)
                ->whereIn('enrollment_status', ['enrolled', 'pending'])
                ->whereNotNull('previous_school')
                ->where('previous_school', '!=', '')
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();
        } else {
            $liveEnrolled = Student::whereIn('enrollment_status', ['enrolled', 'pending'])
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();

            $liveDropped = Student::where('enrollment_status', 'dropped')
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();

            $liveTransfers = Student::whereIn('enrollment_status', ['enrolled', 'pending'])
                ->whereNotNull('previous_school')
                ->where('previous_school', '!=', '')
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();
        }

        // Baseline comparison from previous historical school year
        $previousYear = EnrollmentHistory::where('school_year', '!=', $targetSchoolYear)
            ->orderByDesc('school_year')
            ->value('school_year');

        $prevRows = $previousYear
            ? EnrollmentHistory::where('school_year', $previousYear)->get()->keyBy('grade_level')
            : collect();

        $grades = RoomExpansionService::GRADES;
        $activeClassrooms = Classroom::where('status', 'active')->get();
        $recordsSaved = 0;

        foreach ($grades as $idx => $grade) {
            $liveCount = (int) ($liveEnrolled[$grade] ?? 0);
            if ($grade === 'Kinder') {
                $liveCount += (int) ($liveEnrolled['Kindergarten'] ?? 0);
            }
            $droppedCount = (int) ($liveDropped[$grade] ?? 0);
            $transferCount = (int) ($liveTransfers[$grade] ?? 0);

            $prevTarget = $prevRows->get($grade);

            if ($idx === 0) {
                // Kindergarten: Live enrollees strictly represent the current real-time census
                $enrolled = $liveCount;
                $retained = 0; // Kindergarten pupils do not repeat
                $transferIn = min($enrolled, $transferCount);
                $newEnrollees = max(0, $enrolled - $retained - $transferIn);
                $dropped = $droppedCount;
                $transferOut = 0;
                $graduated = 0;
            } else {
                // Grades 1-6: Live enrollees strictly represent the current real-time census
                $enrolled = $liveCount;

                $prevGrade = $grades[$idx - 1];
                $prevFeeder = $prevRows->get($prevGrade);
                $feederCount = $prevFeeder?->enrolled_count ?? 0;

                // Progression / retention rate from feeder cohort
                $retRate = $prevFeeder && $prevFeeder->enrolled_count > 0
                    ? max(0.80, min(1.0, 1 - ($prevFeeder->dropped_count / $prevFeeder->enrolled_count)))
                    : 0.94;

                $expectedRetained = (int) round($feederCount * $retRate);
                $retained = min($enrolled, $expectedRetained);

                $transferIn = min(max(0, $enrolled - $retained), $transferCount);
                $newEnrollees = max(0, $enrolled - $retained - $transferIn);
                $dropped = $droppedCount;
                $transferOut = 0;
                $graduated = ($grade === 'Grade 6' && $enrolled > 0) ? max(0, $enrolled - $dropped) : 0;
            }

            // Standards: Kinder cap = 25 (DepEd Order 47); Grades 1-6 cap = 30
            $sectionCap = $grade === 'Kinder' ? 25 : 30;
            $sections = max(1, (int) ceil($enrolled / $sectionCap));

            $activeRooms = $activeClassrooms->where('grade_level', $grade)->count();
            $rooms = max(1, $activeRooms ?: $sections);

            EnrollmentHistory::updateOrCreate(
                [
                    'school_year' => $targetSchoolYear,
                    'grade_level' => $grade,
                ],
                [
                    'enrolled_count'     => $enrolled,
                    'new_enrollees'      => $newEnrollees,
                    'retained_count'     => $retained,
                    'transfer_in_count'  => $transferIn,
                    'transfer_out_count' => $transferOut,
                    'dropped_count'      => $dropped,
                    'graduated_count'    => $graduated,
                    'section_count'      => $sections,
                    'room_count'         => $rooms,
                    'source_type'        => EnrollmentHistory::SOURCE_SYSTEM_ARCHIVED,
                    'archived_at'        => now(),
                    'archived_by'        => $archivedBy ?: 'System Active Sync',
                ]
            );

            $recordsSaved++;
        }

        return $recordsSaved;
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate($this->rules());
        $countFields = [
            'new_enrollees',
            'retained_count',
            'transfer_in_count',
            'transfer_out_count',
            'dropped_count',
            'graduated_count',
            'section_count',
            'room_count',
        ];

        foreach ($countFields as $field) {
            $validated[$field] = isset($validated[$field]) && $validated[$field] !== '' && $validated[$field] !== null
                ? (int) $validated[$field]
                : 0;
        }

        return $validated;
    }

    private function rules(): array
    {
        return [
            'school_year' => ['required', 'string', 'max:20'],
            'grade_level' => ['required', 'in:' . implode(',', RoomExpansionService::GRADES)],
            'enrolled_count' => ['required', 'integer', 'min:0'],
            'new_enrollees' => ['nullable', 'integer', 'min:0'],
            'retained_count' => ['nullable', 'integer', 'min:0'],
            'transfer_in_count' => ['nullable', 'integer', 'min:0'],
            'transfer_out_count' => ['nullable', 'integer', 'min:0'],
            'dropped_count' => ['nullable', 'integer', 'min:0'],
            'graduated_count' => ['nullable', 'integer', 'min:0'],
            'section_count' => ['nullable', 'integer', 'min:0'],
            'room_count' => ['nullable', 'integer', 'min:0'],
        ];
    }

    private function exportRow(EnrollmentHistory $row): array
    {
        return [
            'school_year' => $row->school_year,
            'grade_level' => $row->grade_level,
            'enrolled_count' => $row->enrolled_count,
            'new_enrollees' => $row->new_enrollees,
            'retained_count' => $row->retained_count,
            'transfer_in_count' => $row->transfer_in_count,
            'transfer_out_count' => $row->transfer_out_count,
            'dropped_count' => $row->dropped_count,
            'graduated_count' => $row->graduated_count,
            'section_count' => $row->section_count,
            'room_count' => $row->room_count,
            'source_type' => $row->source_type ?? 'legacy_import',
            'archived_at' => $row->archived_at?->toDateTimeString(),
        ];
    }
}
