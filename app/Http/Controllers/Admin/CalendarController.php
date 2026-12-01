<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\SchoolYear;
use App\Services\AuditLogger;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        // Target school days count is 201 Days (Official SY 2026-2027 Calendar)
        $targetSchoolDays = 201;

        // Fetch all events sorted chronologically
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        $selectedSchoolYear = $request->integer('school_year_id') ?: SchoolYear::where('is_current', true)->value('id');
        $events = CalendarEvent::with('schoolYear')
            ->when($selectedSchoolYear, fn ($query) => $query->where('school_year_id', $selectedSchoolYear))
            ->orderBy('start_date', 'asc')->get();

        // Calculate total tracked days
        $actualSchoolDays = CalendarEvent::sum('school_days_count');

        // Stats summary
        $stats = [
            'total_target' => $targetSchoolDays,
            'actual_tallied' => $actualSchoolDays,
            'holidays_count' => CalendarEvent::where('type', 'holiday')->count(),
            'exams_count' => CalendarEvent::where('type', 'exam')->count(),
            'insets_count' => CalendarEvent::where('type', 'inset')->count(),
            'wellness_count' => CalendarEvent::where('type', 'wellness')->count(),
        ];

        // Filter events by month for a high-fidelity visual breakdown
        $groupedEvents = $events->groupBy(function ($event) {
            return Carbon::parse($event->start_date)->format('F Y');
        });

        return view('admin.calendar.index', compact('stats', 'groupedEvents', 'events', 'schoolYears', 'selectedSchoolYear'));
    }

    public function create()
    {
        return view('admin.calendar.form', [
            'event' => new CalendarEvent(['is_no_class' => false, 'school_days_count' => 1]),
            'schoolYears' => SchoolYear::orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $event = CalendarEvent::create($this->validated($request));
        AuditLogger::log('CALENDAR_EVENT_CREATED', "Created calendar event '{$event->title}'.", ['event_id' => $event->id]);

        return redirect()->route('admin.calendar.index', ['school_year_id' => $event->school_year_id])
            ->with('success', 'Calendar event created successfully.');
    }

    public function edit(CalendarEvent $calendar)
    {
        return view('admin.calendar.form', [
            'event' => $calendar,
            'schoolYears' => SchoolYear::orderByDesc('start_date')->get(),
        ]);
    }

    public function update(Request $request, CalendarEvent $calendar)
    {
        $calendar->update($this->validated($request));
        AuditLogger::log('CALENDAR_EVENT_UPDATED', "Updated calendar event '{$calendar->title}'.", ['event_id' => $calendar->id]);

        return redirect()->route('admin.calendar.index', ['school_year_id' => $calendar->school_year_id])
            ->with('success', 'Calendar event updated successfully.');
    }

    public function destroy(CalendarEvent $calendar)
    {
        $schoolYearId = $calendar->school_year_id;
        $title = $calendar->title;
        $calendar->delete();
        AuditLogger::log('CALENDAR_EVENT_DELETED', "Deleted calendar event '{$title}'.", ['event_id' => $calendar->id]);

        return redirect()->route('admin.calendar.index', ['school_year_id' => $schoolYearId])
            ->with('success', 'Calendar event deleted successfully.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'school_year_id' => ['required', 'exists:school_years,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'type' => ['required', 'in:holiday,inset,exam,wellness,event'],
            'is_no_class' => ['boolean'],
            'school_days_count' => ['required', 'integer', 'min:0', 'max:366'],
        ]) + ['is_no_class' => $request->boolean('is_no_class')];
    }
}
