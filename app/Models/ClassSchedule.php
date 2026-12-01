<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class ClassSchedule extends Model
{
    protected $fillable = [
        'subject_assignment_id',
        'day_of_week',
        'start_time',
        'end_time',
        'room',
    ];

    /**
     * Default shared/open venue keywords used as a fallback when a room name
     * is not yet registered in the `classrooms` table.
     */
    public const DEFAULT_SHARED_VENUES = [
        'canteen',
        'cafeteria',
        'ground floor',
        'ground flr',
        'covered court',
        'quadrangle',
        'playground',
        'multi-purpose',
        'multipurpose',
        'gym',
        'gymnasium',
        'auditorium',
        'chapel',
        'open field',
        'stage',
        'tba',
        'n/a',
        'none',
        'online',
    ];

    /**
     * Determine whether a room/venue is a shared multi-class space ("For Everyone")
     * that should NOT trigger room double-booking conflicts.
     *
     * Priority:
     * 1. If the room is registered in `classrooms`, its `is_shared` column is authoritative.
     * 2. Otherwise, falls back to matching DEFAULT_SHARED_VENUES keywords (e.g. Canteen, Ground Floor).
     */
    public static function isSharedVenue(?string $room): bool
    {
        $normalized = strtolower(trim((string) $room));
        if ($normalized === '') {
            return true;
        }

        $managedRoom = Classroom::whereRaw('LOWER(room_number) = ?', [$normalized])->first();
        if ($managedRoom !== null) {
            return (bool) $managedRoom->is_shared;
        }

        foreach (self::DEFAULT_SHARED_VENUES as $keyword) {
            if ($normalized === $keyword || str_contains($normalized, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Normalize a subject name by removing trailing grade-level suffixes
     * (e.g., "Bible Study 1" / "Bible Study - Grade 2" -> "bible study")
     * so multi-grade combined classes are recognized cleanly.
     */
    public static function normalizeBaseSubjectName(?string $name): string
    {
        $clean = strtolower(trim((string) $name));
        $clean = preg_replace('/[\s\-]*(?:grade\s*[1-6]|g[1-6]|kinder(?:garten)?|[1-6])$/i', '', $clean);
        return trim($clean ?: strtolower(trim((string) $name)));
    }

    /**
     * Determine whether an overlapping schedule slot is part of a valid
     * Combined / Multi-Grade session taught by the same teacher for the same subject
     * in the same room (or shared venue) across different grade levels.
     */
    public static function isCombinedMultiGradeSession(
        SubjectAssignment $newAssignment,
        ?string $newRoom,
        ClassSchedule $existingSlot
    ): bool {
        $existingAssignment = $existingSlot->subjectAssignment;
        if (!$existingAssignment) {
            return false;
        }

        // Must be for different grade levels (or different subject_assignment rows)
        if ((int) $existingAssignment->id === (int) $newAssignment->id) {
            return false;
        }

        // Must have the same assigned teacher
        if (empty($newAssignment->teacher_id) || (int) $existingAssignment->teacher_id !== (int) $newAssignment->teacher_id) {
            return false;
        }

        // Must be teaching the same base subject (e.g. "Bible Study" across Grade 1, Grade 2, Grade 3)
        $newSubjBase = self::normalizeBaseSubjectName($newAssignment->subject?->name);
        $existingSubjBase = self::normalizeBaseSubjectName($existingAssignment->subject?->name);

        if ($newSubjBase === '' || $newSubjBase !== $existingSubjBase) {
            return false;
        }

        // Must be in the same room/venue (or both in shared venues)
        $normNewRoom = strtolower(trim((string) $newRoom));
        $normExistingRoom = strtolower(trim((string) $existingSlot->room));

        if ($normNewRoom === $normExistingRoom) {
            return true;
        }

        if (self::isSharedVenue($newRoom) && self::isSharedVenue($existingSlot->room)) {
            return true;
        }

        return false;
    }

    /**
     * Relationship to SubjectAssignment.
     */
    public function subjectAssignment(): BelongsTo
    {
        return $this->belongsTo(SubjectAssignment::class, 'subject_assignment_id');
    }

    /**
     * Relationship to TeacherSubstitutions.
     */
    public function substitutions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TeacherSubstitution::class, 'class_schedule_id');
    }

    /**
     * Get active substitution for a specific date, if any.
     */
    public function getActiveSubstitutionForDate(?string $date = null): ?TeacherSubstitution
    {
        $targetDate = $date ?: now()->toDateString();
        return $this->substitutions()
            ->whereDate('substitute_date', $targetDate)
            ->where('status', TeacherSubstitution::STATUS_SCHEDULED)
            ->with(['substituteTeacher', 'originalTeacher'])
            ->first();
    }

    /**
     * Format the start and end time (e.g. 7:00 AM – 8:00 AM).
     */
    public function getFormattedTimeAttribute(): string
    {
        if (!$this->start_time || !$this->end_time) {
            return 'TBA';
        }

        $start = Carbon::parse($this->start_time)->format('g:i A');
        $end = Carbon::parse($this->end_time)->format('g:i A');

        return "{$start} – {$end}";
    }

    /**
     * Get start time formatted (e.g. 7:00 AM).
     */
    public function getFormattedStartTimeAttribute(): string
    {
        return $this->start_time ? Carbon::parse($this->start_time)->format('g:i A') : '';
    }

    /**
     * Get end time formatted (e.g. 8:00 AM).
     */
    public function getFormattedEndTimeAttribute(): string
    {
        return $this->end_time ? Carbon::parse($this->end_time)->format('g:i A') : '';
    }

    /**
     * Subject color themes matching requirements.
     */
    public function getColorThemeAttribute(): array
    {
        $subjectName = strtolower($this->subjectAssignment?->subject?->name ?? '');

        if (str_contains($subjectName, 'math')) {
            return [
                'bg' => '#eff6ff',
                'border' => '#93c5fd',
                'accent' => '#1d4ed8',
                'badge_bg' => '#dbeafe',
                'badge_text' => '#1e40af',
                'name' => 'blue',
            ];
        }

        if (str_contains($subjectName, 'science')) {
            return [
                'bg' => '#f0fdf4',
                'border' => '#86efac',
                'accent' => '#15803d',
                'badge_bg' => '#dcfce7',
                'badge_text' => '#166534',
                'name' => 'green',
            ];
        }

        if (str_contains($subjectName, 'english')) {
            return [
                'bg' => '#fefce8',
                'border' => '#fef08a',
                'accent' => '#a16207',
                'badge_bg' => '#fef9c3',
                'badge_text' => '#854d0e',
                'name' => 'yellow',
            ];
        }

        if (str_contains($subjectName, 'filipino')) {
            return [
                'bg' => '#fff1f2',
                'border' => '#fca5a5',
                'accent' => '#be123c',
                'badge_bg' => '#ffe4e6',
                'badge_text' => '#9f1239',
                'name' => 'red',
            ];
        }

        if (str_contains($subjectName, 'araling') || str_contains($subjectName, 'panlipunan') || str_contains($subjectName, 'ap')) {
            return [
                'bg' => '#faf5ff',
                'border' => '#d8b4fe',
                'accent' => '#7e22ce',
                'badge_bg' => '#f3e8ff',
                'badge_text' => '#6b21a8',
                'name' => 'purple',
            ];
        }

        // Default theme
        return [
            'bg' => '#f8fafc',
            'border' => '#cbd5e1',
            'accent' => '#07095a',
            'badge_bg' => '#e2e8f0',
            'badge_text' => '#1e293b',
            'name' => 'navy',
        ];
    }
}
