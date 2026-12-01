<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    protected $fillable = [
        'user_id',
        'first_name',
        'middle_name',
        'last_name',
        'profile_pic',
        'lrn',
        'student_number',
        'grade_level',
        'date_of_birth',
        'gender',
        'address',
        'guardian_name',
        'guardian_phone',
        'guardian_email',
        'guardian_relationship',
        'enrollment_status',
        'payment_scheme',
        'discount_code',
        'school_year_id',
        'date_enrolled',
        'previous_school',
        'remarks',
        'credentials_sent_at',
        
        // Extended attributes
        'age_upon_enrollment',
        'siblings_count',
        'parental_status',
        'residency_status',
        'home_ownership',
        'father_profile',
        'mother_profile',
        'guardian_profile',
        'dev_flags_physical',
        'dev_flags_social',
        'dev_flags_emotional',
        'dev_flags_cognitive',
        'dev_flags_speech',
        'disciplinary_history',
        'marketing_referral',
        'document_checklist',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'date_enrolled' => 'date',
        'credentials_sent_at' => 'datetime',
        'father_profile' => 'array',
        'mother_profile' => 'array',
        'guardian_profile' => 'array',
        'document_checklist' => 'array',
    ];

    /**
     * Get the user account associated with the student.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the school year the student is enrolled in.
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * Get the student fees assessed to this student.
     */
    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    /**
     * Alias for studentFees.
     */
    public function fees(): HasMany
    {
        return $this->studentFees();
    }

    /**
     * Get the payments recorded for this student.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Get the document requests submitted for this student.
     */
    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class);
    }

    /**
     * Check if the student has any unsettled school fees (remaining balance > 0).
     */
    public function hasUnsettledFees(?int $schoolYearId = null): bool
    {
        return $this->getUnsettledFeesBalance($schoolYearId) > 0;
    }

    /**
     * Calculate total remaining unsettled fees balance.
     */
    public function getUnsettledFeesBalance(?int $schoolYearId = null): float
    {
        $query = $this->studentFees()->where('balance', '>', 0);
        if ($schoolYearId) {
            $query->where('school_year_id', $schoolYearId);
        }
        return (float) $query->sum('balance');
    }

    /**
     * Get the scheduled installments for this student.
     */
    public function installments(): HasMany
    {
        return $this->hasMany(StudentInstallment::class);
    }

    /**
     * Get the grades belonging to this student.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Get the attendance records belonging to this student.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get all enrollment records across academic years for this student.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Get the student's enrollment record for the active academic year.
     *
     * The query stays inside the relation so eager loading and relation
     * existence checks are not forced to run an extra query at definition time.
     */
    public function currentEnrollment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Enrollment::class)
            ->whereHas('schoolYear', fn (Builder $query) => $query->where('is_current', true));
    }

    /**
     * Get the student's latest enrollment record.
     */
    public function latestEnrollment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Enrollment::class)->latestOfMany();
    }

    /**
     * Get the enrollment record for a specific school year, utilizing eager-loaded relation if available.
     */
    public function enrollmentForSchoolYear(?int $schoolYearId): ?Enrollment
    {
        if (!$schoolYearId) {
            return null;
        }

        if ($this->relationLoaded('enrollments')) {
            return $this->enrollments->firstWhere('school_year_id', $schoolYearId);
        }

        return $this->enrollments()->where('school_year_id', $schoolYearId)->first();
    }

    /**
     * Resolve the preferred enrollment for display:
     * If a specific school year ID is provided, returns that year's enrollment;
     * otherwise prioritizes the active current school year, followed by the chronologically latest school year.
     */
    public function preferredEnrollment(?int $schoolYearId = null): ?Enrollment
    {
        if ($schoolYearId) {
            return $this->enrollmentForSchoolYear($schoolYearId);
        }

        if ($this->relationLoaded('enrollments')) {
            return $this->enrollments
                ->sortByDesc(function (Enrollment $e) {
                    $isCurrent = $e->schoolYear?->is_current ? '1' : '0';
                    $startDate = $e->schoolYear?->start_date instanceof \Carbon\CarbonInterface
                        ? $e->schoolYear->start_date->format('Y-m-d')
                        : (string) ($e->schoolYear?->start_date ?? $e->schoolYear?->name ?? '');
                    return "{$isCurrent}|{$startDate}|" . str_pad((string) $e->id, 10, '0', STR_PAD_LEFT);
                })
                ->first();
        }

        return $this->enrollments()
            ->with('schoolYear')
            ->join('school_years', 'school_years.id', '=', 'enrollments.school_year_id')
            ->orderByDesc('school_years.is_current')
            ->orderByDesc('school_years.start_date')
            ->select('enrollments.*')
            ->first();
    }

    /**
     * Keep the denormalized current pointer in sync with the student's
     * enrollments. The active school year wins; otherwise the latest
     * enrollment wins. If no active year exists the pointer is only
     * overwritten when the enrollment is the student's most recent one.
     */
    public function syncCurrentPointer(): void
    {
        $enrollment = $this->enrollments()
            ->join('school_years', 'school_years.id', '=', 'enrollments.school_year_id')
            ->orderByDesc('school_years.is_current')
            ->orderByDesc('school_years.start_date')
            ->select('enrollments.*')
            ->first();

        if (!$enrollment) {
            return;
        }

        $status = $this->enrollment_status === 'archived'
            ? 'archived'
            : $enrollment->enrollment_status;

        $this->forceFill([
            'school_year_id'    => $enrollment->school_year_id,
            'grade_level'       => $enrollment->grade_level,
            'enrollment_status' => $status,
            'payment_scheme'    => $enrollment->payment_scheme,
        ])->saveQuietly();
    }

    /**
     * Re-sync the current pointer for every student enrolled in a year.
     * Used when the active academic year changes.
     */
    public static function syncPointersForSchoolYear(int $schoolYearId): int
    {
        $count = 0;

        static::whereHas('enrollments', function (Builder $query) use ($schoolYearId) {
            $query->where('school_year_id', $schoolYearId);
        })->chunkById(200, function ($students) use (&$count) {
            foreach ($students as $student) {
                $student->syncCurrentPointer();
                $count++;
            }
        });

        return $count;
    }

    /**
     * Scope to students who have a record in the given academic year.
     * The pointer is a cache, so it is used as a fallback for legacy rows.
     */
    public function scopeForSchoolYear(Builder $query, ?int $schoolYearId): Builder
    {
        if (!$schoolYearId) {
            return $query;
        }

        return $query
            ->leftJoin('enrollments', function ($join) use ($schoolYearId) {
                $join->on('enrollments.student_id', 'students.id')
                    ->where('enrollments.school_year_id', $schoolYearId);
            })
            ->select(
                'students.*',
                DB::raw('COALESCE(enrollments.grade_level, students.grade_level) AS grade_level'),
                DB::raw('COALESCE(enrollments.enrollment_status, students.enrollment_status) AS enrollment_status'),
                DB::raw('COALESCE(enrollments.payment_scheme, students.payment_scheme) AS payment_scheme')
            )
            ->where(function (Builder $sub) use ($schoolYearId) {
                $sub->whereExists(
                    fn ($q) => $q->from('enrollments')
                        ->whereColumn('enrollments.student_id', 'students.id')
                        ->where('enrollments.school_year_id', $schoolYearId)
                )->orWhere('students.school_year_id', $schoolYearId);
            });
    }

    /**
     * Scope to students whose enrollment in the given year has a status.
     */
    public function scopeWithEnrollmentStatus(Builder $query, int $schoolYearId, string $status): Builder
    {
        return $query->whereHas('enrollments', function (Builder $enrollmentQuery) use ($schoolYearId, $status) {
            $enrollmentQuery->where('school_year_id', $schoolYearId)
                ->where('enrollment_status', $status);
        });
    }

    /**
     * Scope to students officially enrolled or registered in a specific academic term and optional grade level.
     * Enforces the Ground Truth of the enrollments table, strictly isolating historical archive records.
     */
    public function scopeEnrolledInTerm(
        Builder $query,
        ?int $schoolYearId,
        ?string $gradeLevel = null,
        array|string $statuses = ['enrolled', 'pending']
    ): Builder {
        if (!$schoolYearId) {
            return $query;
        }

        $statusList = is_array($statuses) ? $statuses : [$statuses];

        if (!in_array('archived', $statusList, true)) {
            $query->where('students.enrollment_status', '!=', 'archived');
        }

        return $query->where(function (Builder $q) use ($schoolYearId, $gradeLevel, $statusList) {
            $q->whereHas('enrollments', function (Builder $eq) use ($schoolYearId, $gradeLevel, $statusList) {
                $eq->where('school_year_id', $schoolYearId);
                if (!empty($statusList)) {
                    $eq->whereIn('enrollment_status', $statusList);
                }
                if ($gradeLevel) {
                    $aliases = class_exists(\App\Http\Controllers\Admin\GradeLevelController::class)
                        ? \App\Http\Controllers\Admin\GradeLevelController::getGradeAliases($gradeLevel)
                        : [$gradeLevel];
                    $eq->whereIn('grade_level', $aliases);
                }
            })->orWhere(function (Builder $sq) use ($schoolYearId, $gradeLevel, $statusList) {
                // Fallback for legacy rows that have not yet backfilled into enrollments
                $sq->where('students.school_year_id', $schoolYearId)
                    ->whereDoesntHave('enrollments', fn($eq) => $eq->where('school_year_id', $schoolYearId));
                if (!empty($statusList)) {
                    $sq->whereIn('students.enrollment_status', $statusList);
                }
                if ($gradeLevel) {
                    $aliases = class_exists(\App\Http\Controllers\Admin\GradeLevelController::class)
                        ? \App\Http\Controllers\Admin\GradeLevelController::getGradeAliases($gradeLevel)
                        : [$gradeLevel];
                    $sq->whereIn('students.grade_level', $aliases);
                }
            });
        });
    }

    /**
     * Get the academic and enrollment history records per school year.
     */
    public function academicHistories(): HasMany
    {
        return $this->hasMany(StudentAcademicHistory::class);
    }

    public function getFirstNameAttribute($value)
    {
        return $value ?: (($this->relationLoaded('user') && $this->user) ? ($this->user->first_name ?: '') : '');
    }

    public function getLastNameAttribute($value)
    {
        return $value ?: (($this->relationLoaded('user') && $this->user) ? ($this->user->last_name ?: '') : '');
    }

    public function getMiddleNameAttribute($value)
    {
        return $value ?: (($this->relationLoaded('user') && $this->user) ? ($this->user->middle_name ?: '') : '');
    }

    public function getFullNameAttribute(): string
    {
        $firstName = $this->first_name;
        $lastName = $this->last_name;
        $middleName = $this->middle_name;

        if (!$firstName && !$lastName) {
            if ($this->relationLoaded('user') && $this->user) {
                return $this->user->name ?: 'Unnamed Student';
            }
            return 'Unnamed Student';
        }

        $name = "{$lastName}, {$firstName}";
        if ($middleName) {
            $name .= " " . substr($middleName, 0, 1) . ".";
        }
        return $name;
    }

    /**
     * Accessor for initials (e.g. JD)
     */
    public function getInitialsAttribute(): string
    {
        $firstName = $this->first_name;
        $lastName = $this->last_name;
        
        if (!$firstName && !$lastName) {
            $name = ($this->relationLoaded('user') && $this->user) ? ($this->user->name ?: 'US') : 'US';
            $parts = explode(' ', trim($name));
            return strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? 'S', 0, 1));
        }
        return strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
    }

    /**
     * Display name (First Last, or User name, or Full Name).
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->relationLoaded('user') && $this->user?->name) {
            return $this->user->name;
        }

        $firstName = $this->first_name;
        $lastName = $this->last_name;
        if ($firstName || $lastName) {
            return trim("{$firstName} {$lastName}");
        }

        return 'Student';
    }

    /**
     * Accessor for section (defaults to Regular if not explicitly assigned).
     */
    public function getSectionAttribute(): string
    {
        return $this->attributes['section'] ?? 'Regular';
    }

    /**
     * Get avatar URL if available from user profile or uploaded profile pic.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        $userAvatar = ($this->relationLoaded('user') && $this->user) ? $this->user->avatar : null;
        $path = $this->profile_pic ?: $userAvatar;

        if (!$path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//') || str_starts_with($path, 'data:')) {
            return $path;
        }

        $cleanPath = ltrim(preg_replace('#^/?(storage/)?#', '', $path), '/');

        // Only return URL if the file exists on disk, otherwise fall back to initials
        $exists = Storage::disk('public')->exists($cleanPath)
            || file_exists(public_path('storage/' . $cleanPath))
            || file_exists(storage_path('app/public/' . $cleanPath));

        if (!$exists) {
            return null;
        }

        return asset('storage/' . $cleanPath);
    }

    /**
     * Get the parents/guardians associated with the student.
     */
    public function parents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(ParentRecord::class, 'parent_student', 'student_id', 'parent_id')
                    ->withPivot('relationship')
                    ->withTimestamps();
    }

    /**
     * Get the student discounts applied to this student.
     */
    public function studentDiscounts(): HasMany
    {
        return $this->hasMany(StudentDiscount::class);
    }

    /**
     * Get only approved discounts.
     */
    public function approvedDiscounts(): HasMany
    {
        return $this->hasMany(StudentDiscount::class)->where('status', StudentDiscount::STATUS_APPROVED);
    }

    /**
     * Human-readable label for payment scheme.
     */
    public function getPaymentSchemeLabelAttribute(): string
    {
        if ($this->payment_scheme === 'full_payment') {
            return 'Full Payment Plan';
        }

        // Dynamically resolve policy terms if available
        $policy = InstallmentPolicy::findForStudent($this);
        if ($policy && $policy->number_of_installments) {
            return "Installment Plan ({$policy->number_of_installments} {$policy->frequency} terms)";
        }

        return 'Installment Plan';
    }

    /**
     * Check if student is under full payment plan.
     */
    public function isFullPayment(): bool
    {
        return $this->payment_scheme === 'full_payment';
    }

    /**
     * Check if student is under installment plan.
     */
    public function isInstallment(): bool
    {
        return $this->payment_scheme !== 'full_payment';
    }

    /**
     * Check if account credentials have been officially dispatched to guardian.
     */
    public function isActivated(): bool
    {
        return !is_null($this->credentials_sent_at);
    }

    /**
     * Resolve the authoritative initial enrollment status for this student in a target school year.
     */
    public function resolveInitialEnrollmentStatus(?int $schoolYearId = null, ?string $requestedStatus = null): string
    {
        return static::determineInitialEnrollmentStatus($this, $schoolYearId, $requestedStatus);
    }

    /**
     * Determine the authoritative initial enrollment status for a new or returning student registration.
     *
     * Rules:
     * 1. Explicit terminal statuses ('dropped', 'graduated', 'archived') are preserved.
     * 2. Returning students who already have an activated portal account ($existingStudent->isActivated())
     *    keep their existing login credentials and automatically become 'enrolled' for the new school year.
     * 3. Historical / past school year records ($sy->isPast()) do not require portal credential activation
     *    and default to 'enrolled'.
     * 4. New unactivated students in the active school year strictly start as 'pending' until
     *    'Activate & Send Credentials' (or manual approval) is triggered.
     */
    public static function determineInitialEnrollmentStatus(
        ?self $existingStudent,
        ?int $schoolYearId = null,
        ?string $requestedStatus = null,
        bool $allowExplicitEnrolledOnExisting = false
    ): string {
        $normalized = $requestedStatus ? strtolower(trim($requestedStatus)) : null;

        if (in_array($normalized, ['dropped', 'graduated', 'archived'], true)) {
            return $normalized;
        }

        // Explicitly requested status takes precedence (e.g. registrar form selection or spreadsheet status)
        if ($normalized === 'enrolled') {
            return 'enrolled';
        }

        if ($existingStudent && $existingStudent->isActivated()) {
            return 'enrolled';
        }

        if ($schoolYearId) {
            $sy = SchoolYear::find($schoolYearId);
            if ($sy && $sy->isPast()) {
                return 'enrolled';
            }
        }

        if ($allowExplicitEnrolledOnExisting && $existingStudent && $normalized === 'enrolled') {
            return 'enrolled';
        }

        // If requestedStatus is explicitly 'pending', preserve it; otherwise default to 'enrolled' for official admissions
        return $normalized === 'pending' ? 'pending' : 'enrolled';
    }

    /**
     * Get the student's portal credential status: 'active', 'pending_invite', or 'disabled'.
     */
    public function getPortalStatusAttribute(): string
    {
        if (!$this->isActivated()) {
            return 'pending_invite';
        }

        if ($this->user && !$this->user->is_active) {
            return 'disabled';
        }

        return 'active';
    }

    /**
     * Get the human-readable portal status badge descriptor.
     */
    public function getPortalStatusBadgeAttribute(): array
    {
        return match ($this->portal_status) {
            'active' => [
                'label' => 'Portal Active',
                'class' => 'badge-success',
                'bg' => '#ecfdf5',
                'color' => '#065f46',
                'border' => '#a7f3d0',
                'icon' => 'check-circle',
            ],
            'disabled' => [
                'label' => 'Portal Disabled',
                'class' => 'badge-danger',
                'bg' => '#fef2f2',
                'color' => '#991b1b',
                'border' => '#fecaca',
                'icon' => 'alert-triangle',
            ],
            default => [
                'label' => 'Pending Portal Invite',
                'class' => 'badge-warning',
                'bg' => '#fffbeb',
                'color' => '#92400e',
                'border' => '#fde68a',
                'icon' => 'key',
            ],
        };
    }

    /**
     * Authoritatively transition this student (and their target/active school year enrollment)
     * to 'enrolled', synchronize profile pointers, and trigger idempotent fee assessment.
     */
    public function markAsEnrolled(?int $schoolYearId = null, bool $assessFees = true, bool $stampActivation = false): void
    {
        $targetSyId = $schoolYearId
            ?: $this->school_year_id
            ?: SchoolYear::where('is_current', true)->value('id');

        $enrolledDate = $this->date_enrolled ?? now()->toDateString();

        if ($stampActivation) {
            $this->credentials_sent_at = now();
        }

        $this->enrollment_status = 'enrolled';
        $this->date_enrolled = $enrolledDate;
        if ($targetSyId && !$this->school_year_id) {
            $this->school_year_id = $targetSyId;
        }
        $this->save();

        if ($targetSyId) {
            $existingEnrollment = $this->enrollments()->where('school_year_id', $targetSyId)->first();

            Enrollment::updateOrCreate(
                [
                    'student_id'     => $this->id,
                    'school_year_id' => $targetSyId,
                ],
                [
                    'grade_level'       => $existingEnrollment?->grade_level ?: $this->grade_level,
                    'enrollment_status' => 'enrolled',
                    'payment_scheme'    => $existingEnrollment?->payment_scheme ?: ($this->payment_scheme ?? 'installment'),
                    'discount_code'     => $existingEnrollment?->discount_code ?: $this->discount_code,
                    'date_enrolled'     => $existingEnrollment?->date_enrolled ?: $enrolledDate,
                ]
            );

            $this->syncCurrentPointer();
        }

        if ($assessFees) {
            try {
                app(\App\Services\Billing\FeeAssessmentService::class)->assessStudent($this, $targetSyId ? (int) $targetSyId : null);
            } catch (\Throwable $fe) {
                \Illuminate\Support\Facades\Log::warning("Automated fee assessment during markAsEnrolled failed for student {$this->id}: " . $fe->getMessage());
            }
        }
    }

    /**
     * Determine if this student record represents past/historical data.
     * If a specific school year context is provided, checks that year;
     * otherwise checks if the student belongs to a past historical academic year.
     */
    public function isPastData(?int $contextSchoolYearId = null): bool
    {
        $activeYear = SchoolYear::where('is_current', true)->first();
        if (!$activeYear) {
            return false;
        }

        if ($contextSchoolYearId) {
            if ($contextSchoolYearId == $activeYear->id) {
                return false;
            }
            $contextYear = $this->relationLoaded('schoolYear') && $this->schoolYear?->id == $contextSchoolYearId
                ? $this->schoolYear
                : SchoolYear::find($contextSchoolYearId);
            return $contextYear ? $contextYear->isPast() : false;
        }

        // If explicitly assigned to the active operational year
        if ($this->school_year_id && $this->school_year_id == $activeYear->id) {
            return false;
        }

        // If student has an enrollment record in the active year
        if ($this->relationLoaded('enrollments')) {
            if ($this->enrollments->contains('school_year_id', $activeYear->id)) {
                return false;
            }
            return $this->enrollments->isNotEmpty();
        }

        if ($this->enrollments()->where('school_year_id', $activeYear->id)->exists()) {
            return false;
        }

        // If student has a school_year_id assigned, check if that school year is past
        if ($this->school_year_id) {
            $sy = $this->relationLoaded('schoolYear') ? $this->schoolYear : SchoolYear::find($this->school_year_id);
            return $sy ? $sy->isPast() : false;
        }

        return $this->enrollments()->exists();
    }

    /**
     * Resolve the primary parent/guardian email from the uploaded SIS record.
     */
    public function getSisGuardianEmailAttribute(): ?string
    {
        $email = $this->guardian_email 
            ?: ($this->guardian_profile['email'] ?? null)
            ?: ($this->mother_profile['email'] ?? null)
            ?: ($this->father_profile['email'] ?? null);

        return $email && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /**
     * Resolve the primary parent/guardian full name from the uploaded SIS record.
     */
    public function getSisGuardianNameAttribute(): ?string
    {
        return $this->guardian_name
            ?: ($this->guardian_profile['name'] ?? null)
            ?: ($this->mother_profile['name'] ?? null)
            ?: ($this->father_profile['name'] ?? null)
            ?: 'Parent / Guardian';
    }

    /**
     * Resolve the primary parent/guardian contact phone from the uploaded SIS record.
     */
    public function getSisGuardianPhoneAttribute(): ?string
    {
        return $this->guardian_phone
            ?: ($this->guardian_profile['mobile'] ?? null)
            ?: ($this->mother_profile['mobile'] ?? null)
            ?: ($this->father_profile['mobile'] ?? null);
    }

    /**
     * Resolve the primary parent/guardian relationship from the uploaded SIS record.
     */
    public function getSisGuardianRelationshipAttribute(): string
    {
        if ($this->guardian_relationship) {
            return $this->guardian_relationship;
        }

        if (!empty($this->mother_profile['name'])) {
            return 'Mother';
        }

        if (!empty($this->father_profile['name'])) {
            return 'Father';
        }

        return 'Legal Guardian';
    }

    /**
     * Resolve the primary parent User instance associated with this student.
     */
    public function primaryParentUser(): ?User
    {
        $parent = $this->parents->first();
        if ($parent && $parent->user) {
            return $parent->user;
        }
        if ($parent && !empty($parent->email)) {
            return User::where('role', 'parent')->where('email', $parent->email)->first();
        }
        $guardianEmail = $this->sis_guardian_email;
        if (!empty($guardianEmail)) {
            return User::where('role', 'parent')->where('email', $guardianEmail)->first();
        }
        return null;
    }

    /**
     * Check if the student's primary guardian has logged into the portal for the first time.
     */
    public function parentHasLoggedIn(): bool
    {
        $user = $this->primaryParentUser();
        return $user ? $user->hasLoggedInFirstTime() : false;
    }

    /**
     * Check if the student's primary guardian has never logged in yet.
     */
    public function parentNeverLoggedIn(): bool
    {
        $user = $this->primaryParentUser();
        return $user ? $user->hasNeverLoggedIn() : true;
    }

    /**
     * Check if the student user has successfully logged in and completed first-time password setup.
     */
    public function studentHasLoggedIn(): bool
    {
        $user = $this->user ?: ($this->user_id ? User::find($this->user_id) : null);
        return $user ? $user->hasLoggedInFirstTime() : false;
    }

    /**
     * Check if the student user has never logged into the system yet.
     */
    public function studentNeverLoggedIn(): bool
    {
        $user = $this->user ?: ($this->user_id ? User::find($this->user_id) : null);
        return $user ? $user->hasNeverLoggedIn() : true;
    }
}

