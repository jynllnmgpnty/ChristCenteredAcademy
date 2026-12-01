<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $query = User::whereIn('role', ['teacher', 'admin']);
        
        if ($request->has('role') && in_array($request->role, ['teacher', 'admin'])) {
            $query->where('role', $request->role);
        }

        if ($request->filled('admin_role')) {
            $query->where('admin_role', $request->admin_role);
        }

        $staff = $query->latest()->paginate(15);
        $adminRoleTitles = User::ADMIN_ROLE_TITLES;

        return view('admin.staff.index', compact('staff', 'adminRoleTitles'));
    }

    public function create()
    {
        $adminRoleTitles = User::ADMIN_ROLE_TITLES;
        $adminModuleDefinitions = User::ADMIN_MODULE_DEFINITIONS;
        $adminModuleGroups = User::ADMIN_MODULE_GROUPS;
        $adminRolePresets = User::ADMIN_ROLE_PRESETS;

        return view('admin.staff.create', compact('adminRoleTitles', 'adminModuleDefinitions', 'adminModuleGroups', 'adminRolePresets'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:50',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:admin,teacher',
            'admin_role' => 'nullable|string|max:100',
            'admin_permissions' => 'nullable|array',
            'admin_permissions.*' => 'string|in:' . implode(',', array_keys(User::ADMIN_MODULE_DEFINITIONS)),
            'password' => 'nullable|string|min:8',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'avatar_base64' => 'nullable|string',
        ]);

        // Security check: Only Super Admins can create administrative accounts
        if ($validated['role'] === 'admin' && !auth()->user()->isSuperAdmin()) {
            return back()->withInput()->with('error', 'Only Super Administrators can create administrative staff accounts.');
        }

        $avatarPath = null;
        if ($request->filled('avatar_base64')) {
            $avatarPath = $this->storeBase64Avatar($request->input('avatar_base64'));
        }
        if (!$avatarPath && $request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }

        $adminRole = null;
        $adminPermissions = null;

        if ($validated['role'] === 'admin') {
            $adminRole = !empty($validated['admin_role']) ? trim($validated['admin_role']) : User::ADMIN_ROLE_SECRETARY;

            $presetKey = match(strtolower(trim($adminRole))) {
                'super_admin', 'super administrator' => User::ADMIN_ROLE_SUPER_ADMIN,
                'secretary', 'school secretary' => User::ADMIN_ROLE_SECRETARY,
                'finance_officer', 'finance officer / cashier', 'finance officer' => User::ADMIN_ROLE_FINANCE,
                'registrar' => User::ADMIN_ROLE_REGISTRAR,
                default => $adminRole,
            };

            if ($presetKey === User::ADMIN_ROLE_SUPER_ADMIN) {
                $adminPermissions = ['*'];
            } else {
                // If custom permissions submitted, use them; otherwise use preset defaults
                $submittedPermissions = $request->input('admin_permissions');
                if (is_array($submittedPermissions)) {
                    $adminPermissions = array_values($submittedPermissions);
                } else {
                    $adminPermissions = User::ADMIN_ROLE_PRESETS[$presetKey] ?? [];
                }
            }
        } else {
            $adminRole = !empty($validated['admin_role']) ? trim($validated['admin_role']) : null;
        }

        // Compute middle initial and composite display name
        $middleName = !empty($validated['middle_name']) ? trim($validated['middle_name']) : null;
        $middleInitial = '';
        if ($middleName) {
            $cleaned = trim(rtrim($middleName, '.'));
            $middleInitial = $cleaned !== '' ? ' ' . strtoupper(substr($cleaned, 0, 1)) . '.' : '';
        }
        $fullName = trim($validated['first_name'] . $middleInitial . ' ' . $validated['last_name']);

        // Automatic strong temporary password generation
        $plainPassword = !empty($request->input('password')) ? $request->input('password') : \App\Services\PasswordGeneratorService::generate();

        $user = User::create([
            'name' => $fullName,
            'first_name' => $validated['first_name'],
            'middle_name' => $middleName,
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'role' => $validated['role'],
            'admin_role' => $adminRole,
            'admin_permissions' => $adminPermissions,
            'password' => Hash::make($plainPassword),
            'must_change_password' => true,
            'avatar' => $avatarPath,
            'is_active' => true,
        ]);

        // Dispatch credentials via Gmail SMTP without blocking
        try {
            \Illuminate\Support\Facades\Mail::to($user->email)->send(
                new \App\Mail\AccountCredentialsMail($user, $plainPassword)
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Could not email credentials to {$user->email}: " . $e->getMessage());
        }

        $roleTitle = $adminRole ? (User::ADMIN_ROLE_TITLES[$adminRole] ?? 'Administrator') : 'Teacher';
        return redirect()->route('admin.staff.index')->with(
            'success',
            "Account created successfully. A temporary password has been generated and sent to the user's registered email ({$user->email})."
        );
    }

    public function edit(User $staff)
    {
        if (!in_array($staff->role, ['teacher', 'admin'])) {
            abort(404);
        }

        $adminRoleTitles = User::ADMIN_ROLE_TITLES;
        $adminModuleDefinitions = User::ADMIN_MODULE_DEFINITIONS;
        $adminModuleGroups = User::ADMIN_MODULE_GROUPS;
        $adminRolePresets = User::ADMIN_ROLE_PRESETS;
        $currentPermissions = $staff->getEffectiveAdminPermissions();

        return view('admin.staff.edit', compact(
            'staff',
            'adminRoleTitles',
            'adminModuleDefinitions',
            'adminModuleGroups',
            'adminRolePresets',
            'currentPermissions'
        ));
    }

    public function update(Request $request, User $staff)
    {
        if (!in_array($staff->role, ['teacher', 'admin'])) {
            abort(404);
        }

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:50',
            'last_name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($staff->id)],
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:admin,teacher',
            'admin_role' => 'nullable|string|max:100',
            'admin_permissions' => 'nullable|array',
            'admin_permissions.*' => 'string|in:' . implode(',', array_keys(User::ADMIN_MODULE_DEFINITIONS)),
            'password' => 'nullable|string|min:8',
            'is_active' => 'boolean',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'avatar_base64' => 'nullable|string',
            'remove_avatar' => 'nullable|boolean',
        ]);

        // Security check: Only Super Admins can alter roles or permissions
        if (($staff->role === 'admin' || $validated['role'] === 'admin') && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Only Super Administrators can modify administrative permissions.');
        }

        // Master account protection
        $isMasterAdmin = ($staff->email === 'admin@ccalipacity.edu.ph');

        // Compute middle initial and composite display name
        $middleName = !empty($validated['middle_name']) ? trim($validated['middle_name']) : null;
        $middleInitial = '';
        if ($middleName) {
            $cleaned = trim(rtrim($middleName, '.'));
            $middleInitial = $cleaned !== '' ? ' ' . strtoupper(substr($cleaned, 0, 1)) . '.' : '';
        }
        $fullName = trim($validated['first_name'] . $middleInitial . ' ' . $validated['last_name']);

        $updates = [
            'name' => $fullName,
            'first_name' => $validated['first_name'],
            'middle_name' => $middleName,
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'role' => $isMasterAdmin ? 'admin' : $validated['role'],
            'is_active' => $isMasterAdmin ? true : $request->has('is_active'),
        ];

        if ($updates['role'] === 'admin') {
            if ($isMasterAdmin) {
                $updates['admin_role'] = User::ADMIN_ROLE_SUPER_ADMIN;
                $updates['admin_permissions'] = ['*'];
            } else {
                $updates['admin_role'] = !empty($validated['admin_role']) ? trim($validated['admin_role']) : ($staff->admin_role ?? User::ADMIN_ROLE_SECRETARY);
                if ($updates['admin_role'] === User::ADMIN_ROLE_SUPER_ADMIN || strtolower($updates['admin_role']) === 'super administrator') {
                    $updates['admin_permissions'] = ['*'];
                } else {
                    $updates['admin_permissions'] = array_values($request->input('admin_permissions', []));
                }
            }
        } else {
            $updates['admin_role'] = !empty($validated['admin_role']) ? trim($validated['admin_role']) : null;
            $updates['admin_permissions'] = null;
        }

        if ($request->filled('avatar_base64')) {
            if ($staff->avatar && !str_starts_with($staff->avatar, 'http')) {
                Storage::disk('public')->delete($staff->avatar);
            }
            $updates['avatar'] = $this->storeBase64Avatar($request->input('avatar_base64'));
        } elseif ($request->hasFile('avatar')) {
            if ($staff->avatar && !str_starts_with($staff->avatar, 'http')) {
                Storage::disk('public')->delete($staff->avatar);
            }
            $updates['avatar'] = $request->file('avatar')->store('avatars', 'public');
        } elseif ($request->boolean('remove_avatar')) {
            if ($staff->avatar && !str_starts_with($staff->avatar, 'http')) {
                Storage::disk('public')->delete($staff->avatar);
            }
            $updates['avatar'] = null;
        }

        if (!empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $staff->update($updates);

        return redirect()->route('admin.staff.index')->with('success', "Staff details and permissions for {$staff->name} updated successfully.");
    }

    public function destroy(User $staff)
    {
        if (!in_array($staff->role, ['teacher', 'admin'])) {
            abort(404);
        }
        
        // Prevent admin from deleting themselves or the master admin
        if (auth()->id() === $staff->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($staff->email === 'admin@ccalipacity.edu.ph') {
            return back()->with('error', 'The primary Master Administrator account cannot be deactivated.');
        }

        // Soft delete implementation via is_active toggle
        $staff->update(['is_active' => false]);

        return redirect()->route('admin.staff.index')->with('success', 'Staff account has been deactivated successfully.');
    }

    /**
     * Display the official printable ID card for faculty and staff members.
     */
    public function idCard(User $staff)
    {
        if (!in_array($staff->role, ['teacher', 'admin'])) {
            abort(404);
        }

        $roleTitle = $staff->admin_role ? ($staff->admin_role_title ?? 'Administrative Staff') : 'Faculty Member';
        $idNumber = $staff->student_id_number ?: 'FAC-' . str_pad($staff->id, 4, '0', STR_PAD_LEFT);
        $schoolYearName = \App\Models\SchoolYear::where('is_current', true)->value('name') ?? '2026 - 2027';

        return view('id-card.show', [
            'cardType'             => 'faculty',
            'idNumber'             => $idNumber,
            'name'                 => $staff->name,
            'levelOrRole'          => $roleTitle,
            'schoolYear'           => 'SY: ' . $schoolYearName,
            'photoUrl'             => $staff->avatar_url,
            'emergencyContactName' => 'Office of Administration',
            'emergencyContactPhone'=> $staff->phone ?: 'Tel: (043) 404-9927 / 0927-3762172',
            'backUrl'              => route('admin.staff.index'),
            'uploadUrl'            => route('admin.staff.upload-id-photo', $staff),
            'canUpload'            => true,
        ]);
    }

    /**
     * Handle quick AJAX photo upload for staff ID card.
     */
    public function uploadIdPhoto(Request $request, User $staff)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        if ($staff->avatar && !str_starts_with($staff->avatar, 'http')) {
            Storage::disk('public')->delete($staff->avatar);
        }

        $path = $request->file('photo')->store('avatars', 'public');
        $staff->avatar = $path;
        $staff->save();

        return response()->json([
            'success' => true,
            'url'     => asset('storage/' . $path),
        ]);
    }

    /**
     * Delete user account via soft delete (Super Admin only).
     */
    public function deleteUser(Request $request, $id)
    {
        // 1. Role verification: Requester must be a Super Admin
        if (!$request->user() || !$request->user()->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'error'   => 'Unauthorized. Only Super Administrators can delete user accounts.',
            ], 403);
        }

        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'error'   => 'User account not found or already deleted.',
            ], 404);
        }

        // 2. Safety guard: A super admin cannot delete their own account
        if ($request->user()->id === $user->id) {
            return response()->json([
                'success' => false,
                'error'   => 'Safety Guard: You cannot delete your own account.',
            ], 400);
        }

        // 3. Safety guard: Master admin protection
        if ($user->email === 'admin@ccalipacity.edu.ph') {
            return response()->json([
                'success' => false,
                'error'   => 'Safety Guard: The primary Master Administrator account cannot be deleted.',
            ], 400);
        }

        // 4. Safety guard: The last remaining super admin cannot be deleted
        if ($user->isSuperAdmin()) {
            $superAdminCount = User::where('role', 'admin')
                ->where(function ($q) {
                    $q->where('admin_role', User::ADMIN_ROLE_SUPER_ADMIN)
                      ->orWhere('email', 'admin@ccalipacity.edu.ph')
                      ->orWhereNull('admin_role');
                })
                ->count();

            if ($superAdminCount <= 1) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Safety Guard: The last remaining Super Administrator account cannot be deleted.',
                ], 400);
            }
        }

        // 5. Soft delete (sets deleted_at timestamp)
        $user->delete();

        // 6. Audit logging
        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log(
                'DELETE_USER',
                "Super Admin {$request->user()->name} ({$request->user()->email}) soft-deleted user account {$user->name} ({$user->email}, ID: {$user->id}).",
                [
                    'deleted_user_id'    => $user->id,
                    'deleted_user_name'  => $user->name,
                    'deleted_user_email' => $user->email,
                    'deleted_user_role'  => $user->role,
                    'deleted_admin_role' => $user->admin_role,
                    'deleted_at'         => now()->toDateTimeString(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => "User '{$user->name}' was successfully deleted.",
            'user_id' => $user->id,
        ]);
    }

    /**
     * Decode base64 image data and store to avatars directory.
     */
    private function storeBase64Avatar(?string $base64): ?string
    {
        if (empty($base64)) {
            return null;
        }

        try {
            if (str_contains($base64, ';base64,')) {
                $parts = explode(';base64,', $base64);
                $decoded = base64_decode(end($parts));
            } else {
                $decoded = base64_decode($base64);
            }

            if ($decoded !== false && strlen($decoded) > 0) {
                $filename = 'avatars/' . \Illuminate\Support\Str::random(40) . '.jpg';
                Storage::disk('public')->put($filename, $decoded);
                return $filename;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Failed to store base64 avatar: " . $e->getMessage());
        }

        return null;
    }
}
