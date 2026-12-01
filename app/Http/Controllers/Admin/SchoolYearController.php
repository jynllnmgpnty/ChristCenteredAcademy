<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolYearController extends Controller
{
    public function index()
    {
        $schoolYears = SchoolYear::withCount('enrollments as students_count')->orderByDesc('start_date')->paginate(10);
        return view('admin.school_years.index', compact('schoolYears'));
    }

    /**
     * Designate an academic year as the active current operational year.
     */
    public function setActive(Request $request, SchoolYear $schoolYear)
    {
        if ($schoolYear->is_current) {
            return redirect()->route('admin.school-years.index')->with('info', "Academic Year {$schoolYear->name} is already designated as the current active year.");
        }

        if ($schoolYear->isPast()) {
            return redirect()->route('admin.school-years.index')->with('error', "Academic Year {$schoolYear->name} cannot be activated because it is past historical data (ended on " . ($schoolYear->end_date ? $schoolYear->end_date->format('F d, Y') : 'prior date') . "). You can search and display all of its SIS records directly without activating it.");
        }

        $outgoingCurrent = SchoolYear::where('is_current', true)->where('id', '!=', $schoolYear->id)->first();
        if ($outgoingCurrent) {
            $this->archiveOutgoingYearIfEligible($outgoingCurrent, $request->user()?->email);
            $outgoingCurrent->update(['is_current' => false]);
        }

        $schoolYear->update(['is_current' => true]);

        // The pointer is a cache of the active/latest enrollment. Rebuild it
        // for students enrolled in the newly activated year, and re-sync outgoing students
        if ($outgoingCurrent) {
            Student::syncPointersForSchoolYear($outgoingCurrent->id);
        }
        Student::syncPointersForSchoolYear($schoolYear->id);

        return redirect()->route('admin.school-years.index')->with('success', "Academic Year {$schoolYear->name} is now designated as the active current year. All admin modules and student directories are now displaying data for this academic year.");
    }

    public function create()
    {
        return view('admin.school_years.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:school_years,name',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_current' => 'boolean',
        ]);

        if (!empty($validated['is_current']) && !empty($validated['end_date']) && \Carbon\Carbon::parse($validated['end_date'])->isPast()) {
            return back()->withInput()->withErrors(['is_current' => 'A past academic year cannot be designated as the active current year.']);
        }

        if ($request->has('is_current') && $request->is_current) {
            $outgoingCurrent = SchoolYear::where('is_current', true)->first();
            if ($outgoingCurrent) {
                $this->archiveOutgoingYearIfEligible($outgoingCurrent, $request->user()?->email);
                $outgoingCurrent->update(['is_current' => false]);
            }
        }

        $schoolYear = SchoolYear::create($validated);

        if (!empty($validated['is_current'])) {
            if ($outgoingCurrent) {
                Student::syncPointersForSchoolYear($outgoingCurrent->id);
            }
            Student::syncPointersForSchoolYear($schoolYear->id);
        }

        return redirect()->route('admin.school-years.index')->with('success', 'School Year created successfully.');
    }

    public function edit(SchoolYear $schoolYear)
    {
        return view('admin.school_years.edit', compact('schoolYear'));
    }

    public function update(Request $request, SchoolYear $schoolYear)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:school_years,name,' . $schoolYear->id,
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_current' => 'boolean',
        ]);

        if (!empty($validated['is_current']) && !empty($validated['end_date']) && \Carbon\Carbon::parse($validated['end_date'])->isPast()) {
            return back()->withInput()->withErrors(['is_current' => 'A past academic year cannot be designated as the active current year.']);
        }

        if ($request->has('is_current') && $request->is_current) {
            $outgoingCurrent = SchoolYear::where('id', '!=', $schoolYear->id)->where('is_current', true)->first();
            if ($outgoingCurrent) {
                $this->archiveOutgoingYearIfEligible($outgoingCurrent, $request->user()?->email);
                $outgoingCurrent->update(['is_current' => false]);
            }
        }

        $schoolYear->update($validated);

        if ($schoolYear->is_current) {
            if (isset($outgoingCurrent) && $outgoingCurrent) {
                Student::syncPointersForSchoolYear($outgoingCurrent->id);
            }
            Student::syncPointersForSchoolYear($schoolYear->id);
        }

        return redirect()->route('admin.school-years.index')->with('success', 'School Year updated successfully.');
    }

    public function destroy(SchoolYear $schoolYear)
    {
        if ($schoolYear->is_current) {
            return redirect()->route('admin.school-years.index')->with('error', 'Cannot delete the active current School Year. Please designate another year as current first.');
        }

        if ($schoolYear->students()->exists()) {
            return redirect()->route('admin.school-years.index')->with('error', 'Cannot delete School Year because it has linked enrolled students.');
        }

        // Student rows are the permanent identity; enrollments are the
        // historical facts. Never cascade-delete that history by deleting a
        // year. The model also blocks this as a last line of defence.
        if ($schoolYear->enrollments()->exists()) {
            return redirect()->route('admin.school-years.index')->with('error', 'Cannot delete School Year because it has enrollment history. Archive or reassign those records first.');
        }

        $deleted = $schoolYear->delete();

        if (!$deleted) {
            return redirect()->route('admin.school-years.index')->with('error', 'School Year could not be deleted because it still has linked records.');
        }

        return redirect()->route('admin.school-years.index')->with('success', 'School Year deleted successfully.');
    }

    /**
     * Automatically archive the outgoing school year's live student census into historical records.
     */
    private function archiveOutgoingYearIfEligible(SchoolYear $outgoingSy, ?string $adminEmail = null): void
    {
        $targetYear = $outgoingSy->name;
        $alreadyArchived = \App\Models\EnrollmentHistory::where('school_year', $targetYear)
            ->where('source_type', \App\Models\EnrollmentHistory::SOURCE_SYSTEM_ARCHIVED)
            ->exists();

        if ($alreadyArchived) {
            return;
        }

        $liveEnrolled = $this->censusForYear($outgoingSy->id, 'enrolled');

        $totalLive = array_sum($liveEnrolled);
        if ($totalLive < 1) {
            return;
        }

        app(\App\Http\Controllers\Admin\EnrollmentHistoryController::class)->syncActiveSchoolYearHistory($targetYear, $adminEmail ?? 'System Rollover');

        try {
            $trainer = app(\App\Services\Analytics\ML\EnrollmentModelTrainer::class);
            $model = $trainer->train();
            $trainer->activate($model);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Auto-retrain during SY transition error: {$e->getMessage()}");
        }

        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log(
                'ENROLLMENT_AUTOSNAPSHOT_ON_SY_ROLLOVER',
                "Automatically archived outgoing S.Y. {$targetYear} census ({$totalLive} students) into historical repository during new academic term activation.",
                ['outgoing_school_year' => $targetYear, 'total_students' => $totalLive]
            );
        }
    }

    /**
     * Count the outgoing year's census, preferring enrollment facts and
     * falling back to the profile pointer for pre-backfill data.
     */
    private function censusForYear(int $schoolYearId, string $status): array
    {
        if (Enrollment::where('school_year_id', $schoolYearId)->exists()) {
            return Enrollment::where('school_year_id', $schoolYearId)
                ->where('enrollment_status', $status)
                ->select('grade_level', DB::raw('count(*) as count'))
                ->groupBy('grade_level')
                ->pluck('count', 'grade_level')
                ->toArray();
        }

        return Student::where('school_year_id', $schoolYearId)
            ->where('enrollment_status', $status)
            ->select('grade_level', DB::raw('count(*) as count'))
            ->groupBy('grade_level')
            ->pluck('count', 'grade_level')
            ->toArray();
    }
}
