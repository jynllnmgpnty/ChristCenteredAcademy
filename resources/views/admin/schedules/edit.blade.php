@extends('layouts.dashboard')

@section('title', 'Edit Class Schedule - Admin')
@section('page_title', 'Edit Class Schedule')

@section('content')
<div style="margin-bottom: var(--space-lg);">
    <a href="{{ route('admin.schedules.index') }}" class="portal-back-btn">
        <i data-lucide="arrow-left"></i>
        <span>Back to Class Schedules</span>
    </a>
</div>

<div class="card" style="max-width: 680px; background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 28px; box-shadow: 0 4px 16px rgba(7,9,90,0.04);">
    <div style="margin-bottom: 22px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9;">
        <h3 style="margin: 0 0 6px 0; font-family: var(--font-heading); color: #07095a; font-weight: 800; font-size: 1.25rem;">
            Edit Class Schedule Slot
        </h3>
        <p style="color: #64748b; margin: 0; font-size: 0.85rem;">
            Modify day of week, meeting time, or room for this teaching load. Updates immediately reflect in the student portal.
        </p>
    </div>

    @if(isset($errors) && $errors->any())
        <div style="background: #fef2f2; border: 1.5px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px;">
            <div style="font-weight: 800; color: #991b1b; font-size: 0.88rem; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="alert-circle" style="width: 16px; height: 16px; color: #cf0707;"></i>
                Please correct the following:
            </div>
            <ul style="color: #b91c1c; margin: 0 0 0 20px; font-size: 0.84rem; line-height: 1.5;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.schedules.update', $schedule) }}" method="POST">
        @csrf
        @method('PUT')

        {{-- Subject & Teacher Assignment Selection --}}
        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 700; color: #07095a; margin-bottom: 6px; font-size: 0.86rem;">
                Select Subject & Teacher Load <span style="color: #cf0707;">*</span>
            </label>
            <select name="subject_assignment_id" required style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; background: white; font-weight: 600;">
                @foreach($allAssignments as $assignment)
                    @php
                        $isSelected = old('subject_assignment_id', $schedule->subject_assignment_id) == $assignment->id;
                    @endphp
                    <option value="{{ $assignment->id }}" {{ $isSelected ? 'selected' : '' }}>
                        [{{ $assignment->grade_level }}] {{ $assignment->subject?->name }} — {{ $assignment->teacher?->name }} (A.Y. {{ $assignment->schoolYear?->name }})
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Day of the Week --}}
        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 700; color: #07095a; margin-bottom: 6px; font-size: 0.86rem;">
                Day of the Week <span style="color: #cf0707;">*</span>
            </label>
            <select name="day_of_week" required style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; background: white; font-weight: 600;">
                @foreach($daysOfWeek as $day)
                    <option value="{{ $day }}" {{ old('day_of_week', $schedule->day_of_week) == $day ? 'selected' : '' }}>
                        {{ $day }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Time Range (Start and End) --}}
        @php
            $startTimeFormatted = $schedule->start_time ? \Carbon\Carbon::parse($schedule->start_time)->format('H:i') : '07:00';
            $endTimeFormatted = $schedule->end_time ? \Carbon\Carbon::parse($schedule->end_time)->format('H:i') : '08:00';
        @endphp
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
            <div>
                <label style="display: block; font-weight: 700; color: #07095a; margin-bottom: 6px; font-size: 0.86rem;">
                    Start Time <span style="color: #cf0707;">*</span>
                </label>
                <input type="time" name="start_time" value="{{ old('start_time', $startTimeFormatted) }}" required style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; font-weight: 600;">
            </div>
            <div>
                <label style="display: block; font-weight: 700; color: #07095a; margin-bottom: 6px; font-size: 0.86rem;">
                    End Time <span style="color: #cf0707;">*</span>
                </label>
                <input type="time" name="end_time" value="{{ old('end_time', $endTimeFormatted) }}" required style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; font-weight: 600;">
            </div>
        </div>

        {{-- Room / Facility --}}
        <div style="margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <label style="font-weight: 700; color: #07095a; font-size: 0.86rem;">
                    Assigned Room or Shared Venue
                </label>
                <a href="{{ route('admin.rooms.index') }}" style="font-size: 0.78rem; font-weight: 700; color: #1d4ed8; text-decoration: none;">
                    + Manage Rooms &amp; Shared Venues
                </a>
            </div>
            @php
                $exclusiveRooms = isset($classrooms) ? $classrooms->where('is_shared', false) : collect();
                $sharedRooms = isset($classrooms) ? $classrooms->where('is_shared', true) : collect();
                $selectedRoom = old('room', $schedule->room);
                $knownRoomNames = isset($classrooms) ? $classrooms->pluck('room_number')->toArray() : [];
            @endphp
            <select name="room" style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; background: #fff;">
                <option value="">— Select Room or Venue —</option>
                @if($selectedRoom && !in_array($selectedRoom, $knownRoomNames))
                    <option value="{{ $selectedRoom }}" selected>{{ $selectedRoom }}</option>
                @endif
                @if($sharedRooms->isNotEmpty())
                    <optgroup label="For Everyone / Shared Venues (Multi-Class Allowed — No Room Conflict)">
                        @foreach($sharedRooms as $rm)
                            <option value="{{ $rm->room_number }}" {{ $selectedRoom === $rm->room_number ? 'selected' : '' }}>
                                {{ $rm->room_number }} (Shared — For Everyone)
                            </option>
                        @endforeach
                    </optgroup>
                @else
                    <optgroup label="For Everyone / Shared Venues (Multi-Class Allowed — No Room Conflict)">
                        <option value="Canteen" {{ $selectedRoom === 'Canteen' ? 'selected' : '' }}>Canteen (Shared — For Everyone)</option>
                        <option value="Ground Floor" {{ $selectedRoom === 'Ground Floor' ? 'selected' : '' }}>Ground Floor (Shared — For Everyone)</option>
                    </optgroup>
                @endif
                @if($exclusiveRooms->isNotEmpty())
                    <optgroup label="Exclusive Classrooms (1 Class at a Time — Conflict Checked)">
                        @foreach($exclusiveRooms as $rm)
                            <option value="{{ $rm->room_number }}" {{ $selectedRoom === $rm->room_number ? 'selected' : '' }}>
                                {{ $rm->room_number }}{{ $rm->grade_level ? ' (' . $rm->grade_level . ')' : '' }}
                            </option>
                        @endforeach
                    </optgroup>
                @else
                    <optgroup label="Exclusive Classrooms (1 Class at a Time — Conflict Checked)">
                        @foreach(['Room 101','Room 102','Room 103','Room 201','Room 202','Room 203','Room 204'] as $defRm)
                            <option value="{{ $defRm }}" {{ $selectedRoom === $defRm ? 'selected' : '' }}>{{ $defRm }}</option>
                        @endforeach
                    </optgroup>
                @endif
            </select>
        </div>

        {{-- Form Actions --}}
        <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid #f1f5f9;">
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline" style="padding: 10px 20px;">
                Cancel
            </a>
            <button type="submit" class="btn btn-navy" style="padding: 10px 24px; font-weight: 800;">
                <i data-lucide="check" style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;"></i>
                Update Class Schedule
            </button>
        </div>
    </form>
</div>
@endsection
