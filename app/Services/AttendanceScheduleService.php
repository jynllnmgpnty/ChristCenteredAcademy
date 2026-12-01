<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\ClassSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceScheduleService
{
    /**
     * Standard default school weekdays if a grade level has no ClassSchedule records yet.
     */
    public const DEFAULT_CLASS_DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    /**
     * Order of days for canonical sorting.
     */
    public const DAYS_ORDER = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    /**
     * Get the distinct days of the week when classes are scheduled for a grade level.
     * Queries ClassSchedule via SubjectAssignment in real-time.
     *
     * @param string $gradeLevel
     * @param int|null $schoolYearId
     * @return array<string>
     */
    public static function getScheduledDaysForGrade(string $gradeLevel, ?int $schoolYearId = null): array
    {
        $query = ClassSchedule::whereHas('subjectAssignment', function ($q) use ($gradeLevel, $schoolYearId) {
            $q->where('grade_level', $gradeLevel);
            if ($schoolYearId) {
                $q->where(function ($sq) use ($schoolYearId) {
                    $sq->where('school_year_id', $schoolYearId)
                       ->orWhereNull('school_year_id');
                });
            }
        });

        $days = $query->pluck('day_of_week')
            ->map(fn($d) => ucfirst(strtolower(trim($d))))
            ->unique()
            ->values()
            ->all();

        // If no schedule records exist yet for this grade, fallback to standard Monday-Friday
        if (empty($days)) {
            return self::DEFAULT_CLASS_DAYS;
        }

        // Sort canonical order
        $order = self::DAYS_ORDER;
        usort($days, function($a, $b) use ($order) {
            $posA = array_search($a, $order, true);
            $posB = array_search($b, $order, true);
            return ($posA !== false && $posB !== false) ? $posA <=> $posB : strcmp($a, $b);
        });

        return $days;
    }

    /**
     * Check if a grade level has custom schedule records defined in ClassSchedule.
     */
    public static function hasCustomSchedule(string $gradeLevel, ?int $schoolYearId = null): bool
    {
        return ClassSchedule::whereHas('subjectAssignment', function ($q) use ($gradeLevel, $schoolYearId) {
            $q->where('grade_level', $gradeLevel);
            if ($schoolYearId) {
                $q->where(function ($sq) use ($schoolYearId) {
                    $sq->where('school_year_id', $schoolYearId)
                       ->orWhereNull('school_year_id');
                });
            }
        })->exists();
    }

    /**
     * Retrieve a map of all no-class dates (holidays, academic breaks, inset days) within a date range.
     *
     * @return array<string, array{title: string, type: string}>
     */
    public static function getNoClassCalendarEvents(Carbon $startDate, Carbon $endDate): array
    {
        $startStr = $startDate->format('Y-m-d');
        $endStr = $endDate->format('Y-m-d');

        $events = CalendarEvent::where(function ($q) {
                $q->where('is_no_class', true)
                  ->orWhere('type', 'holiday');
            })
            ->whereDate('start_date', '<=', $endStr)
            ->where(function ($q) use ($startStr) {
                $q->whereDate('end_date', '>=', $startStr)
                  ->orWhere(function ($sub) use ($startStr) {
                      $sub->whereNull('end_date')
                          ->whereDate('start_date', '>=', $startStr);
                  });
            })
            ->get();

        $noClassDates = [];
        foreach ($events as $event) {
            $curr = $event->start_date ? $event->start_date->copy() : null;
            $end = $event->end_date ? $event->end_date->copy() : $curr;

            if ($curr) {
                while ($curr->lte($end)) {
                    $noClassDates[$curr->format('Y-m-d')] = [
                        'title' => $event->title,
                        'type'  => $event->type,
                    ];
                    $curr->addDay();
                }
            }
        }

        return $noClassDates;
    }

    /**
     * Inspect a specific date for a grade level / student.
     * Evaluates whether classes are held or excluded based on:
     * 1. School calendar holiday / no-class events
     * 2. Weekends
     * 3. ClassSchedule days of week
     *
     * @param Carbon|string $date
     * @param string $gradeLevel
     * @param int|null $schoolYearId
     * @return array
     */
    public static function evaluateClassDay(Carbon|string $date, string $gradeLevel, ?int $schoolYearId = null): array
    {
        $carbonDate = is_string($date) ? Carbon::parse($date) : $date->copy();
        $dateStr = $carbonDate->format('Y-m-d');
        $dayName = $carbonDate->format('l');
        $scheduledDays = self::getScheduledDaysForGrade($gradeLevel, $schoolYearId);
        $hasCustom = self::hasCustomSchedule($gradeLevel, $schoolYearId);

        // 1. Check School Calendar (Holiday / No-Class Event)
        $noClassEvents = self::getNoClassCalendarEvents($carbonDate->copy()->startOfDay(), $carbonDate->copy()->endOfDay());
        if (isset($noClassEvents[$dateStr])) {
            return [
                'has_class'       => false,
                'reason'          => 'holiday',
                'description'     => $noClassEvents[$dateStr]['title'],
                'event_title'     => $noClassEvents[$dateStr]['title'],
                'event_type'      => $noClassEvents[$dateStr]['type'],
                'day_name'        => $dayName,
                'scheduled_days'  => $scheduledDays,
                'is_weekend'      => $carbonDate->isWeekend(),
                'has_custom_sched'=> $hasCustom,
            ];
        }

        // 2. Check Weekend
        if ($carbonDate->isWeekend() && !in_array($dayName, $scheduledDays, true)) {
            return [
                'has_class'       => false,
                'reason'          => 'weekend',
                'description'     => 'Weekend (School Closed)',
                'event_title'     => null,
                'event_type'      => null,
                'day_name'        => $dayName,
                'scheduled_days'  => $scheduledDays,
                'is_weekend'      => true,
                'has_custom_sched'=> $hasCustom,
            ];
        }

        // 3. Check Student Class Schedule
        if (!in_array($dayName, $scheduledDays, true)) {
            return [
                'has_class'       => false,
                'reason'          => 'no_scheduled_class',
                'description'     => "No classes scheduled for {$gradeLevel} on {$dayName}s",
                'event_title'     => null,
                'event_type'      => null,
                'day_name'        => $dayName,
                'scheduled_days'  => $scheduledDays,
                'is_weekend'      => false,
                'has_custom_sched'=> $hasCustom,
            ];
        }

        // Has scheduled class
        return [
            'has_class'       => true,
            'reason'          => null,
            'description'     => "Regular class day for {$gradeLevel}",
            'event_title'     => null,
            'event_type'      => null,
            'day_name'        => $dayName,
            'scheduled_days'  => $scheduledDays,
            'is_weekend'      => false,
            'has_custom_sched'=> $hasCustom,
        ];
    }

    /**
     * Build the structured monthly calendar map for attendance monitoring views.
     * Integrates ClassSchedule and CalendarEvent so non-class days are properly tagged.
     *
     * @param Carbon $monthDate
     * @param string $gradeLevel
     * @param int|null $schoolYearId
     * @param Collection $attendances
     * @return array
     */
    public static function buildMonthCalendar(
        Carbon $monthDate,
        string $gradeLevel,
        ?int $schoolYearId,
        Collection $attendances
    ): array {
        $startOfMonth = $monthDate->copy()->startOfMonth();
        $endOfMonth = $monthDate->copy()->endOfMonth();
        $daysInMonth = $monthDate->daysInMonth;

        $scheduledDays = self::getScheduledDaysForGrade($gradeLevel, $schoolYearId);
        $noClassCalendar = self::getNoClassCalendarEvents($startOfMonth, $endOfMonth);

        $attendancesByDate = $attendances->keyBy(function ($item) {
            return $item->attendance_date instanceof Carbon 
                ? $item->attendance_date->format('Y-m-d') 
                : Carbon::parse($item->attendance_date)->format('Y-m-d');
        });

        $calendarDays = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $curr = $startOfMonth->copy()->day($day);
            $dateStr = $curr->format('Y-m-d');
            $dayName = $curr->format('l');
            $record = $attendancesByDate->get($dateStr);

            $isHoliday = isset($noClassCalendar[$dateStr]);
            $holidayTitle = $isHoliday ? $noClassCalendar[$dateStr]['title'] : null;

            $isWeekend = $curr->isWeekend();
            $isScheduledDay = in_array($dayName, $scheduledDays, true);

            // A day has class if it is a scheduled day, not a weekend (unless scheduled), and not a holiday/break
            $hasClass = $isScheduledDay && (!$isWeekend || in_array($dayName, $scheduledDays, true)) && !$isHoliday;

            $noClassReason = null;
            if (!$hasClass) {
                if ($isHoliday) {
                    $noClassReason = 'holiday';
                } elseif ($isWeekend) {
                    $noClassReason = 'weekend';
                } else {
                    $noClassReason = 'no_schedule';
                }
            }

            $calendarDays[] = [
                'day'             => $day,
                'date'            => $dateStr,
                'dayOfWeek'       => $curr->dayOfWeek, // 0 = Sunday, 6 = Saturday
                'dayName'         => $dayName,
                'isWeekend'       => $isWeekend,
                'isToday'         => $curr->isToday(),
                'isFuture'        => $curr->isFuture(),
                'hasClass'        => $hasClass,
                'isHoliday'       => $isHoliday,
                'holidayTitle'    => $holidayTitle,
                'noClassReason'   => $noClassReason, // 'holiday' | 'weekend' | 'no_schedule' | null
                'record'          => $record,
            ];
        }

        return $calendarDays;
    }
}
