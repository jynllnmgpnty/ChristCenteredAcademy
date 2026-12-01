<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\SanitizesFormInput;
use App\Models\ParentRecord;
use App\Models\Student;
use App\Models\User;
use App\Mail\DualAccountActivationMail;
use App\Mail\ParentAccountAlreadyActiveMail;
use App\Mail\AccountCredentialsMail;
use App\Services\PasswordGeneratorService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ParentController extends Controller
{
    use SanitizesFormInput;

    public function index(Request $request)
    {
        return redirect()->route('admin.registration.index', array_merge(['tab' => 'parents'], $request->query()));
    }

    public function create()
    {
        $students = Student::orderBy('last_name')->get();
        return view('admin.parents.create', compact('students'));
    }

    public function store(Request $request)
    {
        $this->sanitizeCommonInputs($request, [], ['phone']);

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'occupation' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'exists:students,id',
            'relationships' => 'nullable|array',
        ]);

        $plainPassword = null;
        if (!empty($validated['email'])) {
            $plainPassword = \App\Services\PasswordGeneratorService::generate();
            $user = \App\Models\User::firstOrCreate(
                ['email' => $validated['email']],
                [
                    'name' => $validated['first_name'] . ' ' . $validated['last_name'],
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'role' => 'parent',
                    'phone' => $validated['phone'] ?? null,
                    'password' => \Illuminate\Support\Facades\Hash::make($plainPassword),
                    'must_change_password' => true,
                    'is_active' => true,
                ]
            );
            $validated['user_id'] = $user->id;
        }

        $parentData = \Illuminate\Support\Arr::except($validated, ['student_ids', 'relationships']);
        $parent = ParentRecord::create($parentData);

        if (!empty($validated['student_ids'])) {
            $syncData = [];
            foreach ($validated['student_ids'] as $idx => $studentId) {
                if (empty($studentId)) continue;
                $syncData[$studentId] = [
                    'relationship' => $validated['relationships'][$studentId] ?? ($validated['relationships'][$idx] ?? 'Guardian')
                ];
            }
            $parent->students()->sync($syncData);
        }

        if (!empty($validated['email']) && isset($user) && $plainPassword) {
            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(
                    new \App\Mail\AccountCredentialsMail($user, $plainPassword)
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Could not email parent credentials to {$user->email}: " . $e->getMessage());
            }

            return redirect()->route('admin.parents.index')->with(
                'success',
                "Parent account created successfully. A temporary password has been generated and sent to their registered email ({$user->email})."
            );
        }

        return redirect()->route('admin.parents.index')->with('success', 'Parent record created successfully.');
    }

    public function show($id)
    {
        $parent = ParentRecord::with('students.schoolYear')->findOrFail($id);
        return view('admin.parents.show', compact('parent'));
    }

    public function edit($id)
    {
        $parent = ParentRecord::with('students')->findOrFail($id);
        $students = Student::orderBy('last_name')->get();
        return view('admin.parents.edit', compact('parent', 'students'));
    }

    public function update(Request $request, $id)
    {
        $parent = ParentRecord::findOrFail($id);

        $this->sanitizeCommonInputs($request, [], ['phone']);

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'occupation' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'exists:students,id',
            'relationships' => 'nullable|array',
        ]);

        $parentData = \Illuminate\Support\Arr::except($validated, ['student_ids', 'relationships']);
        $parent->update($parentData);

        $syncData = [];
        if (!empty($validated['student_ids'])) {
            foreach ($validated['student_ids'] as $idx => $studentId) {
                if (empty($studentId)) continue;
                $syncData[$studentId] = [
                    'relationship' => $validated['relationships'][$studentId] ?? ($validated['relationships'][$idx] ?? 'Guardian')
                ];
            }
        }
        $parent->students()->sync($syncData);

        return redirect()->route('admin.parents.index')->with('success', 'Parent record updated successfully.');
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!$user || !$user->isAdmin() || (!$user->isSuperAdmin() && !$user->hasAdminPermission('students'))) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Unauthorized. Only administrators with student/parent management permissions can delete parent records.',
                ], 403);
            }
            abort(403, 'Unauthorized. Only administrators with student/parent management permissions can delete parent records.');
        }

        $parent = ParentRecord::findOrFail($id);
        $name = $parent->full_name;
        $linkedUserEmail = $parent->user?->email;
        $linkedUserId = $parent->user_id;
        $detachedStudentsCount = $parent->students()->count();

        \Illuminate\Support\Facades\DB::transaction(function () use ($parent) {
            $parent->students()->detach();

            if ($parent->user) {
                $parent->user->forceDelete();
            }

            $parent->delete();
        });

        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log(
                'DELETE_PARENT',
                "Admin {$user->name} ({$user->email}) deleted parent record for {$name} (ID: {$id}, Unlinked students: {$detachedStudentsCount}).",
                [
                    'parent_id'               => $id,
                    'parent_name'             => $name,
                    'linked_user_id'          => $linkedUserId,
                    'linked_user_email'       => $linkedUserEmail,
                    'detached_students_count' => $detachedStudentsCount,
                    'deleted_by'              => $user->email,
                    'deleted_at'              => now()->toDateTimeString(),
                ]
            );
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Parent record for {$name} has been deleted successfully.",
                'parent_id' => $id,
            ]);
        }

        $redirectTo = $request->input('redirect_to');
        if ($redirectTo && \Illuminate\Support\Facades\Route::has($redirectTo)) {
            return redirect()->route($redirectTo)->with('success', "Parent record for {$name} has been deleted successfully.");
        }

        return redirect()->route('admin.registration.index', ['tab' => 'parents'])
            ->with('success', "Parent record for {$name} has been deleted successfully.");
    }

    /**
     * Resend portal credentials to a parent account.
     */
    public function resendCredentials(Request $request, $id)
    {
        $parent = ParentRecord::with(['user', 'students.user'])->findOrFail($id);

        if (empty($parent->email) || !filter_var($parent->email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', "Cannot resend credentials: Parent {$parent->full_name} does not have a valid email address.");
        }

        $user = $parent->user ?: \App\Models\User::where('email', $parent->email)->first();
        $isParentAlreadyActive = $user && $user->hasLoggedInFirstTime();

        $linkedStudent = $parent->students->first();

        try {
            if ($isParentAlreadyActive) {
                // Branch B: Parent has already logged in. Do NOT overwrite established password!
                $rawToken = \Illuminate\Support\Str::random(64);
                \Illuminate\Support\Facades\DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $user->email],
                    [
                        'token'      => \Illuminate\Support\Facades\Hash::make($rawToken),
                        'created_at' => now(),
                    ]
                );
                $resetUrl = route('password.reset', [
                    'token' => $rawToken,
                    'email' => $user->email,
                ]);

                \Illuminate\Support\Facades\Mail::to($parent->email)->send(
                    new \App\Mail\ParentAccountAlreadyActiveMail(
                        $user,
                        $resetUrl,
                        $linkedStudent,
                        $parent
                    )
                );

                if (class_exists(\App\Services\AuditLogger::class)) {
                    \App\Services\AuditLogger::log(
                        'PARENT_RESET_LINK_SENT',
                        "Sent account reminder and password reset link to Parent {$parent->full_name} ({$parent->email}).",
                        ['parent_id' => $parent->id, 'email' => $parent->email]
                    );
                }

                return redirect()->back()->with('success', "Parent account is already active. Account reminder and password reset link sent to {$parent->email}.");
            }

            // Branch A: Parent has NEVER logged in (or brand new). Generate fresh temporary credentials.
            $plainPassword = \App\Services\PasswordGeneratorService::generate();

            if ($user) {
                $user->update([
                    'password' => \Illuminate\Support\Facades\Hash::make($plainPassword),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
            } else {
                $user = \App\Models\User::create([
                    'name' => $parent->full_name,
                    'first_name' => $parent->first_name,
                    'last_name' => $parent->last_name,
                    'email' => $parent->email,
                    'role' => 'parent',
                    'phone' => $parent->phone,
                    'password' => \Illuminate\Support\Facades\Hash::make($plainPassword),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
            }

            if ($parent->user_id !== $user->id) {
                $parent->user_id = $user->id;
                $parent->save();
            }

            if ($linkedStudent) {
                $studentUser = $linkedStudent->user;
                $studentAlreadyActive = $studentUser && $studentUser->hasLoggedInFirstTime();

                if ($studentAlreadyActive) {
                    // Linked student account is already active: do NOT overwrite their personal password!
                    $studentPassword = null;
                } else {
                    $studentPassword = \App\Services\PasswordGeneratorService::generate();
                    if ($studentUser) {
                        $studentUser->update([
                            'password' => \Illuminate\Support\Facades\Hash::make($studentPassword),
                            'must_change_password' => true,
                            'is_active' => true,
                        ]);
                    } else {
                        $studentUser = \App\Models\User::create([
                            'name' => $linkedStudent->full_name,
                            'first_name' => $linkedStudent->first_name,
                            'last_name' => $linkedStudent->last_name,
                            'student_id_number' => $linkedStudent->student_number,
                            'role' => 'student',
                            'email' => null,
                            'password' => \Illuminate\Support\Facades\Hash::make($studentPassword),
                            'must_change_password' => true,
                            'is_active' => true,
                        ]);
                        $linkedStudent->user_id = $studentUser->id;
                    }
                }
                $linkedStudent->credentials_sent_at = now();
                $linkedStudent->save();

                \Illuminate\Support\Facades\Mail::to($parent->email)->send(
                    new \App\Mail\DualAccountActivationMail(
                        $linkedStudent,
                        $studentUser,
                        $studentPassword,
                        $parent,
                        $user,
                        $plainPassword,
                        true
                    )
                );
            } else {
                \Illuminate\Support\Facades\Mail::to($parent->email)->send(
                    new \App\Mail\AccountCredentialsMail($user, $plainPassword, $parent->full_name)
                );
            }

            if (class_exists(\App\Services\AuditLogger::class)) {
                \App\Services\AuditLogger::log(
                    'PARENT_CREDENTIALS_RESENT',
                    "Resent temporary login credentials to Parent {$parent->full_name} ({$parent->email}).",
                    ['parent_id' => $parent->id, 'email' => $parent->email]
                );
            }

            return redirect()->back()->with('success', "Login credentials successfully resent to {$parent->email}.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Failed to resend credentials to {$parent->email}: " . $e->getMessage());
            return redirect()->back()->with('error', "Could not send credentials email: " . $e->getMessage());
        }
    }

    /**
     * Bulk resend portal credentials or password recovery links to selected parents.
     */
    public function bulkResendCredentials(Request $request)
    {
        $parentIds = $request->input('parent_ids', []);
        if (is_string($parentIds)) {
            $parentIds = array_filter(explode(',', $parentIds));
        }

        if (empty($parentIds) || !is_array($parentIds)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Please select at least one parent.'], 422);
            }
            return redirect()->back()->with('error', 'Please select at least one parent.');
        }

        $actionType = $request->input('action_type', 'smart'); // 'smart', 'resend', 'reset_link'
        $parents = ParentRecord::with(['user', 'students.user'])->whereIn('id', $parentIds)->get();

        $resentCount = 0;
        $resetLinkCount = 0;
        $skippedCount = 0;

        foreach ($parents as $parent) {
            if (empty($parent->email) || !filter_var($parent->email, FILTER_VALIDATE_EMAIL)) {
                $skippedCount++;
                continue;
            }

            $user = $parent->user ?: User::where('email', $parent->email)->first();
            $isParentAlreadyActive = $user && $user->hasLoggedInFirstTime();

            if ($actionType === 'resend' && $isParentAlreadyActive) {
                // Targeted resend: skip already-active parents so their passwords are never overwritten
                $skippedCount++;
                continue;
            }

            if ($actionType === 'reset_link' && !$isParentAlreadyActive) {
                // Targeted reset link: skip unlogged parents who need initial credentials
                $skippedCount++;
                continue;
            }

            $linkedStudent = $parent->students->first();

            try {
                if ($isParentAlreadyActive) {
                    // Send 60-min password reset link
                    $rawToken = Str::random(64);
                    DB::table('password_reset_tokens')->updateOrInsert(
                        ['email' => $user->email],
                        [
                            'token'      => Hash::make($rawToken),
                            'created_at' => now(),
                        ]
                    );
                    $resetUrl = route('password.reset', [
                        'token' => $rawToken,
                        'email' => $user->email,
                    ]);

                    Mail::to($parent->email)->send(
                        new ParentAccountAlreadyActiveMail(
                            $user,
                            $resetUrl,
                            $linkedStudent,
                            $parent
                        )
                    );
                    $resetLinkCount++;
                } else {
                    // Generate fresh temporary credentials
                    $plainPassword = PasswordGeneratorService::generate();
                    if ($user) {
                        $user->update([
                            'password' => Hash::make($plainPassword),
                            'must_change_password' => true,
                            'is_active' => true,
                        ]);
                    } else {
                        $user = User::create([
                            'name' => $parent->full_name,
                            'first_name' => $parent->first_name,
                            'last_name' => $parent->last_name,
                            'email' => $parent->email,
                            'role' => 'parent',
                            'phone' => $parent->phone,
                            'password' => Hash::make($plainPassword),
                            'must_change_password' => true,
                            'is_active' => true,
                        ]);
                    }

                    if ($parent->user_id !== $user->id) {
                        $parent->user_id = $user->id;
                        $parent->save();
                    }

                    if ($linkedStudent) {
                        $studentUser = $linkedStudent->user;
                        $studentAlreadyActive = $studentUser && $studentUser->hasLoggedInFirstTime();
                        $studentPassword = null;

                        if (!$studentAlreadyActive) {
                            $studentPassword = PasswordGeneratorService::generate();
                            if ($studentUser) {
                                $studentUser->update([
                                    'password' => Hash::make($studentPassword),
                                    'must_change_password' => true,
                                    'is_active' => true,
                                ]);
                            } else {
                                $studentUser = User::create([
                                    'name' => $linkedStudent->full_name,
                                    'first_name' => $linkedStudent->first_name,
                                    'last_name' => $linkedStudent->last_name,
                                    'student_id_number' => $linkedStudent->student_number,
                                    'role' => 'student',
                                    'email' => null,
                                    'password' => Hash::make($studentPassword),
                                    'must_change_password' => true,
                                    'is_active' => true,
                                ]);
                                $linkedStudent->user_id = $studentUser->id;
                            }
                        }

                        $linkedStudent->credentials_sent_at = now();
                        $linkedStudent->save();

                        Mail::to($parent->email)->send(
                            new DualAccountActivationMail(
                                $linkedStudent,
                                $studentUser ?: ($linkedStudent->user ?? new User()),
                                $studentPassword,
                                $parent,
                                $user,
                                $plainPassword,
                                true
                            )
                        );
                    } else {
                        Mail::to($parent->email)->send(
                            new AccountCredentialsMail($user, $plainPassword, $parent->full_name)
                        );
                    }

                    $resentCount++;
                }
            } catch (\Throwable $e) {
                Log::error("Bulk resend credentials failed for parent {$parent->id}: " . $e->getMessage());
            }
        }

        $totalDispatched = $resentCount + $resetLinkCount;
        $message = "Processed credentials dispatch for {$totalDispatched} parent(s): {$resentCount} temporary login credentials issued, {$resetLinkCount} password reset links sent.";
        if ($skippedCount > 0) {
            $message .= " ({$skippedCount} skipped due to invalid email or status mismatch).";
        }

        if (class_exists(AuditLogger::class) && $totalDispatched > 0) {
            AuditLogger::log(
                'BULK_PARENT_CREDENTIALS_DISPATCH',
                "Bulk credentials dispatch executed for {$totalDispatched} parents ({$resentCount} temp passes, {$resetLinkCount} reset links).",
                ['resent_count' => $resentCount, 'reset_link_count' => $resetLinkCount, 'skipped_count' => $skippedCount]
            );
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'resent_count' => $resentCount,
                'reset_link_count' => $resetLinkCount,
                'skipped_count' => $skippedCount,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }
}
