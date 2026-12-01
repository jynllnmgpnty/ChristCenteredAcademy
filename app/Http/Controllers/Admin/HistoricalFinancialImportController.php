<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolYear;
use App\Services\Finance\HistoricalFinancialImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HistoricalFinancialImportController extends Controller
{
    public function __construct(
        protected HistoricalFinancialImportService $importService
    ) {}

    public function create()
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        $currentSchoolYear = SchoolYear::where('is_current', true)->first();

        return view('admin.billing.historical_import', compact('schoolYears', 'currentSchoolYear'));
    }

    public function process(Request $request)
    {
        $request->validate([
            'school_year_id' => 'required|exists:school_years,id',
            'file'           => 'required|file|max:10240',
            'action'         => 'required|in:preview,commit',
        ]);

        $schoolYearId = (int) $request->input('school_year_id');
        $isCommit = $request->input('action') === 'commit';
        $dryRun = !$isCommit;

        $file = $request->file('file');
        $content = file_get_contents($file->getRealPath());

        $records = json_decode($content, true);

        if (!is_array($records)) {
            // Attempt simple CSV parse if JSON failed
            $records = $this->parseCsv($content);
        }

        if (empty($records)) {
            return back()->withErrors(['file' => 'The uploaded file could not be parsed into valid student accounting records. Please upload valid JSON or CSV.']);
        }

        $report = $this->importService->processBatch(
            $records,
            $schoolYearId,
            Auth::user(),
            $dryRun
        );

        return view('admin.billing.historical_import_report', compact('report', 'schoolYearId', 'dryRun'));
    }

    protected function parseCsv(string $content): array
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $content));
        if (count($lines) < 2) {
            return [];
        }

        $header = str_getcsv(array_shift($lines));
        $records = [];

        foreach ($lines as $line) {
            if (empty(trim($line))) continue;
            $row = str_getcsv($line);
            if (count($row) !== count($header)) continue;
            $records[] = array_combine($header, $row);
        }

        return $records;
    }
}

