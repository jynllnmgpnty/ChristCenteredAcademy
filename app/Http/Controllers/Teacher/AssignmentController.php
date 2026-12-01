<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\SubjectAssignment;
use App\Models\Student;
use App\Models\User;
use App\Notifications\NewAssignmentPush;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    /**
     * Color theme palettes for Google Classroom styled banners.
     */
    protected array $bannerGradients = [
        'linear-gradient(135deg, #07095a 0%, #1e3a8a 50%, #3b82f6 100%)', // CCA Navy
        'linear-gradient(135deg, #065f46 0%, #059669 50%, #10b981 100%)', // Emerald Green
        'linear-gradient(135deg, #831843 0%, #be185d 50%, #f43f5e 100%)', // Rose / Berry
        'linear-gradient(135deg, #78350f 0%, #b45309 50%, #d97706 100%)', // Warm Amber
        'linear-gradient(135deg, #4c1d95 0%, #6d28d9 50%, #8b5cf6 100%)', // Purple Violet
        'linear-gradient(135deg, #0f172a 0%, #334155 50%, #64748b 100%)', // Dark Slate
    ];

    public function index(Request $request)
    {
        $teacherId = Auth::id();
        $allClassLoads = SubjectAssignment::with(['subject', 'schoolYear'])
            ->academicOnly()
            ->where('teacher_id', $teacherId)
            ->orderBy('grade_level')
            ->get()
            ->unique(function ($load) {
                return ($load->subject_id ?? 0) . '-' . ($load->grade_level ?? '') . '-' . ($load->school_year_id ?? 0);
            })
            ->values();

        $gradeOrder = [
            'Nursery', 'Pre-Kinder', 'Kinder', 'Kindergarten',
            'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
            'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12',
        ];

        $assignedGrades = $allClassLoads->pluck('grade_level')
            ->filter()
            ->unique()
            ->sortBy(function ($grade) use ($gradeOrder) {
                $pos = array_search($grade, $gradeOrder, true);
                return $pos !== false ? $pos : 999;
            })
            ->values();

        // Attach statistics & banner styling to each class load
        foreach ($allClassLoads as $idx => $load) {
            $load->enrolled_students_count = Student::where('grade_level', $load->grade_level)
                ->where('enrollment_status', 'enrolled')
                ->count();

            $load->assignments_count = Assignment::where('subject_assignment_id', $load->id)->count();
            $load->banner_gradient = $this->bannerGradients[$idx % count($this->bannerGradients)];
        }

        $selectedGrade = $request->query('grade_level');
        if ($selectedGrade && !$assignedGrades->contains($selectedGrade)) {
            $selectedGrade = null;
        }

        // Scope available subjects to the selected grade (if any) or all assigned loads
        $loadsForSubjectList = $selectedGrade
            ? $allClassLoads->where('grade_level', $selectedGrade)
            : $allClassLoads;

        $assignedSubjects = $loadsForSubjectList
            ->map(fn($load) => optional($load->subject)->name)
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $selectedSubject = $request->query('subject');
        if ($selectedSubject && !$assignedSubjects->contains($selectedSubject)) {
            $selectedSubject = null;
        }

        $classLoads = $allClassLoads
            ->when($selectedGrade, fn($c) => $c->where('grade_level', $selectedGrade))
            ->when($selectedSubject, fn($c) => $c->filter(fn($load) => optional($load->subject)->name === $selectedSubject))
            ->values();

        $selectedClassId = $request->query('class_id');
        $selectedClass = null;
        $assignments = collect();
        $students = collect();
        $selectedQuarter = (int)$request->query('quarter', 1);
        if ($selectedQuarter < 1 || $selectedQuarter > 3) {
            $selectedQuarter = 1;
        }

        $activeTab = $request->query('tab', 'classwork'); // 'classwork' or 'people'
        $typeFilter = $request->query('type', 'all');

        if ($selectedClassId) {
            $selectedClass = $allClassLoads->first(fn($load) => $load->id == $selectedClassId);
            if ($selectedClass) {
                // Fetch assignments for this class load
                $assignmentsQuery = Assignment::where('subject_assignment_id', $selectedClass->id)
                    ->with(['submissions.student.user']);

                if ($selectedQuarter > 0 && !$request->has('all_quarters')) {
                    $assignmentsQuery->where('quarter', $selectedQuarter);
                }

                if ($typeFilter && $typeFilter !== 'all') {
                    $assignmentsQuery->where('type', $typeFilter);
                }

                $assignments = $assignmentsQuery->latest()->get();

                // Fetch enrolled students for this class load (People tab)
                $students = Student::with('user')
                    ->where('grade_level', $selectedClass->grade_level)
                    ->where('enrollment_status', 'enrolled')
                    ->orderBy('last_name')
                    ->orderBy('first_name')
                    ->get();

                // Calculate submission metrics per assignment
                $totalEnrolled = $students->count();
                foreach ($assignments as $assignment) {
                    $submissions = $assignment->submissions;
                    $done = $submissions->whereIn('status', ['done', 'graded'])->count();
                    $markedMissing = $submissions->where('status', 'missing')->count();

                    // If past due date, unsubmitted enrolled students are also effectively missing
                    $submittedStudentIds = $submissions->pluck('student_id')->toArray();
                    $unsubmittedCount = max(0, $totalEnrolled - count($submittedStudentIds));
                    $autoMissing = $assignment->isPastDue() ? $unsubmittedCount : 0;

                    $assignment->stats = [
                        'total_students' => $totalEnrolled,
                        'done' => $done,
                        'missing' => $markedMissing + $autoMissing,
                        'assigned' => max(0, $totalEnrolled - ($done + $markedMissing + $autoMissing)),
                    ];
                }
            }
        }

        return view('teacher.assignments.index', compact(
            'classLoads',
            'assignedGrades',
            'selectedGrade',
            'assignedSubjects',
            'selectedSubject',
            'selectedClass',
            'selectedQuarter',
            'assignments',
            'students',
            'activeTab',
            'typeFilter'
        ));
    }

    public function create(Request $request)
    {
        $teacherId = Auth::id();
        $classLoads = SubjectAssignment::with(['subject'])
            ->academicOnly()
            ->where('teacher_id', $teacherId)
            ->orderBy('grade_level')
            ->get()
            ->unique(function ($load) {
                return ($load->subject_id ?? 0) . '-' . ($load->grade_level ?? '') . '-' . ($load->school_year_id ?? 0);
            })
            ->values();

        if ($classLoads->isEmpty()) {
            return redirect()->route('teacher.dashboard')->with('error', 'You must have an assigned academic class load to create assignments.');
        }

        $preselectedClassId = $request->query('class_id');
        $preselectedType = $request->query('type', 'assignment');

        return view('teacher.assignments.create', compact('classLoads', 'preselectedClassId', 'preselectedType'));
    }

    public function store(Request $request)
    {
        $teacherId = Auth::id();
        $validated = $request->validate([
            'subject_assignment_id' => 'required|exists:subject_assignments,id',
            'quarter' => 'required|integer|min:1|max:3',
            'type' => 'required|in:assignment,activity,announcement',
            'topic' => 'nullable|string|max:255',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'instructions' => 'nullable|string',
            'due_date' => 'required|date',
            'max_points' => 'nullable|integer|min:1',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,zip|max:10240', // 10MB
        ]);

        $classLoad = SubjectAssignment::where('id', $validated['subject_assignment_id'])
            ->where('teacher_id', $teacherId)
            ->firstOrFail();

        if (!$classLoad->isAcademic()) {
            return back()->withInput()->with('error', 'Cannot post classwork for routine or break periods (Recess, Lunch, Break).');
        }

        $maxPoints = $validated['max_points'] ?? 100;
        $assignmentData = [
            'subject_assignment_id' => $classLoad->id,
            'quarter' => $validated['quarter'],
            'type' => $validated['type'],
            'topic' => $validated['topic'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? $validated['instructions'] ?? null,
            'instructions' => $validated['instructions'] ?? $validated['description'] ?? null,
            'due_date' => $validated['due_date'],
            'points' => $maxPoints,
            'max_points' => $maxPoints,
            'created_by' => $teacherId,
        ];

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $originalName = $file->getClientOriginalName();
            $path = $file->store('assignments/attachments', 'public');
            $assignmentData['attachment_file'] = $path;
            $assignmentData['attachment_name'] = $originalName;
        }

        $assignment = Assignment::create($assignmentData);

        \App\Services\AuditLogger::log(
            'CREATE_CLASSWORK',
            Auth::user()->name . ' posted ' . $assignment->type_label . ' "' . $assignment->title . '" for ' . $classLoad->grade_level . ' ' . $classLoad->subject->name . '.',
            [
                'assignment_id' => $assignment->id,
                'type' => $assignment->type,
                'title' => $assignment->title,
                'grade_level' => $classLoad->grade_level,
                'subject' => $classLoad->subject->name,
            ]
        );

        // Notify enrolled students and their linked parents about the new class task/assignment
        $students = Student::with(['user', 'parents.user'])
            ->where('grade_level', $classLoad->grade_level)
            ->where('school_year_id', $classLoad->school_year_id)
            ->where('enrollment_status', 'enrolled')
            ->get();

        $subjectName = optional($classLoad->subject)->name ?: 'Classwork';
        $dueStr = $assignment->due_date ? date('M d, Y', strtotime($assignment->due_date)) : 'Soon';
        $teacherName = Auth::user()->name ?: 'Faculty Teacher';
        $typeLabel = $assignment->type_label ?? 'Assignment';

        foreach ($students as $stu) {
            // 1. Notify Student User Account (In-App Bell & PWA Web Push)
            if ($stu->user) {
                NotificationService::send(
                    $stu->user,
                    "New {$typeLabel}: {$assignment->title}",
                    "{$subjectName}: A new {$typeLabel} has been assigned. Due on {$dueStr}.",
                    category: 'academic',
                    priority: 'normal',
                    actionUrl: route('student.assignments.index', ['subject_load_id' => $classLoad->id], false),
                    senderName: $teacherName,
                    senderRole: 'teacher',
                    icon: 'clipboard-list'
                );

                try {
                    $stu->user->notify(new NewAssignmentPush(
                        studentName: $stu->first_name ?: $stu->full_name,
                        subjectName: $subjectName,
                        assignmentTitle: $assignment->title,
                        typeLabel: $typeLabel,
                        dueDate: $dueStr,
                        actionUrl: route('student.assignments.index', ['subject_load_id' => $classLoad->id], false)
                    ));
                } catch (\Throwable $e) {
                    Log::warning("Student assignment web push error: " . $e->getMessage());
                }
            }

            // 2. Resolve and Notify Linked Parents (In-App Bell & PWA Web Push)
            $parentUsers = collect();
            foreach ($stu->parents as $pRecord) {
                if ($pRecord->user) {
                    $parentUsers->put($pRecord->user->id, $pRecord->user);
                }
            }

            // Fallback: match by guardian email if not yet linked in pivot
            $candidateEmails = array_filter([
                $stu->guardian_email,
                $stu->father_profile['email'] ?? null,
                $stu->mother_profile['email'] ?? null,
            ]);

            if (!empty($candidateEmails)) {
                $matchedParents = User::where('role', 'parent')
                    ->whereIn('email', $candidateEmails)
                    ->get();
                foreach ($matchedParents as $mp) {
                    $parentUsers->put($mp->id, $mp);
                }
            }

            foreach ($parentUsers as $parentUser) {
                NotificationService::send(
                    $parentUser,
                    "{$stu->full_name} - New {$typeLabel}: {$assignment->title}",
                    "{$subjectName}: {$stu->full_name} has a new {$typeLabel} due on {$dueStr}.",
                    category: 'academic',
                    priority: 'normal',
                    actionUrl: route('parent.dashboard', ['student_id' => $stu->id], false),
                    senderName: $teacherName,
                    senderRole: 'teacher',
                    icon: 'clipboard-list'
                );

                try {
                    $parentUser->notify(new NewAssignmentPush(
                        studentName: $stu->first_name ?: $stu->full_name,
                        subjectName: $subjectName,
                        assignmentTitle: $assignment->title,
                        typeLabel: $typeLabel,
                        dueDate: $dueStr,
                        actionUrl: route('parent.dashboard', ['student_id' => $stu->id], false)
                    ));
                } catch (\Throwable $e) {
                    Log::warning("Parent assignment web push error: " . $e->getMessage());
                }
            }
        }

        return redirect()->route('teacher.assignments.index', ['class_id' => $classLoad->id, 'quarter' => $assignment->quarter])
            ->with('success', $assignment->type_label . ' created successfully.');
    }

    public function edit(Assignment $assignment)
    {
        $teacherId = Auth::id();
        if ($assignment->subjectAssignment->teacher_id !== $teacherId) {
            abort(403);
        }

        $classLoads = SubjectAssignment::with(['subject'])
            ->academicOnly()
            ->where('teacher_id', $teacherId)
            ->orderBy('grade_level')
            ->get()
            ->unique(function ($load) {
                return ($load->subject_id ?? 0) . '-' . ($load->grade_level ?? '') . '-' . ($load->school_year_id ?? 0);
            })
            ->values();

        return view('teacher.assignments.edit', compact('assignment', 'classLoads'));
    }

    public function update(Request $request, Assignment $assignment)
    {
        $teacherId = Auth::id();
        if ($assignment->subjectAssignment->teacher_id !== $teacherId) {
            abort(403);
        }

        $validated = $request->validate([
            'subject_assignment_id' => 'required|exists:subject_assignments,id',
            'quarter' => 'required|integer|min:1|max:3',
            'type' => 'required|in:assignment,activity,announcement',
            'topic' => 'nullable|string|max:255',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'instructions' => 'nullable|string',
            'due_date' => 'required|date',
            'max_points' => 'nullable|integer|min:1',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,zip|max:10240',
        ]);

        $classLoad = SubjectAssignment::where('id', $validated['subject_assignment_id'])
            ->where('teacher_id', $teacherId)
            ->firstOrFail();

        if (!$classLoad->isAcademic()) {
            return back()->withInput()->with('error', 'Cannot post classwork for routine or break periods (Recess, Lunch, Break).');
        }

        $maxPoints = $validated['max_points'] ?? 100;
        $assignmentData = [
            'subject_assignment_id' => $classLoad->id,
            'quarter' => $validated['quarter'],
            'type' => $validated['type'],
            'topic' => $validated['topic'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? $validated['instructions'] ?? null,
            'instructions' => $validated['instructions'] ?? $validated['description'] ?? null,
            'due_date' => $validated['due_date'],
            'points' => $maxPoints,
            'max_points' => $maxPoints,
        ];

        if ($request->hasFile('attachment')) {
            if ($assignment->attachment_file) {
                Storage::disk('public')->delete($assignment->attachment_file);
            }
            $file = $request->file('attachment');
            $assignmentData['attachment_file'] = $file->store('assignments/attachments', 'public');
            $assignmentData['attachment_name'] = $file->getClientOriginalName();
        }

        $assignment->update($assignmentData);

        \App\Services\AuditLogger::log(
            'UPDATE_CLASSWORK',
            Auth::user()->name . ' updated ' . $assignment->type_label . ' "' . $assignment->title . '".',
            [
                'assignment_id' => $assignment->id,
                'title' => $assignment->title,
            ]
        );

        return redirect()->route('teacher.assignments.index', ['class_id' => $classLoad->id, 'quarter' => $assignment->quarter])
            ->with('success', $assignment->type_label . ' updated successfully.');
    }

    public function destroy(Assignment $assignment)
    {
        $teacherId = Auth::id();
        if ($assignment->subjectAssignment->teacher_id !== $teacherId) {
            abort(403);
        }

        $classLoadId = $assignment->subject_assignment_id;
        $quarter = $assignment->quarter;
        $title = $assignment->title;

        if ($assignment->attachment_file) {
            Storage::disk('public')->delete($assignment->attachment_file);
        }

        $assignment->delete();

        \App\Services\AuditLogger::log(
            'DELETE_CLASSWORK',
            Auth::user()->name . ' deleted assignment/activity "' . $title . '".',
            [
                'title' => $title,
            ]
        );

        return redirect()->route('teacher.assignments.index', ['class_id' => $classLoadId, 'quarter' => $quarter])
            ->with('success', 'Classwork deleted successfully.');
    }

    public function submissions(Assignment $assignment)
    {
        $teacherId = Auth::id();
        $classLoad = $assignment->subjectAssignment;
        if ($classLoad->teacher_id !== $teacherId) {
            abort(403);
        }

        $assignment->load(['submissions.student.user']);

        $students = Student::with('user')
            ->where('grade_level', $classLoad->grade_level)
            ->where('enrollment_status', 'enrolled')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $submissions = $assignment->submissions->keyBy('student_id');

        return view('teacher.assignments.submissions', compact('assignment', 'classLoad', 'students', 'submissions'));
    }

    /**
     * Direct one-click toggle / update for student status (Done, Missing, or Reset).
     */
    public function updateStatus(Request $request, Assignment $assignment)
    {
        $teacherId = Auth::id();
        if ($assignment->subjectAssignment->teacher_id !== $teacherId) {
            abort(403);
        }

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'status' => 'required|in:done,missing,reset,submitted',
        ]);

        $student = Student::findOrFail($validated['student_id']);

        $submission = AssignmentSubmission::firstOrNew([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        if ($validated['status'] === 'reset') {
            if ($submission->exists && !$submission->submission_file && !$submission->submission_text) {
                $submission->delete();
            } else {
                $submission->status = 'submitted';
                $submission->status_updated_at = now();
                $submission->save();
            }
            $msg = 'Status reset for ' . $student->full_name;
        } else {
            if (!$submission->exists) {
                $submission->submitted_at = now();
            }
            $submission->status = $validated['status'];
            $submission->status_updated_at = now();
            $submission->save();

            $statusText = $validated['status'] === 'done' ? 'Done / Accomplished' : 'Missing';
            $msg = "Marked as {$statusText} for {$student->full_name} on " . now()->format('M d, Y g:i A') . ".";
        }

        \App\Services\AuditLogger::log(
            'UPDATE_STUDENT_ASSIGNMENT_STATUS',
            Auth::user()->name . ' updated status of student ' . $student->full_name . ' for "' . $assignment->title . '" to ' . $validated['status'] . '.',
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'status' => $validated['status'],
                'date' => now()->toIso8601String(),
            ]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'status' => $submission->status ?? 'pending',
                'status_date' => now()->format('M d, Y g:i A'),
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Batch status update for multiple students.
     */
    public function batchStatus(Request $request, Assignment $assignment)
    {
        $teacherId = Auth::id();
        if ($assignment->subjectAssignment->teacher_id !== $teacherId) {
            abort(403);
        }

        $validated = $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
            'status' => 'required|in:done,missing',
        ]);

        $count = 0;
        $now = now();
        foreach ($validated['student_ids'] as $studentId) {
            $submission = AssignmentSubmission::firstOrNew([
                'assignment_id' => $assignment->id,
                'student_id' => $studentId,
            ]);
            if (!$submission->exists) {
                $submission->submitted_at = $now;
            }
            $submission->status = $validated['status'];
            $submission->status_updated_at = $now;
            $submission->save();
            $count++;
        }

        $label = $validated['status'] === 'done' ? 'Done' : 'Missing';
        $msg = "Batch marked {$count} student(s) as {$label} on " . $now->format('M d, Y g:i A') . ".";

        \App\Services\AuditLogger::log(
            'BATCH_UPDATE_ASSIGNMENT_STATUS',
            Auth::user()->name . " batch updated {$count} students to {$label} for \"{$assignment->title}\".",
            ['assignment_id' => $assignment->id, 'count' => $count, 'status' => $validated['status']]
        );

        return redirect()->back()->with('success', $msg);
    }

    public function gradeSubmission(Request $request, Assignment $assignment)
    {
        $teacherId = Auth::id();
        if ($assignment->subjectAssignment->teacher_id !== $teacherId) {
            abort(403);
        }

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'grade' => 'required|numeric|min:0|max:' . $assignment->max_points,
            'feedback' => 'nullable|string',
        ]);

        $student = Student::findOrFail($validated['student_id']);

        $submission = AssignmentSubmission::firstOrNew([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        if (!$submission->exists) {
            $submission->submitted_at = now();
        }

        $submission->grade = $validated['grade'];
        $submission->feedback = $validated['feedback'];
        $submission->status = 'graded';
        $submission->status_updated_at = now();
        $submission->save();

        \App\Services\AuditLogger::log(
            'GRADE_ASSIGNMENT_SUBMISSION',
            Auth::user()->name . ' graded submission of student ' . $student->full_name . ' for "' . $assignment->title . '" with score ' . $validated['grade'] . '.',
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'grade' => $validated['grade'],
            ]
        );

        return redirect()->route('teacher.assignments.submissions', $assignment)
            ->with('success', 'Grade and feedback saved successfully for ' . $student->full_name . ' on ' . now()->format('M d, Y g:i A') . '.');
    }
}
