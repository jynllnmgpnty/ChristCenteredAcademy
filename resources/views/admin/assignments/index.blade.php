@extends('layouts.dashboard')

@section('title', 'Manage Teaching Loads - Admin')
@section('page_title', 'Faculty Teaching Loads & Course Assignments')

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px;">
    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Faculty Load Registry</span>
            </div>
            <h1 class="admin-hero-title">Faculty Teaching Loads</h1>
            <p class="admin-hero-subtitle">
                Link instructors to academic courses, assign grading authority, and generate timetable schedule slots.
            </p>
        </div>
        <div class="admin-hero-actions">
            <a href="{{ route('admin.curriculum.index') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="layers" style="color: #ffde1b;"></i> <span>Unified Curriculum &amp; Schedule Hub</span>
            </a>
            <a href="{{ route('admin.assignments.create') }}" class="btn btn-hero-gold btn-sm">
                <i data-lucide="plus"></i> <span>Add Teaching Load</span>
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card" style="padding: 16px 20px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <form action="{{ route('admin.assignments.index') }}" method="GET" style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
            <div class="admin-search-box" style="flex: 2; min-width: 240px; position: relative;">
                <i data-lucide="search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #94a3b8; pointer-events: none; z-index: 2;"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by faculty name or subject..." class="admin-search-input" data-auto-search="true">
            </div>
            <div style="flex: 1; min-width: 180px;">
                <select name="grade_level" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                    <option value="">All Grade Levels</option>
                    @foreach($gradeLevels as $level)
                        <option value="{{ $level }}" {{ request('grade_level') == $level ? 'selected' : '' }}>{{ $level }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-navy btn-sm" style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; font-weight: 700;">
                    <i data-lucide="filter" style="width: 15px; height: 15px;"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'grade_level']))
                    <a href="{{ route('admin.assignments.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; justify-content: center; padding: 10px 14px;" title="Clear Filters">
                        <i data-lucide="rotate-ccw" style="width: 15px; height: 15px;"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Main Assignments Table --}}
    <div class="card" style="padding: 24px;">
        @if($assignments->count() > 0)
            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: collapse; min-width: 720px; font-size: 0.88rem;">
                        <thead>
                            <tr>
                                <th style="padding: 14px 16px;">Assigned Teacher</th>
                                <th style="padding: 14px 16px;">Subject Name</th>
                                <th style="padding: 14px 16px;">Grade Level</th>
                                <th style="padding: 14px 16px;">School Year</th>
                                <th style="padding: 14px 16px; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assignments as $assignment)
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;">
                                <td style="padding: 14px 16px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        @if($assignment->teacher?->avatar_url)
                                            <img src="{{ $assignment->teacher->avatar_url }}" alt="{{ $assignment->teacher->name }}" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid #ffde1b; flex-shrink: 0;">
                                            <div style="display: none; width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; align-items: center; justify-content: center; font-weight: 800; font-size: 0.8rem; border: 2px solid #ffde1b; flex-shrink: 0;">
                                                {{ substr($assignment->teacher?->first_name ?? $assignment->teacher?->name ?? 'T', 0, 1) }}
                                            </div>
                                        @else
                                            <div style="width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.8rem; border: 2px solid #ffde1b; flex-shrink: 0;">
                                                {{ substr($assignment->teacher?->first_name ?? $assignment->teacher?->name ?? 'T', 0, 1) }}
                                            </div>
                                        @endif
                                        <div style="font-weight: 800; color: #07095a;">
                                            {{ $assignment->teacher?->name ?? ($assignment->teacher_id ? '(Deleted Teacher)' : 'Unassigned Teacher') }}
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 14px 16px; font-weight: 700; color: #1e293b;">
                                    {{ $assignment->subject?->name ?? '(Deleted Subject)' }}
                                </td>
                                <td style="padding: 14px 16px;">
                                    <span class="admin-badge" style="background: rgba(7, 9, 90, 0.08); color: #07095a; border: 1px solid rgba(7, 9, 90, 0.15);">
                                        {{ $assignment->grade_level }}
                                    </span>
                                </td>
                                <td style="padding: 14px 16px; color: #64748b;">
                                    {{ $assignment->schoolYear->name ?? '—' }}
                                </td>
                                <td style="padding: 14px 16px; text-align: right; white-space: nowrap;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end; align-items: center;">
                                        <a href="{{ route('admin.schedules.create', ['subject_assignment_id' => $assignment->id]) }}" class="btn btn-navy btn-sm" style="padding: 6px 12px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;" title="Add schedule slot">
                                            <i data-lucide="calendar-plus" style="width: 13px; height: 13px; color: #ffde1b;"></i> + Schedule
                                        </a>
                                        <a href="{{ route('admin.assignments.edit', $assignment) }}" class="btn btn-gold btn-sm" style="padding: 6px 12px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                            <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                                        </a>
                                        <form action="{{ route('admin.assignments.destroy', $assignment) }}" method="POST" style="display:inline-block; margin: 0;" onsubmit="return confirm('Delete this teaching load?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm" style="background: transparent; border: 1px solid #fca5a5; color: #cf0707; padding: 6px 10px; font-size: 0.78rem; font-weight: 700; border-radius: 8px;">
                                                <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View --}}
                <div class="mobile-cards-view">
                    @foreach($assignments as $assignment)
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid #07095a;">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 8px;">
                            <div style="display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1;">
                                @if($assignment->teacher?->avatar_url)
                                    <img src="{{ $assignment->teacher->avatar_url }}" alt="{{ $assignment->teacher?->name }}" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 2px solid #ffde1b; flex-shrink: 0;">
                                    <div style="display: none; width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; align-items: center; justify-content: center; font-weight: 800; font-size: 0.75rem; border: 2px solid #ffde1b; flex-shrink: 0;">
                                        {{ substr($assignment->teacher?->first_name ?? $assignment->teacher?->name ?? 'T', 0, 1) }}
                                    </div>
                                @else
                                    <div style="width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.75rem; border: 2px solid #ffde1b; flex-shrink: 0;">
                                        {{ substr($assignment->teacher?->first_name ?? $assignment->teacher?->name ?? 'T', 0, 1) }}
                                    </div>
                                @endif
                                <div style="min-width: 0;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.95rem; word-break: break-word;">{{ $assignment->teacher?->name ?? ($assignment->teacher_id ? '(Deleted Teacher)' : 'No Teacher (Arrival / Routine)') }}</div>
                                    <span style="font-size: 0.75rem; color: #64748b;">{{ $assignment->schoolYear?->name ?? 'Current A.Y.' }}</span>
                                </div>
                            </div>
                            <div style="flex-shrink: 0;">
                                <span class="admin-badge" style="background: rgba(7, 9, 90, 0.08); color: #07095a; border: 1px solid rgba(7, 9, 90, 0.15); font-size: 0.72rem;">
                                    {{ $assignment->grade_level }}
                                </span>
                            </div>
                        </div>

                        <div style="background: #f8fafc; padding: 10px; border-radius: 8px; margin-bottom: 10px;">
                            <div style="font-weight: 700; color: #1e293b; font-size: 0.9rem; word-break: break-word;">{{ $assignment->subject?->name ?? '(Deleted Subject)' }}</div>
                        </div>

                        <div class="portal-card-actions" style="display: flex; gap: 6px; justify-content: flex-end; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 8px; flex-wrap: wrap;">
                            <a href="{{ route('admin.schedules.create', ['subject_assignment_id' => $assignment->id]) }}" class="btn btn-navy btn-sm" style="padding: 6px 10px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;" title="Add schedule slot">
                                <i data-lucide="calendar-plus" style="width: 12px; height: 12px; color: #ffde1b;"></i> + Sched
                            </a>
                            <a href="{{ route('admin.assignments.edit', $assignment) }}" class="btn btn-gold btn-sm" style="padding: 6px 12px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                <i data-lucide="edit-3" style="width: 12px; height: 12px;"></i> Edit
                            </a>
                            <form action="{{ route('admin.assignments.destroy', $assignment) }}" method="POST" style="display:inline-block; margin: 0;" onsubmit="return confirm('Delete this teaching load?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm" style="background: transparent; border: 1px solid #fca5a5; color: #cf0707; padding: 6px 9px; font-size: 0.75rem; font-weight: 700; border-radius: 8px;" title="Delete">
                                    <i data-lucide="trash-2" style="width: 12px; height: 12px;"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            
            <div style="margin-top: 20px;">
                {{ $assignments->links('vendor.pagination.cca') }}
            </div>
        @else
            <div style="text-align: center; padding: 48px 20px; color: #94a3b8;">
                <i data-lucide="clipboard-list" style="width: 44px; height: 44px; opacity: 0.5; margin-bottom: 8px;"></i>
                <p style="margin: 0; font-weight: 600; font-size: 0.95rem;">No teaching loads found matching your criteria.</p>
            </div>
        @endif
    </div>
</div>
@endsection
