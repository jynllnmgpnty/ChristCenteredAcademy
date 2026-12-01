<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\ConversationSetting;
use App\Models\DocumentRequest;
use App\Models\ParentRecord;
use App\Models\StudentFee;
use App\Models\SubjectAssignment;
use App\Models\Grade;
use App\Models\Payment;
use App\Models\Message;
use App\Models\User;
use App\Notifications\DirectMessagePush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $parent = $request->attributes->get('parent');
        $students = $parent->students->sortBy('last_name')->values();

        $selectedStudentId = $request->query('student_id') ?? $students->first()?->id;
        $student = $selectedStudentId ? $students->firstWhere('id', (int) $selectedStudentId) : null;

        $activeSy = \App\Models\SchoolYear::where('is_current', true)->first();
        $activeSyId = $activeSy?->id;

        // Academic Records details (DepEd 3-Term Grading) - Scoped to Active School Year
        $quarterGrades = [1 => null, 2 => null, 3 => null];
        $generalAverage = null;
        if ($student) {
            $gradesQuery = Grade::where('student_id', $student->id);
            if ($activeSyId) {
                $hasActiveGrades = (clone $gradesQuery)->where('school_year_id', $activeSyId)->exists();
                if ($hasActiveGrades) {
                    $gradesQuery->where('school_year_id', $activeSyId);
                } else {
                    $latestGradedSyId = (clone $gradesQuery)->latest('school_year_id')->value('school_year_id');
                    if ($latestGradedSyId) {
                        $gradesQuery->where('school_year_id', $latestGradedSyId);
                    }
                }
            }
            $grades = $gradesQuery->get();
            for ($t = 1; $t <= 3; $t++) {
                $avg = $grades->where('quarter', $t)->avg('grade_value');
                if ($avg !== null) {
                    $quarterGrades[$t] = round($avg, 2);
                }
            }

            // GWA = (Sum of Final Grades Across All Subjects) / (Total Number of Subjects)
            // Where each subject's Final Grade = round(average(Term 1, Term 2, Term 3))
            $subjectFinalGrades = [];
            $gradesBySubject = $grades->groupBy('subject_id');
            foreach ($gradesBySubject as $subjId => $subjGrades) {
                $validTermGrades = $subjGrades->whereIn('quarter', [1, 2, 3])
                    ->whereNotNull('grade_value')
                    ->pluck('grade_value')
                    ->map(fn($v) => (float)$v)
                    ->all();

                if (count($validTermGrades) > 0) {
                    $subjFinal = round(array_sum($validTermGrades) / count($validTermGrades));
                    $subjectFinalGrades[] = $subjFinal;
                }
            }

            if (count($subjectFinalGrades) > 0) {
                $generalAverage = round(array_sum($subjectFinalGrades) / count($subjectFinalGrades), 2);
            }
        }

        // Tuition & Billing details - Scoped to Active School Year
        $totalFees = 0;
        $totalPaid = 0;
        $outstandingBalance = 0;
        $payments = collect();
        if ($student) {
            $feesQuery = StudentFee::where('student_id', $student->id);
            if ($activeSyId && (clone $feesQuery)->where('school_year_id', $activeSyId)->exists()) {
                $feesQuery->where('school_year_id', $activeSyId);
            }
            $totalFees = (float) (clone $feesQuery)->sum('total_amount');
            $totalPaid = (float) (clone $feesQuery)->sum('amount_paid');
            $outstandingBalance = (float) (clone $feesQuery)->sum('balance');
            $payments = Payment::where('student_id', $student->id)->latest('payment_date')->take(4)->get();
        }

        // Upcoming Events (Mock High Fidelity data matching the image)
        $upcomingEvents = collect([
            (object)[
                'title' => "Parents' Conference",
                'date' => Carbon::create(2025, 5, 23),
                'time' => '1:00 PM - 4:00 PM',
                'location' => 'School Conference Room',
                'month' => 'MAY',
                'day' => '23'
            ],
            (object)[
                'title' => 'Moving-Up Ceremony Practice',
                'date' => Carbon::create(2025, 5, 30),
                'time' => '8:00 AM - 11:00 AM',
                'location' => 'School Gymnasium',
                'month' => 'MAY',
                'day' => '30'
            ],
            (object)[
                'title' => 'Moving-Up Ceremony',
                'date' => Carbon::create(2025, 6, 6),
                'time' => '9:00 AM - 12:00 PM',
                'location' => 'School Auditorium',
                'month' => 'JUN',
                'day' => '06'
            ]
        ]);

        // Recent Announcements (seeding matches the image)
        $announcements = Announcement::with('author')
            ->where('is_published', true)
            ->latest('published_at')
            ->take(3)
            ->get();

        // Direct Messages list (Teacher exchanges)
        $messagesList = collect();
        if ($parent) {
            $teachers = User::where('role', 'teacher')->get();
            foreach ($teachers as $teacher) {
                $lastMsg = Message::where(function($q) use ($parent, $teacher) {
                    $q->where('sender_id', $parent->user_id)->where('receiver_id', $teacher->id);
                })->orWhere(function($q) use ($parent, $teacher) {
                    $q->where('sender_id', $teacher->id)->where('receiver_id', $parent->user_id);
                })->latest('created_at')->first();

                if ($lastMsg) {
                    $unreadCount = Message::where('sender_id', $teacher->id)
                        ->where('receiver_id', $parent->user_id)
                        ->where('is_read', false)
                        ->count();

                    $messagesList->push((object)[
                        'teacher' => $teacher,
                        'last_message' => $lastMsg,
                        'unread_count' => $unreadCount,
                    ]);
                }
            }
            $messagesList = $messagesList->sortByDesc(fn($m) => $m->last_message->created_at)->values();
        }

        // Recent Academic Classwork & Assignments for the selected child
        $recentAssignments = collect();
        if ($student) {
            $academicLoadIds = SubjectAssignment::academicOnly()
                ->where('grade_level', $student->grade_level)
                ->where('school_year_id', $student->school_year_id)
                ->pluck('id');

            $recentAssignments = Assignment::with(['subjectAssignment.subject', 'subjectAssignment.teacher', 'submissions' => function($q) use ($student) {
                    $q->where('student_id', $student->id);
                }])
                ->whereIn('subject_assignment_id', $academicLoadIds)
                ->latest('due_date')
                ->take(6)
                ->get();
        }

        return view('parent.dashboard', compact(
            'parent',
            'students',
            'student',
            'quarterGrades',
            'generalAverage',
            'totalFees',
            'totalPaid',
            'outstandingBalance',
            'payments',
            'upcomingEvents',
            'announcements',
            'messagesList',
            'recentAssignments'
        ));
    }

    public function messagesIndex(Request $request)
    {
        $parent = $request->attributes->get('parent');
        if (!$parent && Auth::user()->isParent()) {
            $parent = ParentRecord::where('user_id', Auth::id())->first();
        }

        $userId = $parent?->user_id ?? Auth::id();

        // Retrieve children linked to this parent
        $students = $parent ? $parent->students : collect();
        $childGrades = $students->pluck('grade_level')->unique()->filter()->values();
        $childIds = $students->pluck('id')->filter()->values();

        // 1. Teachers assigned to children's grade levels via SubjectAssignment
        $assignedTeacherIds = collect();
        if ($childGrades->isNotEmpty()) {
            $assignedTeacherIds = \App\Models\SubjectAssignment::where(function ($q) use ($childGrades) {
                foreach ($childGrades as $grade) {
                    $q->orWhere('grade_level', $grade)
                      ->orWhere('grade_level', 'like', "%{$grade}%");
                }
            })
            ->pluck('teacher_id')
            ->filter();
        }

        // 2. Teachers who have recorded/encoded grades for the children
        $gradingTeacherIds = Grade::whereIn('student_id', $childIds)
            ->whereNotNull('encoded_by')
            ->pluck('encoded_by')
            ->filter();

        // 3. Teachers with whom this parent already has conversation history
        $historyTeacherIds = Message::where('sender_id', $userId)
            ->orWhere('receiver_id', $userId)
            ->pluck('sender_id')
            ->merge(
                Message::where('sender_id', $userId)
                    ->orWhere('receiver_id', $userId)
                    ->pluck('receiver_id')
            )
            ->unique()
            ->reject(fn ($id) => $id == $userId);

        $allowedTeacherIds = $assignedTeacherIds
            ->merge($gradingTeacherIds)
            ->merge($historyTeacherIds)
            ->unique()
            ->values();

        // If children are enrolled, strictly show teachers handling those children (or teachers in existing conversation)
        if ($students->isNotEmpty()) {
            $teachers = $allowedTeacherIds->isNotEmpty()
                ? User::where('role', 'teacher')->whereIn('id', $allowedTeacherIds)->get()
                : collect();
        } else {
            // Fallback for parent accounts not yet linked to enrolled children
            $teachers = User::where('role', 'teacher')->get();
        }

        $selectedTeacherId = $request->query('teacher_id');
        $selectedTeacher = $selectedTeacherId ? User::find($selectedTeacherId) : null;
        $convSettings = ConversationSetting::where('user_id', $userId)->get()->keyBy('partner_id');

        $conversations = collect();
        foreach ($teachers as $teacher) {
            $setting = $convSettings->get($teacher->id);
            $isArchived = (bool) ($setting?->is_archived ?? false);
            $clearedAt = $setting?->cleared_at;

            $msgQuery = Message::where(function($q) use ($userId, $teacher) {
                $q->where('sender_id', $userId)->where('receiver_id', $teacher->id);
            })->orWhere(function($q) use ($userId, $teacher) {
                $q->where('sender_id', $teacher->id)->where('receiver_id', $userId);
            });

            if ($clearedAt) {
                $msgQuery->where('created_at', '>', $clearedAt);
            }

            $lastMsg = $msgQuery->with(['sender:id,name', 'hiddenForUsers'])
                ->latest('created_at')->first();

            $unreadQuery = Message::where('sender_id', $teacher->id)
                ->where('receiver_id', $userId)
                ->where('is_read', false);
            if ($clearedAt) {
                $unreadQuery->where('created_at', '>', $clearedAt);
            }
            $unreadCount = $unreadQuery->count();

            // Find subjects taught to the parent's children
            $subjectsTaught = collect();
            if ($childGrades->isNotEmpty()) {
                $subjectsTaught = \App\Models\SubjectAssignment::where('teacher_id', $teacher->id)
                    ->where(function ($q) use ($childGrades) {
                        foreach ($childGrades as $grade) {
                            $q->orWhere('grade_level', $grade)
                              ->orWhere('grade_level', 'like', "%{$grade}%");
                        }
                    })
                    ->with('subject')
                    ->get()
                    ->map(fn ($sa) => ($sa->subject?->name ?? 'Subject') . ' (' . $sa->grade_level . ')')
                    ->unique();
            }

            $subjectLabel = $subjectsTaught->isNotEmpty() ? $subjectsTaught->implode(', ') : 'Faculty Member';

            $conversations->push((object)[
                'teacher'        => $teacher,
                'last_message'   => $lastMsg,
                'unread_count'   => $unreadCount,
                'subject_label'  => $subjectLabel,
                'is_online'      => $teacher->isOnline(),
                'is_archived'    => $isArchived,
                'cleared_at'     => $clearedAt,
            ]);
        }
        $conversations = $conversations->sortByDesc(fn($c) => $c->last_message?->created_at ?? Carbon::create(2000, 1, 1))->values();

        $selectedTeacherIsOnline = $selectedTeacher ? $selectedTeacher->isOnline() : false;

        $chatMessages = collect();
        if ($selectedTeacher) {
            $selectedSetting = $convSettings->get($selectedTeacher->id);
            $selectedClearedAt = $selectedSetting?->cleared_at;

            $chatQuery = Message::where(function($q) use ($userId, $selectedTeacher) {
                $q->where('sender_id', $userId)->where('receiver_id', $selectedTeacher->id);
            })->orWhere(function($q) use ($userId, $selectedTeacher) {
                $q->where('sender_id', $selectedTeacher->id)->where('receiver_id', $userId);
            });

            if ($selectedClearedAt) {
                $chatQuery->where('created_at', '>', $selectedClearedAt);
            }

            $chatMessages = $chatQuery->with(['sender:id,name', 'hiddenForUsers'])
                ->orderBy('created_at', 'asc')->get();

            // Mark loaded incoming messages as read
            Message::where('sender_id', $selectedTeacher->id)
                ->where('receiver_id', $userId)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        return view('parent.messages.index', compact('parent', 'conversations', 'selectedTeacher', 'selectedTeacherIsOnline', 'chatMessages'));
    }

    public function messagesStore(Request $request)
    {
        $parent = $request->attributes->get('parent');
        $userId = $parent?->user_id ?? Auth::id();

        $validated = $request->validate([
            'receiver_id'  => 'required|exists:users,id',
            'message_text' => 'required|string|max:1000',
        ]);

        $recipient = User::findOrFail($validated['receiver_id']);

        // Institutional 6:00 PM Quiet Hours: Restrict messaging to faculty starting from 6:00 PM until 7:00 AM
        if ($recipient->role === 'teacher') {
            $nowPht = Carbon::now('Asia/Manila');
            if ($nowPht->hour >= 18 || $nowPht->hour < 7) {
                $quietHoursMsg = '🌙 Faculty Quiet Hours are active (6:00 PM – 7:00 AM). CCA teachers are currently off-duty. Please message tomorrow after 7:00 AM.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success'        => false,
                        'message'        => $quietHoursMsg,
                        'is_quiet_hours' => true,
                    ], 422);
                }
                return back()->with('error', $quietHoursMsg);
            }
        }

        $message = Message::create([
            'sender_id'    => $userId,
            'receiver_id'  => $validated['receiver_id'],
            'message_text' => $validated['message_text'],
            'is_read'      => false,
        ]);

        // Auto-unarchive conversation for sender if previously archived
        ConversationSetting::where('user_id', $userId)
            ->where('partner_id', $validated['receiver_id'])
            ->update(['is_archived' => false, 'archived_at' => null]);

        // Dispatch Web Push notification to recipient Faculty/Teacher device(s) if not in DND
        try {
            if ($recipient && !$recipient->isDnd() && $recipient->pushSubscriptions()->exists()) {
                $parentName = $parent?->full_name ?: (Auth::user()?->name ?: 'Parent / Guardian');
                $recipient->notify(new DirectMessagePush(
                    $parentName,
                    'Parent',
                    route('teacher.messages.index', ['parent_id' => $userId], false)
                ));
            }
        } catch (\Throwable $e) {
            Log::warning("Parent-to-faculty chat web push dispatch failed: " . $e->getMessage());
        }

        // Return JSON for AJAX (polling-mode) sends
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'id'           => $message->id,
                'sender_id'    => $message->sender_id,
                'message_text' => $message->message_text,
                'is_read'      => false,
                'time'         => $message->created_at->format('h:i A'),
                'is_today'     => true,
            ]);
        }

        return redirect()->route('parent.messages.index', ['teacher_id' => $validated['receiver_id']])
            ->with('success', 'Message sent successfully.');
    }

    /**
     * AJAX polling endpoint: returns messages newer than last_sync or last_id and read receipts for the given teacher thread.
     */
    public function messagesPoll(Request $request)
    {
        $parent = $request->attributes->get('parent');
        $userId = $parent?->user_id ?? Auth::id();
        $teacherId = (int) ($request->query('teacher_id') ?? $request->query('conversation_id'));
        $lastSync  = $request->query('last_sync');
        $lastId    = (int) $request->query('last_id', 0);

        if (!$teacherId) {
            return response()->json([
                'timestamp'    => Carbon::now()->toISOString(),
                'messages'     => [],
                'read_ids'     => [],
                'unread_count' => 0
            ]);
        }

        $query = Message::where(function ($q) use ($userId, $teacherId) {
                $q->where(function ($q2) use ($userId, $teacherId) {
                    $q2->where('sender_id', $userId)->where('receiver_id', $teacherId);
                })->orWhere(function ($q2) use ($userId, $teacherId) {
                    $q2->where('sender_id', $teacherId)->where('receiver_id', $userId);
                });
            })
            ->with(['sender:id,name', 'hiddenForUsers']);

        // Respect cleared_at if parent previously cleared this chat
        $setting = ConversationSetting::where('user_id', $userId)->where('partner_id', $teacherId)->first();
        if ($setting?->cleared_at) {
            $query->where('created_at', '>', $setting->cleared_at);
        }

        // Watermark sync if provided, else legacy last_id
        if ($lastSync) {
            try {
                $query->where('updated_at', '>', Carbon::parse($lastSync)->setTimezone(config('app.timezone')));
            } catch (\Throwable $e) {}
        } elseif ($lastId > 0) {
            $query->where('id', '>', $lastId);
        }

        $newMessages = $query->orderBy('created_at', 'asc')->get();

        // Mark incoming messages as read
        if ($newMessages->isNotEmpty()) {
            Message::where('sender_id', $teacherId)
                ->where('receiver_id', $userId)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        // Find sent messages from parent in this thread that have been read by the teacher
        $readIds = Message::where('sender_id', $userId)
            ->where('receiver_id', $teacherId)
            ->where('is_read', true)
            ->latest('id')
            ->take(50)
            ->pluck('id');

        // Remaining unread count across all threads for parent
        $totalUnread = Message::where('receiver_id', $userId)
            ->where('is_read', false)
            ->count();

        $selectedTeacher = User::find($teacherId);
        $isOnline = $selectedTeacher ? $selectedTeacher->isOnline() : false;

        return response()->json([
            'timestamp'    => Carbon::now()->toISOString(),
            'messages'     => $newMessages->map(function ($m) use ($userId) {
                $isMine = (int) $m->sender_id === (int) $userId;
                $isDeletedForMe = $m->hiddenForUsers->contains('id', $userId);
                $isUnsent = (bool) $m->is_unsent;
                $isTombstone = $isDeletedForMe || $isUnsent;
                $displayText = $m->getDisplayTextForUser($userId);

                return [
                    'id'                => $m->id,
                    'sender_id'         => (int) $m->sender_id,
                    'receiver_id'       => (int) $m->receiver_id,
                    'sender_name'       => $m->sender?->name ?? 'User',
                    'content'           => $isTombstone ? null : $m->content,
                    'message_text'      => $isTombstone ? null : $m->message_text,
                    'display_text'      => $displayText,
                    'is_edited'         => (bool) $m->is_edited,
                    'is_unsent'         => $isUnsent,
                    'is_deleted_for_me' => $isDeletedForMe,
                    'is_tombstone'      => $isTombstone,
                    'is_read'           => (bool) $m->is_read,
                    'can_edit'          => $isMine && !$isTombstone && $m->canBeEditedBy($userId),
                    'can_unsend'        => $isMine && !$isTombstone && $m->canBeUnsentBy($userId),
                    'time'              => $m->created_at->format('h:i A'),
                    'is_today'          => $m->created_at->isToday(),
                    'updated_at'        => $m->updated_at->toISOString(),
                ];
            })->values(),
            'read_ids'     => $readIds,
            'unread_count' => $totalUnread,
            'is_online'    => $isOnline,
            'status_label' => $isOnline ? 'Active' : 'Inactive',
        ]);
    }
}
