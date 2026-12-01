@extends('layouts.dashboard')

@section('title', 'School Calendar - Admin')
@section('page_title', 'Academic Calendar & Events Engine')

@section('content')
<style>
    .calendar-container {
        display: grid;
        grid-template-columns: 3fr 1fr;
        gap: var(--space-xl);
    }
    
    @media (max-width: 992px) {
        .calendar-container {
            grid-template-columns: 1fr;
        }
    }
    
    .stats-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    @media (max-width: 768px) {
        .stats-card-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
    }

    @media (max-width: 480px) {
        .stats-card-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Top Toolbar */
    .calendar-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 24px;
        background: #ffffff;
        padding: 16px 20px;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.03);
    }

    .calendar-filter-form {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }

    .calendar-filter-label {
        font-weight: 700;
        color: #07095a;
        font-size: 0.9rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .calendar-select {
        padding: 9px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.9rem;
        font-weight: 600;
        color: #0f172a;
        background: #f8fafc;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .calendar-select:focus {
        outline: none;
        border-color: #143a91;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(20, 58, 145, 0.12);
    }

    .cal-btn-primary {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: #ffffff !important;
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        font-size: 0.9rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.18);
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .cal-btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.28);
        color: #ffffff !important;
    }

    @media (max-width: 640px) {
        .calendar-toolbar {
            flex-direction: column;
            align-items: stretch;
            padding: 14px;
        }

        .calendar-filter-form {
            width: 100%;
            flex-direction: column;
            align-items: stretch;
        }

        .calendar-select {
            width: 100%;
        }

        .cal-btn-primary {
            width: 100%;
            justify-content: center;
        }
    }

    /* Legend Card */
    .calendar-legend-card {
        background: white;
        border-radius: var(--radius-md);
        border: 1px solid var(--gray-200);
        padding: var(--space-lg);
    }

    @media (min-width: 993px) {
        .calendar-legend-card {
            position: sticky;
            top: 20px;
        }
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: var(--space-sm);
        margin-bottom: var(--space-md);
        padding-bottom: var(--space-xs);
        border-bottom: 1px solid var(--gray-100);
    }

    .legend-badge {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .badge-holiday {
        background: #fdf2f2;
        color: #de350b;
        border: 1px solid #ffbdad;
    }

    .badge-inset {
        background: #fffdf5;
        color: #d97706;
        border: 1px solid #fde68a;
    }

    .badge-exam {
        background: #f0f7ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }

    .badge-wellness {
        background: #fdf2f8;
        color: #9d174d;
        border: 1px solid #fbcfe8;
    }

    .badge-event {
        background: #f8fafc;
        color: #07095a;
        border: 1px solid #cbd5e1;
    }

    /* Month Section */
    .month-section {
        background: white;
        border-radius: var(--radius-md);
        border: 1px solid var(--gray-200);
        padding: var(--space-lg);
        margin-bottom: var(--space-xl);
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
    }

    .month-header {
        border-bottom: 2px solid var(--gold-light);
        padding-bottom: var(--space-sm);
        margin-bottom: var(--space-md);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .month-title {
        color: var(--navy-dark);
        font-size: 1.3rem;
        font-weight: 800;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Event Row */
    .event-item-row {
        display: grid;
        grid-template-columns: 38px 180px 1fr auto auto;
        align-items: center;
        gap: 16px;
        padding: 14px 16px;
        border-bottom: 1px solid var(--gray-100);
        transition: background 0.15s ease;
        border-radius: 8px;
    }

    .event-item-row:hover {
        background: #f8fafc;
    }

    .event-date {
        font-size: 0.88rem;
        color: #475569;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .event-title-desc h4 {
        margin: 0 0 3px 0;
        color: var(--navy-dark);
        font-size: 0.98rem;
        font-weight: 800;
        line-height: 1.3;
    }

    .event-title-desc p {
        margin: 0;
        color: #64748b;
        font-size: 0.84rem;
        line-height: 1.4;
    }

    .days-badge-indicator {
        background: #e0e7ff;
        color: #143a91;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        text-align: center;
        white-space: nowrap;
        display: inline-block;
    }

    .event-actions-col {
        display: flex;
        gap: 8px;
        align-items: center;
        justify-content: flex-end;
    }

    /* Responsive Actions */
    .cal-btn-edit {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8 !important;
        font-weight: 700;
        font-size: 0.8rem;
        padding: 6px 12px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
        min-height: 32px;
    }

    .cal-btn-edit:hover {
        background: #1d4ed8;
        color: #ffffff !important;
        border-color: #1d4ed8;
        box-shadow: 0 2px 8px rgba(29, 78, 216, 0.25);
        transform: translateY(-1px);
    }

    .cal-btn-delete {
        background: #fff1f2;
        border: 1px solid #fecdd3;
        color: #e11d48 !important;
        font-weight: 700;
        font-size: 0.8rem;
        padding: 6px 12px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: all 0.15s ease;
        min-height: 32px;
    }

    .cal-btn-delete:hover {
        background: #e11d48;
        color: #ffffff !important;
        border-color: #e11d48;
        box-shadow: 0 2px 8px rgba(225, 29, 72, 0.25);
        transform: translateY(-1px);
    }

    /* Responsive Event Card on Mobile / Tablet */
    @media (max-width: 900px) {
        .event-item-row {
            grid-template-columns: 38px 1fr auto;
            gap: 12px;
        }

        .event-date-cell {
            grid-column: 2;
        }

        .event-days-cell {
            grid-column: 3;
            text-align: right;
        }

        .event-title-desc {
            grid-column: 1 / -1;
            padding-left: 50px;
        }

        .event-actions-col {
            grid-column: 1 / -1;
            justify-content: flex-end;
            padding-top: 6px;
            border-top: 1px dashed #f1f5f9;
        }
    }

    @media (max-width: 640px) {
        .event-item-row {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
            padding: 14px;
            border: 1px solid #e2e8f0;
            margin-bottom: 12px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .event-mobile-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .event-mobile-badge-date {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .event-title-desc {
            padding-left: 0 !important;
        }

        .event-actions-col {
            display: flex;
            gap: 8px;
            width: 100%;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }

        .cal-btn-edit,
        .cal-btn-delete {
            flex: 1;
            justify-content: center;
            min-height: 38px;
        }
    }

    .progress-bar-container {
        background: var(--gray-200);
        border-radius: 10px;
        height: 12px;
        overflow: hidden;
        margin-top: var(--space-xs);
    }

    .progress-bar-fill {
        background: linear-gradient(90deg, var(--gold-primary), var(--gold-dark));
        height: 100%;
        border-radius: 10px;
        transition: width 0.5s ease-out;
    }
</style>

<div class="stats-card-grid">
    <div class="dashboard-stat" style="border-left: 4px solid var(--gold-primary);">
        <div class="dashboard-stat-label">
            <i data-lucide="calendar-days" style="width:18px;height:18px;color:var(--gold-dark);"></i>
            <span>Tallied School Days</span>
        </div>
        <div class="dashboard-stat-value">{{ $stats['actual_tallied'] }} / {{ $stats['total_target'] }} Days</div>
        <div class="progress-bar-container">
            <div class="progress-bar-fill" style="width: {{ min(100, ($stats['actual_tallied'] / max(1, $stats['total_target'])) * 100) }}%;"></div>
        </div>
    </div>
    
    <div class="dashboard-stat" style="border-left: 4px solid #de350b;">
        <div class="dashboard-stat-label">
            <i data-lucide="x-circle" style="width:18px;height:18px;color:#de350b;"></i>
            <span>Holidays (No Class)</span>
        </div>
        <div class="dashboard-stat-value">{{ $stats['holidays_count'] }}</div>
    </div>
    
    <div class="dashboard-stat" style="border-left: 4px solid #1d4ed8;">
        <div class="dashboard-stat-label">
            <i data-lucide="award" style="width:18px;height:18px;color:#1d4ed8;"></i>
            <span>Term Examinations</span>
        </div>
        <div class="dashboard-stat-value">{{ $stats['exams_count'] }}</div>
    </div>

    <div class="dashboard-stat" style="border-left: 4px solid #d97706;">
        <div class="dashboard-stat-label">
            <i data-lucide="users" style="width:18px;height:18px;color:#d97706;"></i>
            <span>INSETS / Co-Curricular</span>
        </div>
        <div class="dashboard-stat-value">{{ $stats['insets_count'] }}</div>
    </div>

    <div class="dashboard-stat" style="border-left: 4px solid #9d174d;">
        <div class="dashboard-stat-label">
            <i data-lucide="heart-pulse" style="width:18px;height:18px;color:#9d174d;"></i>
            <span>Wellness Breaks</span>
        </div>
        <div class="dashboard-stat-value">{{ $stats['wellness_count'] ?? 0 }}</div>
    </div>
</div>

{{-- Responsive Toolbar --}}
<div class="calendar-toolbar">
    <form method="GET" action="{{ route('admin.calendar.index') }}" class="calendar-filter-form">
        <label for="school_year_id" class="calendar-filter-label">
            <i data-lucide="filter" style="width:16px;height:16px;color:#143a91;"></i>
            <span>Academic Year</span>
        </label>
        <select id="school_year_id" name="school_year_id" onchange="this.form.submit()" class="calendar-select">
            @foreach($schoolYears as $year)
                <option value="{{ $year->id }}" @selected($selectedSchoolYear == $year->id)>{{ $year->name }}{{ $year->is_current ? ' (Current)' : '' }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('admin.calendar.create') }}" class="cal-btn-primary">
        <i data-lucide="plus-circle" style="width:18px;height:18px;"></i>
        <span>Add Calendar Event</span>
    </a>
</div>

<div class="calendar-container">
    {{-- Left Side: Chronological Monthly Lists --}}
    <div>
        @forelse($groupedEvents as $monthYear => $monthEvents)
            <div class="month-section">
                <div class="month-header">
                    <h3 class="month-title">{{ $monthYear }}</h3>
                    <span style="font-weight: 700; color: #143a91; font-size: 0.88rem; background: #e0e7ff; padding: 4px 12px; border-radius: 20px;">
                        {{ $monthEvents->count() }} Event{{ $monthEvents->count() > 1 ? 's' : '' }}
                    </span>
                </div>
                
                <div style="display: flex; flex-direction: column;">
                    @foreach($monthEvents as $event)
                        <div class="event-item-row">
                            {{-- Legend Symbol Badge --}}
                            <div>
                                @if($event->type === 'holiday')
                                    <div class="legend-badge badge-holiday" title="Holiday / No Classes">X</div>
                                @elseif($event->type === 'inset')
                                    <div class="legend-badge badge-inset" title="INSET / Co-Curricular">Π</div>
                                @elseif($event->type === 'exam')
                                    <div class="legend-badge badge-exam" title="Quarter Exam">▲</div>
                                @elseif($event->type === 'wellness')
                                    <div class="legend-badge badge-wellness" title="Wellness Break">O</div>
                                @else
                                    <div class="legend-badge badge-event" title="Event / Activity">●</div>
                                @endif
                            </div>

                            {{-- Date --}}
                            <div class="event-date event-date-cell">
                                <i data-lucide="calendar" style="width: 14px; height: 14px; color: #64748b; flex-shrink: 0;"></i>
                                <span>{{ $event->formatted_date_range }}</span>
                            </div>
                            
                            {{-- Title and description --}}
                            <div class="event-title-desc">
                                <h4>{{ $event->title }}</h4>
                                @if($event->description)
                                    <p>{{ $event->description }}</p>
                                @endif
                            </div>
                            
                            {{-- Days count --}}
                            <div class="event-days-cell">
                                @if($event->school_days_count > 0)
                                    <span class="days-badge-indicator">+{{ $event->school_days_count }} day(s)</span>
                                @else
                                    <span style="color: #94a3b8; font-size: 0.8rem; font-style: italic;">No classes</span>
                                @endif
                            </div>

                            {{-- Actions --}}
                            <div class="event-actions-col">
                                <a href="{{ route('admin.calendar.edit', $event) }}" class="cal-btn-edit" title="Edit Event">
                                    <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i>
                                    <span>Edit</span>
                                </a>
                                <form method="POST" action="{{ route('admin.calendar.destroy', $event) }}" onsubmit="return confirm('Are you sure you want to delete this calendar event?');" style="margin: 0; display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cal-btn-delete" title="Delete Event">
                                        <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                        <span>Delete</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 48px 24px; text-align: center; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
                <i data-lucide="calendar-x" style="width: 48px; height: 48px; color: #94a3b8; margin-bottom: 14px;"></i>
                <h3 style="color: #07095a; font-weight: 800; margin-bottom: 6px;">No Calendar Events Scheduled</h3>
                <p style="color: #64748b; font-size: 0.95rem; margin-bottom: 20px;">There are no academic events or holidays registered for this school year yet.</p>
                <a href="{{ route('admin.calendar.create') }}" class="cal-btn-primary">
                    <i data-lucide="plus-circle" style="width: 18px; height: 18px;"></i>
                    <span>Add First Calendar Event</span>
                </a>
            </div>
        @endforelse
    </div>
    
    {{-- Right Side: Legend & Metric Panel --}}
    <div>
        <div class="calendar-legend-card">
            <h3 style="margin-top: 0; color: var(--navy-dark); border-bottom: 2px solid var(--gold-primary); padding-bottom: 10px; margin-bottom: var(--space-md); font-size: 1.15rem; font-weight: 800;">Calendar Legend</h3>
            
            <div class="legend-item">
                <div class="legend-badge badge-holiday">X</div>
                <div>
                    <strong style="color: #de350b; font-size: 0.9rem;">Holidays / No Classes</strong>
                    <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">National, city, or special non-working days.</p>
                </div>
            </div>

            <div class="legend-item">
                <div class="legend-badge badge-exam">▲</div>
                <div>
                    <strong style="color: #1d4ed8; font-size: 0.9rem;">Term Examinations</strong>
                    <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">1st, 2nd, and 3rd Term periodical examinations.</p>
                </div>
            </div>
            
            <div class="legend-item">
                <div class="legend-badge badge-inset">Π</div>
                <div>
                    <strong style="color: #d97706; font-size: 0.9rem;">INSET / Co-Curricular</strong>
                    <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Teacher development, workshops, and student training.</p>
                </div>
            </div>

            <div class="legend-item">
                <div class="legend-badge badge-wellness">O</div>
                <div>
                    <strong style="color: #9d174d; font-size: 0.9rem;">Wellness Break</strong>
                    <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Scheduled wellness break for pupils and teachers.</p>
                </div>
            </div>

            <div class="legend-item" style="border: none;">
                <div class="legend-badge badge-event">●</div>
                <div>
                    <strong style="color: var(--navy-dark); font-size: 0.9rem;">School Activities</strong>
                    <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Assemblies, fellowships, and campus celebrations.</p>
                </div>
            </div>
            
            <div style="background: #f8fafc; border-radius: 10px; padding: 14px; margin-top: 18px; text-align: center; border: 1px solid #e2e8f0;">
                <i data-lucide="info" style="width: 18px; height: 18px; color: #143a91; margin-bottom: 6px;"></i>
                <p style="margin: 0; font-size: 0.82rem; color: #475569; line-height: 1.45;">
                    The Academic Year establishes an official institutional threshold of exactly <strong>201 Total School Days</strong> across 3 Terms.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
