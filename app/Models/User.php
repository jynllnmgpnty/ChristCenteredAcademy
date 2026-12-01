<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use LaravelWebauthn\WebauthnAuthenticatable;
use NotificationChannels\WebPush\HasPushSubscriptions;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPushSubscriptions, Notifiable, SoftDeletes, WebauthnAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'middle_name',
        'last_name',
        'email',
        'password',
        'phone',
        'role',
        'admin_role',
        'admin_permissions',
        'student_id_number',
        'avatar',
        'is_active',
        'dnd_enabled',
        'last_seen_at',
        'must_change_password',
        'onboarding_started_at',
        'onboarding_dismissed_at',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    public const ADMIN_ROLE_SUPER_ADMIN = 'super_admin';
    public const ADMIN_ROLE_SECRETARY = 'secretary';
    public const ADMIN_ROLE_FINANCE = 'finance_officer';
    public const ADMIN_ROLE_REGISTRAR = 'registrar';
    public const ADMIN_ROLE_CUSTOM = 'custom';

    public const ADMIN_ROLE_TITLES = [
        self::ADMIN_ROLE_SUPER_ADMIN => 'Super Administrator',
        self::ADMIN_ROLE_SECRETARY => 'School Secretary',
        self::ADMIN_ROLE_FINANCE => 'Finance Officer / Cashier',
        self::ADMIN_ROLE_REGISTRAR => 'Registrar',
        self::ADMIN_ROLE_CUSTOM => 'Custom Administrator',
    ];

    public const ADMIN_ROLE_PRESETS = [
        self::ADMIN_ROLE_SUPER_ADMIN => ['*'],
        self::ADMIN_ROLE_SECRETARY => ['finance', 'documents', 'students', 'communication', 'data_export'],
        self::ADMIN_ROLE_FINANCE => ['finance', 'analytics', 'data_export'],
        self::ADMIN_ROLE_REGISTRAR => ['academics', 'students', 'documents', 'data_export'],
        self::ADMIN_ROLE_CUSTOM => [],
    ];

    public const ADMIN_MODULE_DEFINITIONS = [
        'students' => [
            'label' => 'Student Information & SIS',
            'icon' => 'users',
            'description' => 'Student profiles, admission directory, parent linking, Registration Hub, and dual-account activation.',
        ],
        'academics' => [
            'label' => 'Academic Management',
            'icon' => 'graduation-cap',
            'description' => 'Academic years, school calendar, grade levels, curriculum, teaching loads, schedules, rooms, faculty subbing, and SF9 report cards.',
        ],
        'staff' => [
            'label' => 'Faculty & Staff Management',
            'icon' => 'user-check',
            'description' => 'Create and configure faculty/staff accounts, ID cards, designations, and RBAC module permissions.',
        ],
        'finance' => [
            'label' => 'Financial Management',
            'icon' => 'banknote',
            'description' => 'Payment transactions (including Cashier Other Payments), fee structures, billing, Pupil Accounting Files, discounts, and installment policies.',
        ],
        'documents' => [
            'label' => 'Document Requests',
            'icon' => 'file-text',
            'description' => 'Standalone Documents hub: process certificate/SF10 requests, configure document fees & capacity, Cash/GCash/Bank QR channels, and print-gated certificates.',
        ],
        'communication' => [
            'label' => 'Communication & CMS',
            'icon' => 'megaphone',
            'description' => 'User feedback, reminders console, landing page CMS editor, and campus announcements.',
        ],
        'analytics' => [
            'label' => 'Reports & Analytics',
            'icon' => 'pie-chart',
            'description' => 'Analytics dashboard, enrollment history & Rubix ML models, room expansion, sentiment, financial metrics, and Document Predictive Analytics.',
        ],
        'data_export' => [
            'label' => 'Data Export & Archival',
            'icon' => 'download-cloud',
            'description' => 'Export current and historical censuses, grades, payments, schedules, and attendance to CSV, Print & PDF.',
        ],
        'system' => [
            'label' => 'System & Security',
            'icon' => 'shield-check',
            'description' => 'System audit trails, Marjuru chatbot analytics & live handoff, system settings, and backup & disaster recovery.',
        ],
    ];

    public const ADMIN_MODULE_GROUPS = [
        'Academics & School Management' => [
            'icon' => 'graduation-cap',
            'keys' => ['students', 'academics', 'staff'],
        ],
        'Financial Management & Billing' => [
            'icon' => 'banknote',
            'keys' => ['finance'],
        ],
        'Documents' => [
            'icon' => 'file-text',
            'keys' => ['documents'],
        ],
        'Communication & CMS' => [
            'icon' => 'megaphone',
            'keys' => ['communication'],
        ],
        'Reports & Analytics' => [
            'icon' => 'pie-chart',
            'keys' => ['analytics'],
        ],
        'System Oversight & Archival' => [
            'icon' => 'shield-check',
            'keys' => ['data_export', 'system'],
        ],
    ];

    /**
     * Check if user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user is a super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && (
            $this->email === 'admin@ccalipacity.edu.ph' || 
            $this->admin_role === self::ADMIN_ROLE_SUPER_ADMIN ||
            strtolower(trim($this->admin_role ?? '')) === 'super administrator' ||
            empty($this->admin_role)
        );
    }

    /**
     * Check if user is a secretary.
     */
    public function isSecretary(): bool
    {
        return $this->isAdmin() && (
            $this->admin_role === self::ADMIN_ROLE_SECRETARY ||
            strtolower(trim($this->admin_role ?? '')) === 'school secretary'
        );
    }

    /**
     * Check if user is a finance officer.
     */
    public function isFinanceOfficer(): bool
    {
        return $this->isAdmin() && (
            $this->admin_role === self::ADMIN_ROLE_FINANCE ||
            strtolower(trim($this->admin_role ?? '')) === 'finance officer / cashier' ||
            strtolower(trim($this->admin_role ?? '')) === 'finance officer'
        );
    }

    /**
     * Check if user is a registrar.
     */
    public function isRegistrar(): bool
    {
        return $this->isAdmin() && (
            $this->admin_role === self::ADMIN_ROLE_REGISTRAR ||
            strtolower(trim($this->admin_role ?? '')) === 'registrar'
        );
    }

    /**
     * Get the human-readable admin role title.
     */
    public function getAdminRoleTitleAttribute(): string
    {
        if (!empty($this->admin_role)) {
            return self::ADMIN_ROLE_TITLES[$this->admin_role] ?? $this->admin_role;
        }
        if (!$this->isAdmin()) {
            return ucfirst($this->role);
        }
        return 'Administrator';
    }

    /**
     * Check if the user has permission to access a specific admin module.
     */
    public function hasAdminPermission(string $permission): bool
    {
        if (!$this->isAdmin()) {
            return false;
        }

        // Master or Super Admin has unrestricted access to all modules
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Check explicit custom permissions array if assigned
        if (is_array($this->admin_permissions) && !empty($this->admin_permissions)) {
            return in_array('*', $this->admin_permissions, true) 
                || in_array($permission, $this->admin_permissions, true);
        }

        // Fall back to the role preset
        $preset = self::ADMIN_ROLE_PRESETS[$this->admin_role] ?? [];
        return in_array('*', $preset, true) || in_array($permission, $preset, true);
    }

    /**
     * Get effective active permissions as a flat array.
     */
    public function getEffectiveAdminPermissions(): array
    {
        if (!$this->isAdmin()) {
            return [];
        }

        if ($this->isSuperAdmin()) {
            return array_keys(self::ADMIN_MODULE_DEFINITIONS);
        }

        if (is_array($this->admin_permissions) && !empty($this->admin_permissions)) {
            if (in_array('*', $this->admin_permissions, true)) {
                return array_keys(self::ADMIN_MODULE_DEFINITIONS);
            }
            return $this->admin_permissions;
        }

        return self::ADMIN_ROLE_PRESETS[$this->admin_role] ?? [];
    }

    /**
     * Check if user is a teacher.
     */
    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    /**
     * Check if user is a student.
     */
    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    /**
     * Check if user is a parent.
     */
    public function isParent(): bool
    {
        return $this->role === 'parent';
    }

    /**
     * Student profile relationship. Under the permanent-profile model each
     * user has one student identity; year facts live in enrollments.
     */
    public function studentProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Legacy alias for all student rows linked to this user. New data should
     * resolve through studentProfile() and enrollments().
     */
    public function studentProfiles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Parent profile relationship.
     */
    public function parentProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ParentRecord::class);
    }

    /**
     * Subject assignments as teacher.
     */
    public function subjectAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SubjectAssignment::class, 'teacher_id');
    }

    /**
     * Substitute teaching assignments (subbing for another teacher).
     */
    public function substituteAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TeacherSubstitution::class, 'substitute_teacher_id');
    }

    /**
     * Substitution records where this teacher was absent/covered by another.
     */
    public function substitutedLeaves(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TeacherSubstitution::class, 'original_teacher_id');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'admin_permissions' => 'array',
            'dnd_enabled' => 'boolean',
            'must_change_password' => 'boolean',
            'onboarding_started_at' => 'datetime',
            'onboarding_dismissed_at' => 'datetime',
        ];
    }

    /**
     * Check if user has Do Not Disturb (DND) active.
     */
    public function isDnd(): bool
    {
        return (bool) ($this->dnd_enabled ?? false);
    }

    /**
     * Determine if the user is currently online/active.
     *
     * @param int $minutes Activity threshold in minutes (default: 3)
     */
    public function isOnline(int $minutes = 3): bool
    {
        if (!$this->is_active) {
            return false;
        }

        // 1. Fast Cache check
        if (\Illuminate\Support\Facades\Cache::has('user-online-' . $this->id)) {
            return true;
        }

        // 2. Direct column check
        if ($this->last_seen_at && $this->last_seen_at->gte(now()->subMinutes($minutes))) {
            return true;
        }

        // 3. Database session check (if sessions table is used)
        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            try {
                $cutoff = now()->subMinutes($minutes)->timestamp;
                return \Illuminate\Support\Facades\DB::table('sessions')
                    ->where('user_id', $this->id)
                    ->where('last_activity', '>=', $cutoff)
                    ->exists();
            } catch (\Throwable $e) {
                // fall through
            }
        }

        return false;
    }

    /**
     * Get human-readable active/inactive status string.
     */
    public function getActiveStatusAttribute(): string
    {
        return $this->isOnline() ? 'Active' : 'Inactive';
    }

    /**
     * Get user monogram initials (e.g. AR for Ana Reyes).
     */
    public function getInitialsAttribute(): string
    {
        if ($this->first_name && $this->last_name) {
            return strtoupper(substr($this->first_name, 0, 1) . substr($this->last_name, 0, 1));
        }

        $parts = preg_split('/\s+/', trim($this->name));
        if (count($parts) >= 2) {
            // Check if first part is a title (Mr., Ms., Mrs., Dr.)
            if (in_array(strtolower(rtrim($parts[0], '.')), ['mr', 'ms', 'mrs', 'dr', 'prof', 'engr'])) {
                return strtoupper(substr($parts[1] ?? 'T', 0, 1) . substr($parts[2] ?? '', 0, 1));
            }
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }

        return strtoupper(substr($this->name ?: 'U', 0, 2));
    }

    /**
     * Get middle initial with trailing period (e.g. "M.")
     */
    public function getMiddleInitialAttribute(): ?string
    {
        if (empty($this->middle_name)) {
            return null;
        }
        $trimmed = trim(rtrim($this->middle_name, '.'));
        return !empty($trimmed) ? strtoupper(substr($trimmed, 0, 1)) . '.' : null;
    }

    /**
     * Get avatar URL if present.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        $avatar = $this->avatar;

        // If user is a student, fall back to student profile picture if avatar is not set
        if (!$avatar && $this->isStudent()) {
            $avatar = $this->studentProfile?->profile_pic;
        }

        if (!$avatar) {
            return null;
        }

        if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://') || str_starts_with($avatar, '//') || str_starts_with($avatar, 'data:')) {
            return $avatar;
        }

        $cleanPath = ltrim(preg_replace('#^/?(storage/)?#', '', $avatar), '/');

        // Only return URL if the file exists on disk, otherwise fall back to initials
        $exists = Storage::disk('public')->exists($cleanPath)
            || file_exists(public_path('storage/' . $cleanPath))
            || file_exists(storage_path('app/public/' . $cleanPath))
            || file_exists(base_path('storage/app/public/' . $cleanPath));

        if (!$exists) {
            return null;
        }

        return asset('storage/' . $cleanPath);
    }

    /**
     * Check if user has registered WebAuthn / Passkey 2FA devices.
     */
    public function hasWebauthnEnabled(): bool
    {
        try {
            return $this->webauthnKeys()->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Check if user has successfully logged in and completed their first-time password setup.
     */
    public function hasLoggedInFirstTime(): bool
    {
        return !is_null($this->last_seen_at) && !$this->must_change_password;
    }

    /**
     * Check if user has never logged into the system or is still on their initial temporary password.
     */
    public function hasNeverLoggedIn(): bool
    {
        return is_null($this->last_seen_at) || (bool)$this->must_change_password;
    }

    /**
     * Resolve the role-specific onboarding tutorial poster path for Admin, Student, Parent, and Faculty portals.
     */
    public function portalTutorialImagePath(): ?string
    {
        return match ($this->role) {
            'admin' => 'images/admin_pop_up_tutorial.jpg',
            'student' => 'images/student_pop_up_tutorial.jpg',
            'parent' => 'images/parents_pop_up_tutorial.jpg',
            'teacher' => 'images/faculty_pop_up_tutorial.jpg',
            default => null,
        };
    }

    /**
     * Determine whether the tutorial popup should be displayed to this account.
     * Pops up every time on portal load unless permanently dismissed via the "Don't show this again" checkbox.
     */
    public function shouldShowPortalTutorialPopup(): bool
    {
        if ($this->portalTutorialImagePath() === null) {
            return false;
        }

        // Defer until temporary password setup is completed
        if ((bool) $this->must_change_password) {
            return false;
        }

        // Do not display if permanently dismissed via the checkbox
        if (!is_null($this->onboarding_dismissed_at)) {
            return false;
        }

        // Do not display if closed during this login session
        if (session('onboarding_popup_closed_session')) {
            return false;
        }

        return true;
    }

    /**
     * Return the 1-based onboarding day within the 14-day tutorial popup window.
     */
    public function portalTutorialDayNumber(): int
    {
        $anchor = $this->onboarding_started_at ?? $this->created_at;
        $anchorDate = $anchor instanceof \Carbon\CarbonInterface
            ? $anchor
            : ($anchor ? \Illuminate\Support\Carbon::parse($anchor) : now());

        $daysElapsed = (int) floor(max(0, $anchorDate->diffInHours(now(), false) / 24));

        return min(14, max(1, $daysElapsed + 1));
    }
}
