<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Models\AuditLog;
use App\Mail\DualAccountActivationMail;
use App\Mail\ParentAccountAlreadyActiveMail;
use App\Services\PasswordGeneratorService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class RegistrationHubController extends Controller
{
    /**
     * Display the Registration & Admissions Management Hub.
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $tab = $request->get('tab', 'students');
        if (!in_array($tab, ['students', 'parents'])) {
            $tab = 'students';
        }
        $gradeLevel = $request->get('grade_level');
        $schoolYearId = $request->get('school_year_id');
        $activationStatus = $request->get('activation_status', 'pending'); // Default to pending activation
        $linkStatus = $request->get('link_status');
        $queueFilter = $request->get('queue_filter');

        $activeSchoolYear = SchoolYear::where('is_current', true)->first();
        if (!$request->has('school_year_id') && $activeSchoolYear) {
            $schoolYearId = (string) $activeSchoolYear->id;
        }

        $isCurrentSchoolYear = ($activeSchoolYear && (string)$activeSchoolYear->id === (string)$schoolYearId);

        $baseStudentQuery = Student::query();
        if ($schoolYearId && $schoolYearId !== 'all') {
            $baseStudentQuery->forSchoolYear((int) $schoolYearId);
        }

        // Summary Statistics (scoped to active/selected academic year)
        $totalStudents = (clone $baseStudentQuery)->count();

        $hasEnrollmentFacts = ($schoolYearId && $schoolYearId !== 'all')
            ? Enrollment::where('school_year_id', (int) $schoolYearId)->exists()
            : false;

        $statusCount = function (string $status) use ($baseStudentQuery, $schoolYearId, $hasEnrollmentFacts): int {
            $query = clone $baseStudentQuery;

            if ($schoolYearId && $schoolYearId !== 'all') {
                if ($hasEnrollmentFacts) {
                    $query->withEnrollmentStatus((int) $schoolYearId, $status);
                } else {
                    $query->where(DB::raw('COALESCE(enrollments.enrollment_status, students.enrollment_status)'), $status);
                }
            } else {
                $query->where('students.enrollment_status', $status);
            }

            return $query->count();
        };

        $enrolledStudents = $statusCount('enrolled');
        $pendingStudents = $statusCount('pending');

        // Critical Rule: ONLY current year registered accounts require activation.
        // Historical past years are inactive/archived and do not need account activation.
        if ($isCurrentSchoolYear) {
            $pendingActivationCount = (clone $baseStudentQuery)->whereNull('credentials_sent_at')->count();
            $activatedCount = (clone $baseStudentQuery)->whereNotNull('credentials_sent_at')->count();
        } elseif ($schoolYearId === 'all') {
            $pendingBaseAll = (clone $baseStudentQuery)->whereNull('credentials_sent_at');
            if ($activeSchoolYear) {
                $pendingBaseAll->where(function ($q) use ($activeSchoolYear) {
                    $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $activeSchoolYear->id))
                      ->orWhere('school_year_id', $activeSchoolYear->id);
                });
            }
            $pendingActivationCount = $pendingBaseAll->count();
            $activatedCount = (clone $baseStudentQuery)->whereNotNull('credentials_sent_at')->count();
        } else {
            $pendingActivationCount = 0;
            $activatedCount = (clone $baseStudentQuery)->whereNotNull('credentials_sent_at')->count();
        }

        $totalParents = ParentRecord::count();
        $linkedStudentsCount = DB::table('parent_student')
            ->whereIn('student_id', (clone $baseStudentQuery)->select('students.id'))
            ->distinct('student_id')
            ->count('student_id');
        $unlinkedStudentsCount = max(0, $totalStudents - $linkedStudentsCount);

        // Queue breakdown applies exclusively to current active year learners pending activation
        if ($isCurrentSchoolYear) {
            $pendingBase = (clone $baseStudentQuery)->whereNull('credentials_sent_at');

            $needParentCount = (clone $pendingBase)->doesntHave('parents')->where(function ($q) {
                $q->whereNull('guardian_name')
                  ->orWhere('guardian_name', '')
                  ->orWhere('guardian_name', 'Parent / Guardian');
            })->count();

            $needValidEmailCount = (clone $pendingBase)->where(function ($q) {
                $q->whereHas('parents', function ($pq) {
                    $pq->whereNull('email')->orWhere('email', '')->orWhere('email', 'not like', '%@%');
                })->orWhere(function ($sq) {
                    $sq->doesntHave('parents')
                       ->whereNotNull('guardian_name')
                       ->where('guardian_name', '!=', '')
                       ->where('guardian_name', '!=', 'Parent / Guardian')
                       ->where(function ($eq) {
                           $eq->whereNull('guardian_email')
                              ->orWhere('guardian_email', '')
                              ->orWhere('guardian_email', 'not like', '%@%');
                       });
                });
            })->count();

            $readyToActivateCount = (clone $pendingBase)->where(function ($q) {
                $q->whereHas('parents', function ($pq) {
                    $pq->whereNotNull('email')->where('email', 'like', '%@%');
                })->orWhere(function ($sq) {
                    $sq->doesntHave('parents')
                       ->whereNotNull('guardian_name')
                       ->where('guardian_name', '!=', '')
                       ->where('guardian_name', '!=', 'Parent / Guardian')
                       ->whereNotNull('guardian_email')
                       ->where('guardian_email', 'like', '%@%');
                });
            })->count();

            $resendQueueCount = (clone $baseStudentQuery)->where(function ($q) {
                $q->whereHas('parents.user', function ($uq) {
                    $uq->whereNull('last_seen_at')->orWhere('must_change_password', true);
                })->orWhere(function ($sq) {
                    $sq->whereHas('parents', function ($pq) {
                        $pq->doesntHave('user');
                    });
                });
            })->count();

            $resetLinkQueueCount = (clone $baseStudentQuery)->whereHas('parents.user', function ($uq) {
                $uq->whereNotNull('last_seen_at')->where('must_change_password', false);
            })->count();
        } else {
            $needParentCount = 0;
            $needValidEmailCount = 0;
            $readyToActivateCount = 0;
            $resendQueueCount = 0;
            $resetLinkQueueCount = 0;
        }

        // School Years for filter dropdown
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        // Grade levels for filter dropdown
        $gradeLevels = collect(GradeLevelController::GRADE_LEVELS);

        // 1. Students Query with Filters
        $studentsQuery = Student::with(['user', 'parents.user', 'schoolYear', 'enrollments.schoolYear']);

        if ($search) {
            $studentsQuery->where(function ($q) use ($search) {
                $q->where('student_number', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('lrn', 'like', "%{$search}%")
                  ->orWhere('guardian_name', 'like', "%{$search}%")
                  ->orWhere('guardian_email', 'like', "%{$search}%");
            });
        }

        if ($gradeLevel) {
            $gradeAliases = GradeLevelController::getGradeAliases($gradeLevel);
            if ($schoolYearId && $schoolYearId !== 'all') {
                $studentsQuery->where(function ($q) use ($gradeAliases, $schoolYearId) {
                    $q->whereHas('enrollments', function ($eq) use ($gradeAliases, $schoolYearId) {
                        $eq->where('school_year_id', $schoolYearId)
                           ->whereIn('grade_level', $gradeAliases);
                    })->orWhere(function ($sq) use ($gradeAliases, $schoolYearId) {
                        $sq->where('school_year_id', $schoolYearId)
                           ->whereIn('grade_level', $gradeAliases)
                           ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $schoolYearId));
                    });
                });
            } else {
                $studentsQuery->where(function ($q) use ($gradeAliases) {
                    $q->whereIn('grade_level', $gradeAliases)
                      ->orWhereHas('enrollments', fn($eq) => $eq->whereIn('grade_level', $gradeAliases));
                });
            }
        }

        if ($schoolYearId && $schoolYearId !== 'all') {
            $studentsQuery->where(function ($q) use ($schoolYearId) {
                $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $schoolYearId))
                  ->orWhere(fn($sq) => $sq->where('school_year_id', $schoolYearId)
                      ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $schoolYearId)));
            });
        }

        if ($activationStatus === 'pending') {
            if ($isCurrentSchoolYear) {
                $studentsQuery->whereNull('credentials_sent_at');
            } elseif ($schoolYearId === 'all' && $activeSchoolYear) {
                $studentsQuery->where(function ($q) use ($activeSchoolYear) {
                    $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $activeSchoolYear->id))
                      ->orWhere('school_year_id', $activeSchoolYear->id);
                })->whereNull('credentials_sent_at');
            } else {
                // Past academic years are historical and do not require account activation
                $studentsQuery->whereRaw('1 = 0');
            }
        } elseif ($activationStatus === 'activated') {
            $studentsQuery->whereNotNull('credentials_sent_at');
        }

        if ($linkStatus === 'linked') {
            $studentsQuery->has('parents');
        } elseif ($linkStatus === 'unlinked') {
            $studentsQuery->doesntHave('parents');
        }

        if ($queueFilter && !$isCurrentSchoolYear) {
            // Queue filters only apply to the active current year
            $studentsQuery->whereRaw('1 = 0');
        } elseif ($queueFilter === 'need_parent') {
            $studentsQuery->whereNull('credentials_sent_at')->doesntHave('parents')->where(function ($q) {
                $q->whereNull('guardian_name')
                  ->orWhere('guardian_name', '')
                  ->orWhere('guardian_name', 'Parent / Guardian');
            });
        } elseif ($queueFilter === 'need_email') {
            $studentsQuery->whereNull('credentials_sent_at')->where(function ($q) {
                $q->whereHas('parents', function ($pq) {
                    $pq->whereNull('email')->orWhere('email', '')->orWhere('email', 'not like', '%@%');
                })->orWhere(function ($sq) {
                    $sq->doesntHave('parents')
                       ->whereNotNull('guardian_name')
                       ->where('guardian_name', '!=', '')
                       ->where('guardian_name', '!=', 'Parent / Guardian')
                       ->where(function ($eq) {
                           $eq->whereNull('guardian_email')
                              ->orWhere('guardian_email', '')
                              ->orWhere('guardian_email', 'not like', '%@%');
                       });
                });
            });
        } elseif ($queueFilter === 'ready') {
            $studentsQuery->whereNull('credentials_sent_at')->where(function ($q) {
                $q->whereHas('parents', function ($pq) {
                    $pq->whereNotNull('email')->where('email', 'like', '%@%');
                })->orWhere(function ($sq) {
                    $sq->doesntHave('parents')
                       ->whereNotNull('guardian_name')
                       ->where('guardian_name', '!=', '')
                       ->where('guardian_name', '!=', 'Parent / Guardian')
                       ->whereNotNull('guardian_email')
                       ->where('guardian_email', 'like', '%@%');
                });
            });
        } elseif ($queueFilter === 'resend') {
            $studentsQuery->where(function ($q) {
                $q->whereHas('parents.user', function ($uq) {
                    $uq->whereNull('last_seen_at')->orWhere('must_change_password', true);
                })->orWhere(function ($sq) {
                    $sq->whereHas('parents', function ($pq) {
                        $pq->doesntHave('user');
                    });
                });
            });
        } elseif ($queueFilter === 'reset_link') {
            $studentsQuery->whereHas('parents.user', function ($uq) {
                $uq->whereNotNull('last_seen_at')->where('must_change_password', false);
            });
        }

        $recentStudents = $studentsQuery->latest()->paginate(15, ['*'], 'students_page');

        // Attach smart parent matching info to each student in current page
        $recentStudents->getCollection()->transform(function ($student) {
            $student->detected_guardian_email = $student->sis_guardian_email;
            $student->detected_guardian_name = $student->sis_guardian_name;
            $student->detected_guardian_phone = $student->sis_guardian_phone;
            $student->detected_guardian_relationship = $student->sis_guardian_relationship;

            // Search for existing parent matching by email
            $matchedParent = null;
            if ($student->detected_guardian_email) {
                $matchedParent = ParentRecord::where('email', $student->detected_guardian_email)->first();
            }
            $student->matched_parent = $matchedParent;

            return $student;
        });

        // 2. Parents Query with Filters
        $childGrade = $request->query('child_grade');
        $credentialStatus = $request->query('credential_status');
        $parentStatus = $request->query('parent_status');
        $effectiveParentStatus = $credentialStatus ?: $parentStatus;

        $parentsQuery = ParentRecord::with(['user', 'students.user']);
        if ($search) {
            $parentsQuery->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($childGrade) {
            $parentsQuery->whereHas('students', function ($sq) use ($childGrade) {
                $sq->where('grade_level', $childGrade);
            });
        }

        if ($effectiveParentStatus === 'need_email') {
            $parentsQuery->where(function ($q) {
                $q->whereNull('email')->orWhere('email', '')->orWhere('email', 'not like', '%@%');
            });
        } elseif ($effectiveParentStatus === 'unlinked') {
            $parentsQuery->doesntHave('students');
        } elseif ($effectiveParentStatus === 'linked') {
            $parentsQuery->has('students');
        } elseif ($effectiveParentStatus === 'resend') {
            $parentsQuery->whereNotNull('email')->where('email', 'like', '%@%')
                ->where(function ($q) {
                    $q->whereDoesntHave('user')
                      ->orWhereHas('user', function ($uq) {
                          $uq->whereNull('last_seen_at')->orWhere('must_change_password', true);
                      });
                });
        } elseif ($effectiveParentStatus === 'reset_link') {
            $parentsQuery->whereNotNull('email')->where('email', 'like', '%@%')
                ->whereHas('user', function ($uq) {
                    $uq->whereNotNull('last_seen_at')->where('must_change_password', false);
                });
        }
        $recentParents = $parentsQuery->latest()->paginate(15, ['*'], 'parents_page');

        // All active parents and students for quick selector
        $allParents = ParentRecord::orderBy('last_name')->get(['id', 'first_name', 'last_name', 'email']);
        $allStudents = Student::orderBy('last_name')->get(['id', 'student_number', 'first_name', 'last_name', 'grade_level']);

        // Count parents needing a valid email
        $parentsWithoutEmailCount = ParentRecord::where(function ($q) {
            $q->whereNull('email')->orWhere('email', '')->orWhere('email', 'not like', '%@%');
        })->count();

        // Count parents eligible for Resend (has email, never logged in)
        $parentsResendCount = ParentRecord::whereNotNull('email')->where('email', 'like', '%@%')
            ->where(function ($q) {
                $q->whereDoesntHave('user')
                  ->orWhereHas('user', function ($uq) {
                      $uq->whereNull('last_seen_at')->orWhere('must_change_password', true);
                  });
            })->count();

        // Count parents eligible for Reset Link (has email, already logged in)
        $parentsResetLinkCount = ParentRecord::whereNotNull('email')->where('email', 'like', '%@%')
            ->whereHas('user', function ($uq) {
                $uq->whereNotNull('last_seen_at')->where('must_change_password', false);
            })->count();

        return view('admin.registration.index', compact(
            'totalStudents',
            'enrolledStudents',
            'pendingStudents',
            'pendingActivationCount',
            'activatedCount',
            'totalParents',
            'linkedStudentsCount',
            'unlinkedStudentsCount',
            'parentsWithoutEmailCount',
            'parentsResendCount',
            'parentsResetLinkCount',
            'activeSchoolYear',
            'schoolYears',
            'gradeLevels',
            'recentStudents',
            'recentParents',
            'allParents',
            'allStudents',
            'search',
            'tab',
            'isCurrentSchoolYear',
            'parentStatus',
            'credentialStatus',
            'childGrade',
            'needParentCount',
            'needValidEmailCount',
            'readyToActivateCount',
            'resendQueueCount',
            'resetLinkQueueCount',
            'queueFilter',
            'gradeLevel',
            'schoolYearId',
            'activationStatus',
            'linkStatus'
        ));
    }

    /**
     * Activate a student and parent account, establish link, and dispatch dual credentials email to Parent Gmail.
     */
    public function activateDualCredentials(Request $request)
    {
        $validated = $request->validate([
            'student_id'         => 'required|exists:students,id',
            'parent_selection'   => 'nullable|in:from_sis,existing',
            'parent_id'          => 'nullable|required_if:parent_selection,existing|exists:parents,id',
            'relationship'       => 'required|string|max:50',
            'custom_parent_name' => 'nullable|string|max:255',
            'custom_parent_email'=> 'nullable|email|max:255',
        ]);

        $parentSelection = $validated['parent_selection'] ?? 'from_sis';
        $student = Student::with('user')->findOrFail($validated['student_id']);

        if ($student->isPastData()) {
            $err = "Cannot activate account for past academic year data. Account activation is reserved for students in the current active operational academic year.";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => $err], 422);
            }
            return redirect()->back()->with('error', $err);
        }

        // Resolve Parent record and Parent Email
        $parent = null;
        $parentEmail = null;
        $isParentNew = false;
        $parentPassword = null;

        if ($parentSelection === 'existing' && !empty($validated['parent_id'])) {
            $parent = ParentRecord::with('user')->findOrFail($validated['parent_id']);
            $parentEmail = $parent->email;
        } else {
            // Resolve from SIS info or custom inputs
            $parentEmail = trim($validated['custom_parent_email'] ?? '') ?: $student->sis_guardian_email;
            $parentName = trim($validated['custom_parent_name'] ?? '') ?: $student->sis_guardian_name;

            if (empty($parentEmail) || !filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
                $err = "Cannot activate account: Student {$student->full_name} does not have a valid Parent/Guardian Gmail recorded in their SIS. Please specify the parent's email.";
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'error' => $err], 422);
                }
                return redirect()->back()->with('error', $err);
            }

            // Check if ParentRecord with this email exists
            $parent = ParentRecord::with('user')->where('email', $parentEmail)->first();

            if (!$parent) {
                // Split name into first and last
                $nameParts = explode(' ', $parentName, 2);
                $firstName = $nameParts[0] ?? 'Parent';
                $lastName = $nameParts[1] ?? 'Guardian';

                $parent = ParentRecord::create([
                    'first_name' => $firstName,
                    'last_name'  => $lastName,
                    'email'      => $parentEmail,
                    'phone'      => $student->sis_guardian_phone,
                ]);
                $parent->setRelation('user', null);
            }
        }

        if (empty($parentEmail)) {
            return redirect()->back()->with('error', "No valid email found for parent/guardian. Please update the parent's email before activating.");
        }

        // Execute atomic account creation and linkage
        $credentialTarget = $request->input('credential_target', 'both'); // 'both', 'parent_only', 'student_only'
        $isResend = (bool) $request->boolean('is_resend');
        $forceStudentReset = (bool) $request->boolean('force_student_reset');

        $studentPassword = null;
        $parentPassword = null;
        $studentUser = null;
        $parentUser = null;
        $isParentNew = false;
        $parentAlreadyActive = false;

        try {
            DB::transaction(function () use (
                $student,
                $parent,
                $parentEmail,
                $validated,
                $credentialTarget,
                $isResend,
                $forceStudentReset,
                &$studentUser,
                &$studentPassword,
                &$parentUser,
                &$parentPassword,
                &$isParentNew,
                &$parentAlreadyActive
            ) {
                // 1. Provision / Update Student User Account
                $studentUser = $student->user;
                $studentAlreadyLoggedIn = $studentUser && $studentUser->hasLoggedInFirstTime();

                if ($credentialTarget === 'parent_only') {
                    // Target is strictly parent: keep student account completely untouched!
                    $studentPassword = null;
                } elseif ($credentialTarget !== 'student_only' && $isResend && $studentAlreadyLoggedIn && !$forceStudentReset) {
                    // Resend operation and student already has active personal password: PRESERVE!
                    $studentPassword = null;
                } else {
                    // Initial activation, student never logged in, or explicit student password reset:
                    $studentPassword = PasswordGeneratorService::generate();
                    if ($studentUser) {
                        $studentUser->update([
                            'student_id_number' => $student->student_number,
                            'email' => null,
                            'password' => Hash::make($studentPassword),
                            'must_change_password' => true,
                            'is_active' => true,
                        ]);
                    } else {
                        $studentUser = User::updateOrCreate(
                            ['student_id_number' => $student->student_number],
                            [
                                'name' => $student->full_name,
                                'first_name' => $student->first_name,
                                'last_name' => $student->last_name,
                                'role' => 'student',
                                'email' => null,
                                'password' => Hash::make($studentPassword),
                                'must_change_password' => true,
                                'is_active' => true,
                            ]
                        );
                        $student->user_id = $studentUser->id;
                    }
                }

                // 2. Provision / Update Parent User Account
                if ($credentialTarget === 'student_only') {
                    // Target is strictly student: keep parent account completely untouched!
                    $parentUser = $parent->user ?: User::where('email', $parentEmail)->first();
                    $parentPassword = null;
                    $parentAlreadyActive = $parentUser && $parentUser->hasLoggedInFirstTime();
                } else {
                    if ($parent->user) {
                        $parentUser = $parent->user;
                        if ($parentUser->hasLoggedInFirstTime() && $isResend) {
                            // Parent already activated and logged in: do NOT overwrite password!
                            $parentAlreadyActive = true;
                            $isParentNew = false;
                            $parentPassword = null;
                        } else {
                            // Parent never logged in or initial activation: generate fresh temporary password
                            $parentPassword = PasswordGeneratorService::generate();
                            $parentUser->update([
                                'password' => Hash::make($parentPassword),
                                'must_change_password' => true,
                                'is_active' => true,
                            ]);
                            $isParentNew = true;
                        }
                    } else {
                        $existingUser = User::where('email', $parentEmail)->first();
                        if ($existingUser) {
                            $parentUser = $existingUser;
                            $parent->user_id = $parentUser->id;
                            $parent->save();
                            if ($parentUser->hasLoggedInFirstTime() && $isResend) {
                                $parentAlreadyActive = true;
                                $isParentNew = false;
                                $parentPassword = null;
                            } else {
                                $parentPassword = PasswordGeneratorService::generate();
                                $parentUser->update([
                                    'password' => Hash::make($parentPassword),
                                    'must_change_password' => true,
                                    'is_active' => true,
                                ]);
                                $isParentNew = true;
                            }
                        } else {
                            $parentPassword = PasswordGeneratorService::generate();
                            $parentUser = User::create([
                                'name' => $parent->full_name,
                                'first_name' => $parent->first_name,
                                'last_name' => $parent->last_name,
                                'email' => $parentEmail,
                                'role' => 'parent',
                                'phone' => $parent->phone,
                                'password' => Hash::make($parentPassword),
                                'must_change_password' => true,
                                'is_active' => true,
                            ]);
                            $parent->user_id = $parentUser->id;
                            $parent->save();
                            $isParentNew = true;
                        }
                    }
                }

                // 3. Link student and parent
                $parent->students()->syncWithoutDetaching([
                    $student->id => ['relationship' => $validated['relationship']]
                ]);

                // 4. Stamp activation, transition student + active enrollment to 'enrolled', and sync pointer
                $student->markAsEnrolled(null, false, true);
            });

            // Automatically assess institutional fees upon enrollment activation
            try {
                app(\App\Services\Billing\FeeAssessmentService::class)->assessStudent($student);
            } catch (\Throwable $fe) {
                Log::warning("Fee assessment during dual activation failed for student {$student->id}: " . $fe->getMessage());
            }
        } catch (\Throwable $e) {
            Log::error("Dual account activation failed for student {$student->id}: " . $e->getMessage(), ['exception' => $e]);
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => "Database error during activation: " . $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', "Database error during activation: " . $e->getMessage());
        }

        // 5. Post-Commit: Dispatch Credentials Email to Parent's Gmail
        try {
            if ($parentAlreadyActive && empty($studentPassword)) {
                // Both parent AND student are already active (or parent_only target when parent is active):
                // Send ParentAccountAlreadyActiveMail with 60-min password reset link
                $rawToken = \Illuminate\Support\Str::random(64);
                \Illuminate\Support\Facades\DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $parentUser->email],
                    [
                        'token'      => Hash::make($rawToken),
                        'created_at' => now(),
                    ]
                );
                $resetUrl = route('password.reset', [
                    'token' => $rawToken,
                    'email' => $parentUser->email,
                ]);

                Mail::to($parentEmail)->send(new ParentAccountAlreadyActiveMail(
                    $parentUser,
                    $resetUrl,
                    $student,
                    $parent
                ));
            } else {
                // Either student received new temp password, or parent received new temp password, or initial activation:
                Mail::to($parentEmail)->send(new DualAccountActivationMail(
                    $student,
                    $studentUser ?: ($student->user ?? new User(['name' => $student->full_name, 'student_id_number' => $student->student_number])),
                    $studentPassword,
                    $parent,
                    $parentUser ?: ($parent->user ?? new User(['name' => $parent->full_name, 'email' => $parentEmail])),
                    $parentPassword,
                    $isParentNew
                ));
            }
        } catch (\Throwable $e) {
            Log::warning("Credentials email could not be sent to {$parentEmail}: " . $e->getMessage());
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'warning' => "Portal accounts were updated, but the email delivery to {$parentEmail} encountered an error: " . $e->getMessage()
                ]);
            }
            return redirect()->back()->with('warning', "Portal accounts were updated, but the email delivery to {$parentEmail} encountered an error: " . $e->getMessage());
        }

        $auditAction = $parentAlreadyActive
            ? 'CREDENTIALS_RESENT_RECOVERY_LINK'
            : ($isResend ? 'CREDENTIALS_RESENT_TEMP_PASSWORD' : 'REGISTRATION_ACTIVATED_DUAL');

        $auditDesc = $parentAlreadyActive
            ? "Admin dispatched active account recovery link for Student {$student->full_name} and Parent {$parent->full_name} ({$parentEmail})."
            : ($isResend
                ? "Admin resent fresh temporary credentials for Student {$student->full_name} ({$student->student_number}) and Parent {$parent->full_name} ({$parentEmail})."
                : "Admin activated accounts for Student {$student->full_name} ({$student->student_number}) and Parent {$parent->full_name} ({$parentEmail}).");

        AuditLogger::log($auditAction, $auditDesc, [
            'student_id'   => $student->id,
            'parent_id'    => $parent->id,
            'parent_email' => $parentEmail,
            'relationship' => $validated['relationship'],
        ]);

        $successMsg = $parentAlreadyActive
            ? "Parent account is already active! An email containing their login username and a secure password reset link has been emailed to {$parentEmail}."
            : ($isResend
                ? "Fresh temporary credentials generated and emailed to {$parentEmail}. The parent can now log in and activate their account."
                : "Accounts activated! Dual login credentials for {$student->full_name} and {$parent->full_name} have been emailed to {$parentEmail}.");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return redirect()->back()->with('success', $successMsg);
    }

    /**
     * Batch activate multiple selected students using their detected SIS parent/guardian info.
     */
    public function bulkActivateDualCredentials(Request $request)
    {
        $validated = $request->validate([
            'student_ids'   => 'required|array',
            'student_ids.*' => 'exists:students,id',
        ]);

        $students = Student::with(['user', 'parents.user'])->whereIn('id', $validated['student_ids'])->get();
        $successCount = 0;
        $skippedCount = 0;

        foreach ($students as $student) {
            if ($student->isPastData()) {
                $skippedCount++;
                continue;
            }

            $primaryParent = $student->parents->first();
            $parentEmail = ($primaryParent && !empty($primaryParent->email))
                ? trim($primaryParent->email)
                : trim($student->sis_guardian_email);

            if (empty($parentEmail) || !filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
                $skippedCount++;
                continue;
            }

            try {
                // Find or use parent
                $parent = $primaryParent ?: ParentRecord::with('user')->where('email', $parentEmail)->first();
                if (!$parent) {
                    $parentName = $student->sis_guardian_name ?: 'Parent Guardian';
                    $parts = explode(' ', $parentName, 2);
                    $parent = ParentRecord::create([
                        'first_name' => $parts[0] ?? 'Parent',
                        'last_name'  => $parts[1] ?? 'Guardian',
                        'email'      => $parentEmail,
                        'phone'      => $student->sis_guardian_phone,
                    ]);
                    $parent->setRelation('user', null);
                }

                $studentPassword = PasswordGeneratorService::generate();
                $parentPassword = null;
                $isParentNew = false;
                $studentUser = null;
                $parentUser = null;

                DB::transaction(function () use (
                    $student,
                    $parent,
                    $primaryParent,
                    $parentEmail,
                    $studentPassword,
                    &$studentUser,
                    &$parentUser,
                    &$parentPassword,
                    &$isParentNew
                ) {
                    // Student user
                    if ($student->user && $student->user->hasLoggedInFirstTime()) {
                        // Student account is already active and logged in: preserve personal password!
                        $studentUser = $student->user;
                        $studentPassword = null;
                    } elseif ($student->user) {
                        $studentUser = $student->user;
                        $studentUser->update([
                            'student_id_number' => $student->student_number,
                            'email' => null,
                            'password' => Hash::make($studentPassword),
                            'must_change_password' => true,
                            'is_active' => true,
                        ]);
                    } else {
                        $studentUser = User::updateOrCreate(
                            ['student_id_number' => $student->student_number],
                            [
                                'name' => $student->full_name,
                                'first_name' => $student->first_name,
                                'last_name' => $student->last_name,
                                'role' => 'student',
                                'email' => null,
                                'password' => Hash::make($studentPassword),
                                'must_change_password' => true,
                                'is_active' => true,
                            ]
                        );
                        $student->user_id = $studentUser->id;
                    }

                    // Parent user
                    if ($parent->user) {
                        $parentUser = $parent->user;
                        if ($parentUser->hasNeverLoggedIn()) {
                            $parentPassword = PasswordGeneratorService::generate();
                            $parentUser->update([
                                'password' => Hash::make($parentPassword),
                                'must_change_password' => true,
                                'is_active' => true,
                            ]);
                            $isParentNew = true;
                        } else {
                            $isParentNew = false;
                        }
                    } else {
                        $existingUser = User::where('email', $parentEmail)->first();
                        if ($existingUser) {
                            $parentUser = $existingUser;
                            $parent->user_id = $parentUser->id;
                            $parent->save();
                            if ($parentUser->hasNeverLoggedIn()) {
                                $parentPassword = PasswordGeneratorService::generate();
                                $parentUser->update([
                                    'password' => Hash::make($parentPassword),
                                    'must_change_password' => true,
                                    'is_active' => true,
                                ]);
                                $isParentNew = true;
                            } else {
                                $isParentNew = false;
                            }
                        } else {
                            $parentPassword = PasswordGeneratorService::generate();
                            $parentUser = User::create([
                                'name' => $parent->full_name,
                                'first_name' => $parent->first_name,
                                'last_name' => $parent->last_name,
                                'email' => $parentEmail,
                                'role' => 'parent',
                                'phone' => $parent->phone,
                                'password' => Hash::make($parentPassword),
                                'must_change_password' => true,
                                'is_active' => true,
                            ]);
                            $parent->user_id = $parentUser->id;
                            $parent->save();
                            $isParentNew = true;
                        }
                    }

                    // Link
                    $rel = ($primaryParent && !empty($primaryParent->pivot?->relationship))
                        ? $primaryParent->pivot->relationship
                        : ($student->sis_guardian_relationship ?: 'Guardian');

                    $parent->students()->syncWithoutDetaching([
                        $student->id => ['relationship' => $rel]
                    ]);

                    $student->markAsEnrolled(null, false, true);
                });

                // Assess fees upon enrollment activation
                try {
                    app(\App\Services\Billing\FeeAssessmentService::class)->assessStudent($student);
                } catch (\Throwable $fe) {
                    Log::warning("Fee assessment during bulk activation failed for student {$student->id}: " . $fe->getMessage());
                }

                // Send email
                Mail::to($parentEmail)->send(new DualAccountActivationMail(
                    $student,
                    $studentUser,
                    $studentPassword,
                    $parent,
                    $parentUser,
                    $parentPassword,
                    $isParentNew
                ));

                $successCount++;
            } catch (\Throwable $e) {
                Log::error("Bulk activation failed for student {$student->id}: " . $e->getMessage());
                $skippedCount++;
            }
        }

        AuditLogger::log('REGISTRATION_BULK_ACTIVATED', "Admin bulk activated {$successCount} student and parent accounts.", [
            'success_count' => $successCount,
            'skipped_count' => $skippedCount,
        ]);

        return redirect()->back()->with('success', "Bulk activation complete: {$successCount} student-parent account pairs activated and credentials emailed. ({$skippedCount} skipped due to missing SIS guardian email).");
    }

    /**
     * Quick-link a student to a parent record.
     */
    public function linkStudentParent(Request $request)
    {
        $validated = $request->validate([
            'parent_id'    => 'required|exists:parents,id',
            'student_id'   => 'required|exists:students,id',
            'relationship' => 'required|string|in:Father,Mother,Legal Guardian,Guardian,Other',
        ]);

        $parent = ParentRecord::findOrFail($validated['parent_id']);
        $student = Student::findOrFail($validated['student_id']);

        $parent->students()->syncWithoutDetaching([
            $student->id => ['relationship' => $validated['relationship']]
        ]);

        AuditLogger::log('REGISTRATION_LINK_STUDENT_PARENT', "Admin linked Student {$student->full_name} ({$student->student_number}) to Parent {$parent->full_name}.", [
            'parent_id'    => $parent->id,
            'student_id'   => $student->id,
            'relationship' => $validated['relationship'],
        ]);

        return redirect()->route('admin.registration.index', ['tab' => 'parents'])
            ->with('success', "Successfully linked student {$student->full_name} to parent {$parent->full_name} as {$validated['relationship']}.");
    }

    /**
     * Unlink a student from a parent record.
     */
    public function unlinkStudentParent(Request $request)
    {
        $validated = $request->validate([
            'parent_id'  => 'required|exists:parents,id',
            'student_id' => 'required|exists:students,id',
        ]);

        $parent = ParentRecord::findOrFail($validated['parent_id']);
        $student = Student::findOrFail($validated['student_id']);

        $parent->students()->detach($student->id);

        AuditLogger::log('REGISTRATION_UNLINK_STUDENT_PARENT', "Admin unlinked Student {$student->full_name} from Parent {$parent->full_name}.", [
            'parent_id'  => $parent->id,
            'student_id' => $student->id,
        ]);

        return redirect()->back()->with('success', "Student {$student->full_name} was unlinked from parent {$parent->full_name}.");
    }

    /**
     * Approve and enroll a pending student applicant.
     */
    public function approveEnrollment($studentId)
    {
        $student = Student::findOrFail($studentId);
        $student->markAsEnrolled(null, true, false);

        // Authoritatively assess fees, discount policies, and installment plan upon approval
        try {
            app(\App\Services\Finance\FeeAssessmentManager::class)
                ->reassessStudentFinancials($student, $student->school_year_id);
        } catch (\Throwable $fe) {
            Log::warning("Fee assessment during enrollment approval failed for student {$student->id}: " . $fe->getMessage());
        }

        AuditLogger::log('REGISTRATION_ENROLL_APPROVED', "Admin approved and enrolled student {$student->full_name} ({$student->student_number}).", [
            'student_id'     => $student->id,
            'student_number' => $student->student_number,
        ]);

        return redirect()->back()->with('success', "Student {$student->full_name} has been officially approved and enrolled.");
    }
}
