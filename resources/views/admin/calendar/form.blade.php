@extends('layouts.dashboard')

@section('title', ($event->exists ? 'Edit' : 'Add') . ' Calendar Event - Admin')
@section('page_title', ($event->exists ? 'Edit' : 'Add') . ' School Calendar Event')

@section('content')
<style>
    .cal-form-card {
        max-width: 820px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 32px;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
        margin: 0 auto;
    }

    .cal-form-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 24px;
        padding-bottom: 16px;
        border-bottom: 1px solid #f1f5f9;
    }

    .cal-form-title {
        font-size: 1.25rem;
        font-weight: 800;
        color: #07095a;
        margin: 0;
    }

    .cal-back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.85rem;
        font-weight: 700;
        color: #64748b;
        text-decoration: none;
        transition: color 0.15s ease;
    }

    .cal-back-link:hover {
        color: #143a91;
    }

    .cal-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .cal-form-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .cal-form-group.full-width {
        grid-column: 1 / -1;
    }

    .cal-form-label {
        font-size: 0.88rem;
        font-weight: 700;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .cal-form-label .required-indicator {
        color: #dc2626;
    }

    .cal-form-label .optional-indicator {
        color: #64748b;
        font-weight: 500;
        font-size: 0.8rem;
    }

    .cal-form-input,
    .cal-form-select,
    .cal-form-textarea {
        width: 100%;
        padding: 10px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.92rem;
        font-weight: 500;
        color: #0f172a;
        background: #f8fafc;
        transition: all 0.2s ease;
        font-family: inherit;
        box-sizing: border-box;
    }

    .cal-form-input:focus,
    .cal-form-select:focus,
    .cal-form-textarea:focus {
        outline: none;
        border-color: #143a91;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(20, 58, 145, 0.12);
    }

    .cal-checkbox-card {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        background: #f8fafc;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.15s ease;
        margin-top: 4px;
    }

    .cal-checkbox-card:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
    }

    .cal-checkbox-card input[type="checkbox"] {
        width: 18px;
        height: 18px;
        accent-color: #143a91;
        cursor: pointer;
    }

    .cal-checkbox-card span {
        font-size: 0.88rem;
        font-weight: 600;
        color: #334155;
    }

    /* Actions Bar */
    .cal-form-actions {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        align-items: center;
        margin-top: 28px;
        padding-top: 20px;
        border-top: 1px solid #e2e8f0;
    }

    .cal-btn-cancel {
        background: #f1f5f9;
        border: 1.5px solid #cbd5e1;
        color: #475569 !important;
        font-weight: 700;
        padding: 10px 22px;
        border-radius: 10px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-size: 0.9rem;
        transition: all 0.2s ease;
        min-height: 42px;
    }

    .cal-btn-cancel:hover {
        background: #e2e8f0;
        color: #0f172a !important;
        border-color: #94a3b8;
    }

    .cal-btn-submit {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: #ffffff !important;
        border: none;
        font-weight: 700;
        padding: 10px 26px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 0.9rem;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.2);
        transition: all 0.2s ease;
        min-height: 42px;
    }

    .cal-btn-submit:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(7, 9, 90, 0.3);
    }

    @media (max-width: 640px) {
        .cal-form-card {
            padding: 20px 16px;
            border-radius: 12px;
        }

        .cal-form-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .cal-form-actions {
            flex-direction: column-reverse;
            gap: 10px;
        }

        .cal-btn-cancel,
        .cal-btn-submit {
            width: 100%;
        }
    }
</style>

