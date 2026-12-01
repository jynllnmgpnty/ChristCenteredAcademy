<?php

namespace App\Services\Faculty;

use App\Models\ClassSchedule;
use App\Models\SchoolYear;
use App\Models\TeacherSubstitution;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TeacherAvailabilityService
{
    /**
     * Analyze and partition all active faculty into Available vs. Conflicted for a specific time slot and date.
     *
     * @param string $date Date of substitution (Y-m-d)
     * @param string $dayOfWeek Day name (e.g. 'Monday')
     * @param string $startTime Time string (H:i or H:i:s)
     * @param string $endTime Time string (H:i or H:i:s)
     * @param int|null $excludeTeacherId The regular absent teacher (cannot sub for themselves)
     * @param int|null $schoolYearId School year filter
     * @return array
     */
    public function getAvailabilityForSlot(
        string $date,
        string $dayOfWeek,
        string $startTime,
        string $endTime,
        ?int $excludeTeacherId = null,
        ?int $schoolYearId = null
    ): array {
        $parsedStart = Carbon::parse($startTime)->format('H:i:s');
        $parsedEnd   = Carbon::parse($endTime)->format('H:i:s');
        $formattedDate = Carbon::parse($date)->toDateString();

        if (empty($schoolYearId)) {
            $schoolYearId = SchoolYear::where('is_current', true)->value('id')
                ?? SchoolYear::latest('id')->value('id');
        }

        // 1. Fetch all active faculty members (excluding the absent teacher)
        $teachersQuery = User::where('role', 'teacher')
            ->where(function ($q) {
                $q->where('is_active', true)
                  ->orWhereNull('is_active');
            })
            ->orderBy('name');

        if ($excludeTeacherId) {
            $teachersQuery->where('id', '!=', $excludeTeacherId);
        }

        $teachers = $teachersQuery->get();

        // 2. Fetch regular timetable conflicts on this day_of_week
        $regularConflicts = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher'])
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<', $parsedEnd)
            ->where('end_time', '>', $parsedStart)
            ->whereHas('subjectAssignment', function ($q) use ($schoolYearId) {
                $q->whereNotNull('teacher_id');
                if ($schoolYearId) {
                    $q->where('school_year_id', $schoolYearId);
                }
            })
            ->get()
            ->groupBy(fn($slot) => (int) $slot->subjectAssignment->teacher_id);

        // 3. Fetch existing substitution commitments on this date
        $subConflicts = TeacherSubstitution::with(['subjectAssignment.subject', 'classSchedule'])
            ->whereDate('substitute_date', $formattedDate)
            ->where('status', TeacherSubstitution::STATUS_SCHEDULED)
            ->where('start_time', '<', $parsedEnd)
            ->where('end_time', '>', $parsedStart)
            ->get()
            ->groupBy(fn($sub) => (int) $sub->substitute_teacher_id);

        $available = [];
        $busy = [];

        foreach ($teachers as $t) {
            $tId = (int) $t->id;
            $conflicts = [];

            // Check regular class schedule collision
            if ($regularConflicts->has($tId)) {
                foreach ($regularConflicts->get($tId) as $regSlot) {
                    $subjName = $regSlot->subjectAssignment?->subject?->name ?? 'Class';
                    $grade = $regSlot->subjectAssignment?->grade_level ?? '';
                    $room = $regSlot->room ? "in Rm {$regSlot->room}" : '';
                    $time = $regSlot->formatted_time;
                    $conflicts[] = [
                        'type'        => 'regular_class',
                        'description' => "Teaching {$subjName} ({$grade}) {$room} [{$time}]",
                    ];
                }
            }

            // Check existing subbing assignment collision
            if ($subConflicts->has($tId)) {
                foreach ($subConflicts->get($tId) as $subSlot) {
                    $subjName = $subSlot->subjectAssignment?->subject?->name ?? 'Class';
                    $time = $subSlot->formatted_time;
                    $conflicts[] = [
                        'type'        => 'substitution',
                        'description' => "Already subbing for {$subjName} [{$time}]",
                    ];
                }
            }

            $teacherPayload = [
                'id'            => $t->id,
                'name'          => $t->name,
                'email'         => $t->email,
                'department'    => $t->department ?? 'Elementary Faculty',
                'avatar_url'    => $t->avatar_url,
                'initials'      => $t->initials,
                'has_conflicts' => !empty($conflicts),
                'conflicts'     => $conflicts,
            ];

            if (empty($conflicts)) {
                $available[] = $teacherPayload;
            } else {
                $busy[] = $teacherPayload;
            }
        }

        return [
            'date'                  => $formattedDate,
            'day_of_week'           => $dayOfWeek,
            'start_time'            => $parsedStart,
            'end_time'              => $parsedEnd,
            'time_display'          => Carbon::parse($parsedStart)->format('g:i A') . ' – ' . Carbon::parse($parsedEnd)->format('g:i A'),
            'available'             => $available,
            'busy'                  => $busy,
            'total_active_teachers' => $teachers->count(),
            'available_count'       => count($available),
            'busy_count'            => count($busy),
        ];
    }

    /**
     * Convenience method to check availability for a specific ClassSchedule instance.
     */
    public function getAvailabilityForSchedule(ClassSchedule $schedule, ?string $date = null): array
    {
        $targetDate = $date ?: now()->toDateString();
        $carbonDate = Carbon::parse($targetDate);
        $dayOfWeek = $carbonDate->format('l');

        $schedule->loadMissing(['subjectAssignment.subject', 'subjectAssignment.teacher']);
        $origTeacherId = $schedule->subjectAssignment?->teacher_id;
        $schoolYearId  = $schedule->subjectAssignment?->school_year_id;

        $slotResult = $this->getAvailabilityForSlot(
            $targetDate,
            $schedule->day_of_week ?: $dayOfWeek,
            $schedule->start_time,
            $schedule->end_time,
            $origTeacherId,
            $schoolYearId
        );

        $slotResult['schedule'] = [
            'id'                   => $schedule->id,
            'subject_assignment_id'=> $schedule->subject_assignment_id,
            'subject_name'         => $schedule->subjectAssignment?->subject?->name ?? 'Class',
            'subject_code'         => $schedule->subjectAssignment?->subject?->code ?? '',
            'grade_level'          => $schedule->subjectAssignment?->grade_level ?? '',
            'room'                 => $schedule->room ?? 'TBA',
            'original_teacher_id'  => $origTeacherId,
            'original_teacher_name'=> $schedule->subjectAssignment?->teacher?->name ?? 'Unassigned',
        ];

        return $slotResult;
    }
}

