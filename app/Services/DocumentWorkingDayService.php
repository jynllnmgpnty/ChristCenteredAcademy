<?php

namespace App\Services;

use App\Models\CalendarEvent;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DocumentWorkingDayService
{
    protected ?Collection $holidayEvents = null;

    /**
     * Get or cached list of holidays and no-class events.
     */
    public function getHolidayEvents(): Collection
    {
        if ($this->holidayEvents === null) {
            $this->holidayEvents = CalendarEvent::where('is_no_class', true)
                ->orWhere('type', 'holiday')
                ->get();
        }

        return $this->holidayEvents;
    }

    /**
     * Set explicit holidays collection (useful for testing or specific scopes).
     */
    public function setHolidayEvents(Collection $events): self
    {
        $this->holidayEvents = $events;
        return $this;
    }

    /**
     * Refresh the cached events from database.
     */
    public function refreshEvents(): void
    {
        $this->holidayEvents = null;
    }

    /**
     * Determine if a specific date is an official school working day.
     * (Monday through Friday, excluding weekends and official school holidays/no-class days).
     */
    public function isWorkingDay(Carbon $date): bool
    {
        if ($date->isWeekend()) {
            return false;
        }

        $checkDate = $date->copy()->startOfDay();
        $holidays = $this->getHolidayEvents();

        foreach ($holidays as $event) {
            $start = $event->start_date ? Carbon::parse($event->start_date)->startOfDay() : null;
            $end = $event->end_date ? Carbon::parse($event->end_date)->startOfDay() : $start;

            if ($start && $checkDate->gte($start) && $checkDate->lte($end)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Advance a starting date by a specific number of working days.
     * Skips Saturdays, Sundays, and school calendar holidays.
     */
    public function addWorkingDays(Carbon $startDate, int $days): Carbon
    {
        $cursor = $startDate->copy()->startOfDay();
        $daysToAdd = max(1, $days);
        $counted = 0;

        while ($counted < $daysToAdd) {
            $cursor->addDay();
            if ($this->isWorkingDay($cursor)) {
                $counted++;
            }
        }

        return $cursor;
    }

    /**
     * Calculate actual working days elapsed between two timestamps.
     */
    public function calculateWorkingDaysBetween(Carbon $start, Carbon $end): float
    {
        if ($end->lt($start)) {
            return 0.0;
        }

        $cursor = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        // If on the exact same day
        if ($cursor->equalTo($endDay)) {
            if (!$this->isWorkingDay($cursor)) {
                return 0.0;
            }
            $hours = $start->diffInHours($end);
            return max(0.25, round(min(1.0, $hours / 8.0), 2));
        }

        $workingDays = 0;
        // Count intermediate working days
        while ($cursor->lt($endDay)) {
            $cursor->addDay();
            if ($this->isWorkingDay($cursor)) {
                $workingDays++;
            }
        }

        return (float) max(1.0, $workingDays);
    }

    /**
     * Get any holidays falling between start and end dates.
     */
    public function getHolidaysBetween(Carbon $start, Carbon $end): Collection
    {
        $startDate = $start->copy()->startOfDay();
        $endDate = $end->copy()->startOfDay();

        return $this->getHolidayEvents()->filter(function ($event) use ($startDate, $endDate) {
            $eStart = $event->start_date ? Carbon::parse($event->start_date)->startOfDay() : null;
            $eEnd = $event->end_date ? Carbon::parse($event->end_date)->startOfDay() : $eStart;

            if (!$eStart) {
                return false;
            }

            return ($eStart->lte($endDate) && $eEnd->gte($startDate));
        })->values();
    }
}

