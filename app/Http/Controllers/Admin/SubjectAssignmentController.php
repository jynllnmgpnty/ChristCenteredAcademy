<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubjectAssignment;
use App\Models\Subject;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Http\Request;

class SubjectAssignmentController extends Controller
{
    private const GRADE_LEVELS = [
        'Kindergarten', 'Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
    ];

    private const DISPLAY_GRADE_LEVELS = [
        'Kindergarten', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
    ];

    public function index(Request $request)
    {
        $query = SubjectAssignment::academicOnly()->with(['teacher', 'subject', 'schoolYear']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('teacher', fn($t) => $t->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('subject', fn($s) => $s->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('grade_level')) {
            $query->where('grade_level', $request->grade_level);
        }

        $assignments  = $query->latest()->paginate(15)->withQueryString();
        $gradeLevels  = self::DISPLAY_GRADE_LEVELS;

        return view('admin.assignments.index', compact('assignments', 'gradeLevels'));
    }

    public function create()
    {
        $teachers    = User::where('role', 'teacher')->orderBy('name')->get();
        $subjects    = Subject::academicSubjects()->orderBy('grade_level')->orderBy('name')->get();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        $gradeLevels = self::DISPLAY_GRADE_LEVELS;

        return view('admin.assignments.create', compact('teachers', 'subjects', 'schoolYears', 'gradeLevels'));
    }

    public function store(Request $request)
    {
        // Support single subject_id from legacy forms or multiple subject_ids
        if ($request->has('subject_id') && !$request->has('subject_ids')) {
            $request->merge(['subject_ids' => [$request->subject_id]]);
        }

        $validated = $request->validate([
            'teacher_id'     => 'nullable|exists:users,id',
            'subject_ids'    => 'required|array|min:1',
            'subject_ids.*'  => 'required|exists:subjects,id',
            'grade_level'    => 'required|string|in:' . implode(',', self::GRADE_LEVELS),
            'school_year_id' => 'required|exists:school_years,id',
        ], [
            'subject_ids.required' => 'Please select at least one subject for this teaching load.',
            'subject_ids.min'      => 'Please select at least one subject for this teaching load.',
            'subject_ids.*.exists' => 'One or more selected subjects do not exist.',
        ]);

        $createdCount = 0;
        $skippedSubjects = [];

        $nonAcademicSubjects = [];
        foreach ($validated['subject_ids'] as $subjectId) {
            $subj = Subject::find($subjectId);
            if ($subj && !$subj->isAcademicSubject()) {
                $nonAcademicSubjects[] = $subj->name;
            }
        }

        if (!empty($nonAcademicSubjects)) {
            return back()->withErrors([
                'subject_ids' => 'Non-academic periods (' . implode(', ', $nonAcademicSubjects) . ') cannot be assigned as teaching loads. Routines are managed directly in section schedules.',
            ])->withInput();
        }

        foreach ($validated['subject_ids'] as $subjectId) {
            $subject = Subject::find($subjectId);
            $exists = SubjectAssignment::where('subject_id', $subjectId)
                ->where('grade_level', $validated['grade_level'])
                ->where('school_year_id', $validated['school_year_id'])
                ->exists();

            if ($exists) {
                $skippedSubjects[] = $subject ? $subject->name : "Subject #{$subjectId}";
                continue;
            }

            SubjectAssignment::create([
                'teacher_id'     => !empty($validated['teacher_id']) ? $validated['teacher_id'] : null,
                'subject_id'     => $subjectId,
                'grade_level'    => $validated['grade_level'],
                'school_year_id' => $validated['school_year_id'],
            ]);
            $createdCount++;
        }

        if ($createdCount === 0) {
            return back()->withErrors([
                'subject_ids' => 'The selected subject(s) (' . implode(', ', $skippedSubjects) . ') are already assigned to ' . $validated['grade_level'] . ' for the selected school year.',
            ])->withInput();
        }

        $teacher = !empty($validated['teacher_id']) ? User::find($validated['teacher_id']) : null;
        $teacherName = $teacher ? $teacher->name : 'Unassigned Teacher';
        $msg = "{$createdCount} teaching load" . ($createdCount === 1 ? '' : 's') . " assigned to {$teacherName} successfully.";
        if (!empty($skippedSubjects)) {
            $msg .= " (Note: " . implode(', ', $skippedSubjects) . " skipped because already assigned).";
        }

        return redirect()->route('admin.assignments.index')->with('success', $msg);
    }

    public function edit(SubjectAssignment $assignment)
    {
        $teachers    = User::where('role', 'teacher')->orderBy('name')->get();
        $subjects    = Subject::academicSubjects()->orderBy('grade_level')->orderBy('name')->get();
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        $gradeLevels = self::DISPLAY_GRADE_LEVELS;

        return view('admin.assignments.edit', compact('assignment', 'teachers', 'subjects', 'schoolYears', 'gradeLevels'));
    }

    public function update(Request $request, SubjectAssignment $assignment)
    {
        $validated = $request->validate([
            'teacher_id'    => 'nullable|exists:users,id',
            'subject_id'    => 'required|exists:subjects,id',
            'grade_level'   => 'required|string|in:' . implode(',', self::GRADE_LEVELS),
            'school_year_id'=> 'required|exists:school_years,id',
        ]);

        $subj = Subject::find($validated['subject_id']);
        if ($subj && !$subj->isAcademicSubject()) {
            return back()->withErrors(['subject_id' => 'Non-academic periods cannot be assigned as teaching loads.'])->withInput();
        }

        $validated['teacher_id'] = !empty($validated['teacher_id']) ? $validated['teacher_id'] : null;

        $exists = SubjectAssignment::where('subject_id', $validated['subject_id'])
            ->where('grade_level', $validated['grade_level'])
            ->where('school_year_id', $validated['school_year_id'])
            ->where('id', '!=', $assignment->id)
            ->exists();

        if ($exists) {
            return back()->withErrors(['subject_id' => 'This subject is already assigned to this grade level for the selected school year.'])->withInput();
        }

        $assignment->update($validated);

        return redirect()->route('admin.assignments.index')->with('success', 'Assignment updated successfully.');
    }

    public function destroy(SubjectAssignment $assignment)
    {
        $assignment->delete();
        return redirect()->route('admin.assignments.index')->with('success', 'Assignment deleted successfully.');
    }
}
