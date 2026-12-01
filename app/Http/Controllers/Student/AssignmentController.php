<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\SubjectAssignment;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    /**
     * Color theme palettes for Google Classroom styled banners matching CCA design.
     */
    protected array $bannerGradients = [
        'linear-gradient(135deg, #07095a 0%, #143a91 50%, #2563eb 100%)', // CCA Deep Navy & Royal Blue
        'linear-gradient(135deg, #cf0707 0%, #dc2626 50%, #ef4444 100%)', // CCA Crimson Red
        'linear-gradient(135deg, #b45309 0%, #d97706 50%, #f59e0b 100%)', // CCA Golden Amber/Yellow
        'linear-gradient(135deg, #07095a 0%, #1e3a8a 60%, #cf0707 100%)', // CCA Navy & Crimson Fusion
        'linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #38bdf8 100%)', // CCA Vibrant Sky Blue
        'linear-gradient(135deg, #991b1b 0%, #cf0707 60%, #f59e0b 100%)', // CCA Crimson & Gold Flare
    ];

    public function index(Request $request)
    {
        $user = Auth::user();
        $student = Student::with(['schoolYear', 'user'])
            ->where('user_id', $user->id)
            ->first();

        if (!$student) {
            return back()->with('error', 'Student profile not linked to this account.');
        }

        // Fetch real database subject assignments enrolled for this student's grade level & current school year
        // Excludes recess, lunch, break periods, and subjects with no assigned teacher
        $subjectLoads = SubjectAssignment::with(['subject', 'teacher', 'schoolYear'])
            ->academicOnly()
            ->where('grade_level', $student->grade_level)
            ->where('school_year_id', $student->school_year_id)
            ->orderBy('id')
            ->get()
            ->unique(function ($load) {
                return ($load->subject_id ?? 0) . '-' . ($load->grade_level ?? '') . '-' . ($load->school_year_id ?? 0);
            })
            ->values();

        // Compute live statistics for each subject card
        foreach ($subjectLoads as $idx => $load) {
            $load->banner_gradient = $this->bannerGradients[$idx % count($this->bannerGradients)];

            $classAssignments = Assignment::where('subject_assignment_id', $load->id)
                ->with(['submissions' => function ($q) use ($student) {
                    $q->where('student_id', $student->id);
                }])
                ->get();

            $total = $classAssignments->count();
            $accomplished = 0;
            $missing = 0;
            $pending = 0;

            foreach ($classAssignments as $assignment) {
                $submission = $assignment->submissions->first();
                if ($submission) {
                    if (in_array($submission->status, ['done', 'graded'])) {
                        $accomplished++;
                    } elseif ($submission->status === 'missing') {
                        $missing++;
                    } else {
                        if ($assignment->isPastDue()) {
                            $missing++;
                        } else {
                            $pending++;
                        }
                    }
                } else {
                    if ($assignment->isPastDue()) {
                        $missing++;
                    } else {
                        $pending++;
                    }
                }
            }

            $load->stats = [
                'total' => $total,
                'accomplished' => $accomplished,
                'missing' => $missing,
                'pending' => $pending,
            ];
        }

        $selectedLoadId = $request->query('subject_load_id');
        $selectedSubjectLoad = null;
        $assignments = collect();
        $selectedQuarter = (int)$request->query('quarter', 0); // 0 = all
        $typeFilter = $request->query('type', 'all');

        if ($selectedLoadId) {
            $selectedSubjectLoad = $subjectLoads->first(fn($l) => $l->id == $selectedLoadId);

            if (!$selectedSubjectLoad) {
                return redirect()->route('student.assignments.index')
                    ->with('warning', 'The selected class is not an academic subject or has no active assigned faculty.');
            }

            $query = Assignment::where('subject_assignment_id', $selectedSubjectLoad->id)
                    ->with(['submissions' => function ($q) use ($student) {
                        $q->where('student_id', $student->id);
                    }]);

                if ($selectedQuarter > 0) {
                    $query->where('quarter', $selectedQuarter);
                }

                if ($typeFilter && $typeFilter !== 'all') {
                    $query->where('type', $typeFilter);
                }

                $assignments = $query->latest()->get();

                // Compute effective status for each assignment based on teacher marks & due date
                foreach ($assignments as $assignment) {
                    $submission = $assignment->submissions->first();
                    $assignment->user_submission = $submission;

                    if ($submission) {
                        if ($submission->status === 'missing') {
                            $assignment->effective_status = 'missing';
                            $assignment->status_badge = 'Missing';
                            $assignment->status_class = 'status-missing';
                        } elseif (in_array($submission->status, ['done', 'graded'])) {
                            $assignment->effective_status = 'accomplished';
                            $assignment->status_badge = $submission->status === 'graded' ? 'Graded' : 'Accomplished';
                            $assignment->status_class = 'status-done';
                        } else {
                            if ($assignment->isPastDue()) {
                                $assignment->effective_status = 'missing';
                                $assignment->status_badge = 'Missing';
                                $assignment->status_class = 'status-missing';
                            } else {
                                $assignment->effective_status = 'assigned';
                                $assignment->status_badge = 'Assigned';
                                $assignment->status_class = 'status-assigned';
                            }
                        }
                    } else {
                        if ($assignment->isPastDue()) {
                            $assignment->effective_status = 'missing';
                            $assignment->status_badge = 'Missing';
                            $assignment->status_class = 'status-missing';
                        } else {
                            $assignment->effective_status = 'assigned';
                            $assignment->status_badge = 'Assigned';
                            $assignment->status_class = 'status-assigned';
                        }
                    }
                }
        }

        return view('student.assignments.index', compact(
            'student',
            'subjectLoads',
            'selectedSubjectLoad',
            'assignments',
            'selectedQuarter',
            'typeFilter'
        ));
    }

    /**
     * Submit assignment work with file attachment and/or text notes.
     */
    public function submit(Request $request, Assignment $assignment)
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            return back()->with('error', 'Student profile not linked to this account.');
        }

        // Verify this student is enrolled for this assignment's class
        $classLoad = $assignment->subjectAssignment;
        if (!$classLoad || $classLoad->grade_level !== $student->grade_level || $classLoad->school_year_id !== $student->school_year_id) {
            abort(403, 'You are not enrolled in this class.');
        }

        // Block turn in once assignment is past due
        if ($assignment->isPastDue()) {
            return back()->with('error', 'This assignment is past due. Submissions are no longer accepted.');
        }

        $validated = $request->validate([
            'submission_file' => 'required|file|mimes:doc,docx,pdf,jpg,jpeg,png,webp|max:10240',
            'submission_text' => 'nullable|string|max:2000',
        ], [
            'submission_file.required' => 'Attachment required: Please upload an attachment file before turning in your assignment (Kailangan may attachment na i-upload para ma-turn in).',
            'submission_file.file' => 'The uploaded attachment is invalid.',
            'submission_file.mimes' => 'The attachment must be a file of type: doc, docx, pdf, jpg, jpeg, png, webp.',
            'submission_file.max' => 'The attachment file size may not exceed 10MB.',
        ]);

        // Check if already graded — cannot resubmit
        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing && $existing->status === 'graded') {
            return back()->with('error', 'This assignment has already been graded. You cannot modify your submission.');
        }

        // Delete old file if re-submitting
        if ($existing && $existing->submission_file) {
            if (Storage::disk('local')->exists($existing->submission_file)) {
                Storage::disk('local')->delete($existing->submission_file);
            }
            if (Storage::disk('public')->exists($existing->submission_file)) {
                Storage::disk('public')->delete($existing->submission_file);
            }
        }

        // Store file in private local disk (Rule 7 Security Compliance)
        $file = $request->file('submission_file');
        $storedPath = $file->store('assignments/submissions', 'local');

        // Determine status: late if past due
        $isLate = $assignment->due_date && now()->gt($assignment->due_date);
        $status = $isLate ? 'late' : 'submitted';

        $submission = AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ],
            [
                'submission_file' => $storedPath,
                'file_name' => $file->getClientOriginalName(),
                'file_type' => strtolower($file->getClientOriginalExtension()),
                'file_size' => $file->getSize(),
                'submission_text' => $validated['submission_text'] ?? null,
                'submitted_at' => now(),
                'status' => $status,
                'status_updated_at' => now(),
            ]
        );

        \App\Services\AuditLogger::log(
            'STUDENT_SUBMIT_ASSIGNMENT',
            $user->name . ' submitted work for "' . $assignment->title . '"' . ($isLate ? ' (late submission)' : '') . '.',
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'file_name' => $file->getClientOriginalName(),
                'status' => $status,
            ]
        );

        $message = $isLate
            ? 'Assignment submitted successfully (Late submission). File: ' . $file->getClientOriginalName()
            : 'Assignment submitted successfully! File: ' . $file->getClientOriginalName();

        return back()->with('success', $message);
    }

    /**
     * Unsubmit / retract assignment submission (only if not yet graded).
     */
    public function unsubmit(Request $request, Assignment $assignment)
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            return back()->with('error', 'Student profile not linked to this account.');
        }

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        if (!$submission) {
            return back()->with('error', 'No submission found to retract.');
        }

        if ($submission->status === 'graded') {
            return back()->with('error', 'This assignment has already been graded. You cannot unsubmit.');
        }

        if ($assignment->isPastDue()) {
            return back()->with('error', 'This assignment is past due. Submissions cannot be retracted or modified.');
        }

        // Delete attached file
        if ($submission->submission_file) {
            if (Storage::disk('local')->exists($submission->submission_file)) {
                Storage::disk('local')->delete($submission->submission_file);
            }
            if (Storage::disk('public')->exists($submission->submission_file)) {
                Storage::disk('public')->delete($submission->submission_file);
            }
        }

        $fileName = $submission->file_name;

        // Clear submission data but keep the record
        $submission->update([
            'submission_file' => null,
            'file_name' => null,
            'file_type' => null,
            'file_size' => null,
            'submission_text' => null,
            'submitted_at' => null,
            'status' => 'assigned',
            'status_updated_at' => now(),
        ]);

        \App\Services\AuditLogger::log(
            'STUDENT_UNSUBMIT_ASSIGNMENT',
            $user->name . ' retracted submission for "' . $assignment->title . '".',
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'file_name' => $fileName,
            ]
        );

        return back()->with('success', 'Your submission has been retracted. You can re-submit your work.');
    }

    /**
     * Authorized secure download of an assignment submission file.
     * Enforces object-level Anti-IDOR authorization.
     */
    public function downloadSubmission(AssignmentSubmission $submission)
    {
        $user = Auth::user();
        $authorized = false;

        // 1. Administrators have full access
        if ($user->isAdmin()) {
            $authorized = true;
        }

        // 2. Owning Student
        if (!$authorized && $user->isStudent()) {
            $student = $user->studentProfile ?? Student::where('user_id', $user->id)->first();
            if ($student && (int) $submission->student_id === (int) $student->id) {
                $authorized = true;
            }
        }

        // 3. Assigned Subject Teacher
        if (!$authorized && $user->isTeacher()) {
            $teacherId = $submission->assignment?->subjectAssignment?->teacher_id;
            if ($teacherId && (int) $teacherId === (int) $user->id) {
                $authorized = true;
            }
        }

        // 4. Linked Parent/Guardian
        if (!$authorized && $user->isParent()) {
            $parent = $user->parentProfile ?? \App\Models\ParentRecord::where('user_id', $user->id)->first();
            if ($parent && $parent->students()->where('students.id', $submission->student_id)->exists()) {
                $authorized = true;
            }
        }

        if (!$authorized) {
            abort(403, 'Unauthorized access to assignment submission file.');
        }

        $path = $submission->submission_file;
        if (!$path) {
            abort(404, 'No file attached to this submission.');
        }

        $fileName = $submission->file_name ?: basename($path);

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path, $fileName);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->download($path, $fileName);
        }

        abort(404, 'Submission file could not be found.');
    }
}