<div class="cal-form-card">
    <div class="cal-form-header">
        <div>
            <h2 class="cal-form-title">{{ $event->exists ? 'Edit Calendar Event' : 'Add Calendar Event' }}</h2>
            <p style="margin: 3px 0 0; font-size: 0.85rem; color: #64748b;">Configure official academic schedules, examination blocks, or holidays.</p>
        </div>
        <a href="{{ route('admin.calendar.index') }}" class="cal-back-link">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
            <span>Back to Calendar</span>
        </a>
    </div>

    @if($errors->any())
        <div style="background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px;">
            <div style="font-weight: 700; font-size: 0.88rem; margin-bottom: 4px; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="alert-circle" style="width: 16px; height: 16px;"></i>
                <span>Please correct the errors below:</span>
            </div>
            <ul style="margin: 0; padding-left: 20px; font-size: 0.84rem;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $event->exists ? route('admin.calendar.update', $event) : route('admin.calendar.store') }}">
        @csrf
        @if($event->exists) @method('PUT') @endif

        <div class="cal-form-grid">
            {{-- School Year --}}
            <div class="cal-form-group">
                <label for="school_year_id" class="cal-form-label">
                    <span>School Year</span>
                    <span class="required-indicator">*</span>
                </label>
                <select id="school_year_id" name="school_year_id" required class="cal-form-select">
                    @foreach($schoolYears as $year)
                        <option value="{{ $year->id }}" @selected(old('school_year_id', $event->school_year_id) == $year->id)>
                            {{ $year->name }}{{ $year->is_current ? ' (Current)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Event Type --}}
            <div class="cal-form-group">
                <label for="type" class="cal-form-label">
                    <span>Event Type</span>
                    <span class="required-indicator">*</span>
                </label>
                <select id="type" name="type" required class="cal-form-select">
                    @foreach(['holiday' => 'Holiday (No Class)', 'inset' => 'INSET / Co-Curricular', 'exam' => 'Periodical Examination', 'wellness' => 'Wellness Break', 'event' => 'School Activity'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('type', $event->type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Title --}}
            <div class="cal-form-group full-width">
                <label for="title" class="cal-form-label">
                    <span>Event Title</span>
                    <span class="required-indicator">*</span>
                </label>
                <input id="title" type="text" name="title" value="{{ old('title', $event->title) }}" required maxlength="255" placeholder="e.g. 1st Term Periodical Examinations, Ninoy Aquino Day" class="cal-form-input">
            </div>

            {{-- Start Date --}}
            <div class="cal-form-group">
                <label for="start_date" class="cal-form-label">
                    <span>Start Date</span>
                    <span class="required-indicator">*</span>
                </label>
                <input id="start_date" type="date" name="start_date" value="{{ old('start_date', optional($event->start_date)->format('Y-m-d')) }}" required class="cal-form-input">
            </div>

            {{-- End Date --}}
            <div class="cal-form-group">
                <label for="end_date" class="cal-form-label">
                    <span>End Date</span>
                    <span class="optional-indicator">(optional for multi-day events)</span>
                </label>
                <input id="end_date" type="date" name="end_date" value="{{ old('end_date', optional($event->end_date)->format('Y-m-d')) }}" class="cal-form-input">
            </div>

            {{-- School Days Count --}}
            <div class="cal-form-group">
                <label for="school_days_count" class="cal-form-label">
                    <span>School Days Count</span>
                    <span class="required-indicator">*</span>
                </label>
                <input id="school_days_count" type="number" name="school_days_count" value="{{ old('school_days_count', $event->school_days_count ?? 0) }}" min="0" max="366" required class="cal-form-input">
                <span style="font-size: 0.78rem; color: #64748b;">Set to 0 if this date does not count towards total school days.</span>
            </div>

            {{-- No Classes Checkbox --}}
            <div class="cal-form-group" style="justify-content: flex-end;">
                <label class="cal-checkbox-card">
                    <input type="checkbox" name="is_no_class" value="1" @checked(old('is_no_class', $event->is_no_class))>
                    <span>No classes on this scheduled date</span>
                </label>
            </div>

            {{-- Description --}}
            <div class="cal-form-group full-width">
                <label for="description" class="cal-form-label">
                    <span>Description & Notes</span>
                    <span class="optional-indicator">(optional)</span>
                </label>
                <textarea id="description" name="description" rows="4" maxlength="5000" placeholder="Provide extra context, schedule reminders, or DepEd order memorandum reference..." class="cal-form-textarea">{{ old('description', $event->description) }}</textarea>
            </div>
        </div>

        <div class="cal-form-actions">
            <a href="{{ route('admin.calendar.index') }}" class="cal-btn-cancel">
                <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                <span>Cancel</span>
            </a>
            <button type="submit" class="cal-btn-submit">
                <i data-lucide="check" style="width: 16px; height: 16px;"></i>
                <span>{{ $event->exists ? 'Save Changes' : 'Create Event' }}</span>
            </button>
        </div>
    </form>
</div>
@endsection
