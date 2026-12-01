<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\SchoolYear;
use App\Models\TeacherSubstitution;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Faculty\TeacherAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeacherSubstitutionController extends Controller
{
    public function __construct(
        protected TeacherAvailabilityService $availabilityService
    ) {}

    /**
     * Display a listing of teacher substitutions.
     */
    public function index(Request $request)
    {
        $query = TeacherSubstitution::with([
            'classSchedule.subjectAssignment.subject',
            'subjectAssignment.subject',
            'originalTeacher',
            'substituteTeacher',
            'creator',
        ])->latest('substitute_date')->latest('start_time');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('substitute_date', $request->date);
        }

        if ($request->filled('teacher_id')) {
            $tId = $request->teacher_id;
            $query->where(function ($q) use ($tId) {
                $q->where('substitute_teacher_id', $tId)
                  ->orWhere('original_teacher_id', $tId);
            });
        }

        $substitutions = $query->paginate(20)->withQueryString();
        $teachers = User::where('role', 'teacher')->orderBy('name')->get();
        $schoolYears = SchoolYear::orderByDesc('is_current')->orderByDesc('start_date')->get();

        return view('admin.curriculum.substitutions', compact('substitutions', 'teachers', 'schoolYears'));
    }

    /**
     * Live AJAX endpoint to check available faculty for a schedule slot on a given date.
     */
    public function checkAvailability(Request $request): JsonResponse
    {
        $request->validate([
            'class_schedule_id' => 'required|exists:class_schedules,id',
            'date'              => 'nullable|date',
        ]);

        $schedule = ClassSchedule::findOrFail($request->class_schedule_id);
        $date = $request->input('date') ?: now()->toDateString();

        $availability = $this->availabilityService->getAvailabilityForSchedule($schedule, $date);

        return response()->json([
            'success'      => true,
            'availability' => $availability,
        ]);
    }

    /**
     * Store a newly created teacher substitution assignment.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'class_schedule_id'     => 'required|exists:class_schedules,id',
            'substitute_teacher_id' => 'required|exists:users,id',
            'substitute_date'       => 'required|date',
            'reason'                => 'required|string|max:100',
            'remarks'               => 'nullable|string|max:500',
            'lesson_endorsement'    => 'nullable|string|max:1000',
        ]);

        $schedule = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher'])
            ->findOrFail($validated['class_schedule_id']);

        $originalTeacherId = $schedule->subjectAssignment?->teacher_id;
        $substituteTeacher = User::where('id', $validated['substitute_teacher_id'])
            ->where('role', 'teacher')
            ->firstOrFail();

        // 1. Validation: Cannot assign original teacher as their own substitute
        if ($originalTeacherId && (int)$originalTeacherId === (int)$substituteTeacher->id) {
            $msg = "The regular instructor ({$substituteTeacher->name}) cannot be assigned as their own substitute.";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        // 2. Derive day of week from date
        $subDate = Carbon::parse($validated['substitute_date']);
        $dayOfWeek = $subDate->format('l');

        // 3. Prevent duplicate active substitution for the same slot on the same date
        $existingSub = TeacherSubstitution::where('class_schedule_id', $schedule->id)
            ->whereDate('substitute_date', $subDate->toDateString())
            ->where('status', TeacherSubstitution::STATUS_SCHEDULED)
            ->first();

        if ($existingSub) {
            $msg = "An active substitution is already scheduled for this slot on {$subDate->format('M d, Y')} (covered by {$existingSub->substituteTeacher?->name}).";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $substitution = TeacherSubstitution::create([
            'class_schedule_id'     => $schedule->id,
            'subject_assignment_id' => $schedule->subject_assignment_id,
            'original_teacher_id'   => $originalTeacherId ?: Auth::id(),
            'substitute_teacher_id' => $substituteTeacher->id,
            'substitute_date'       => $subDate->toDateString(),
            'day_of_week'           => $schedule->day_of_week ?: $dayOfWeek,
            'start_time'            => $schedule->start_time,
            'end_time'              => $schedule->end_time,
            'status'                => TeacherSubstitution::STATUS_SCHEDULED,
            'reason'                => $validated['reason'],
            'remarks'               => $validated['remarks'] ?? null,
            'lesson_endorsement'    => $validated['lesson_endorsement'] ?? null,
            'created_by'            => Auth::id(),
        ]);

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('TEACHER_SUBSTITUTION_ASSIGNED', "Assigned substitute {$substituteTeacher->name} for {$schedule->subjectAssignment?->subject?->name} on {$subDate->format('Y-m-d')}.", [
                'substitution_id'       => $substitution->id,
                'class_schedule_id'     => $schedule->id,
                'original_teacher_id'   => $originalTeacherId,
                'substitute_teacher_id' => $substituteTeacher->id,
                'date'                  => $subDate->toDateString(),
                'reason'                => $validated['reason'],
            ]);
        }

        $successMsg = "Successfully assigned {$substituteTeacher->name} as substitute teacher for {$subDate->format('M d, Y')}.";

        if ($request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => $successMsg,
                'substitution' => $substitution->load(['substituteTeacher', 'originalTeacher']),
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Update substitution status (completed / cancelled).
     */
    public function updateStatus(Request $request, TeacherSubstitution $substitution)
    {
        $validated = $request->validate([
            'status' => 'required|in:completed,cancelled',
        ]);

        $oldStatus = $substitution->status;
        $substitution->status = $validated['status'];
        $substitution->save();

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('TEACHER_SUBSTITUTION_STATUS_UPDATED', "Updated substitution #{$substitution->id} status from {$oldStatus} to {$substitution->status}.", [
                'substitution_id' => $substitution->id,
                'old_status'      => $oldStatus,
                'new_status'      => $substitution->status,
            ]);
        }

        $msg = "Substitution status updated to " . ucfirst($substitution->status) . ".";

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Remove / cancel a substitution.
     */
    public function destroy(TeacherSubstitution $substitution): RedirectResponse
    {
        $id = $substitution->id;
        $subName = $substitution->substituteTeacher?->name ?? 'Teacher';
        $substitution->delete();

        if (class_exists(AuditLogger::class)) {
            AuditLogger::log('TEACHER_SUBSTITUTION_DELETED', "Cancelled and deleted substitution assignment #{$id} ({$subName}).", [
                'substitution_id' => $id,
            ]);
        }

        return back()->with('success', "Substitution assignment cancelled successfully.");
    }
}

