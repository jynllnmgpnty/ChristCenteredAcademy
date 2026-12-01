@extends('layouts.dashboard')

@section('title', 'Manage Sections - Admin')
@section('page_title', 'Class & Section Roster')

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px;">
    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Class Organization</span>
            </div>
            <h1 class="admin-hero-title">Class Sections & Advisers</h1>
            <p class="admin-hero-subtitle">
                Configure classroom sections, student capacity limits, and advisory faculty assignments.
            </p>
        </div>
        <div class="admin-hero-actions">
            <a href="{{ route('admin.sections.create') }}" class="btn btn-hero-gold btn-sm">
                <i data-lucide="plus"></i> <span>Add New Section</span>
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card" style="padding: 16px 20px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <form action="{{ route('admin.sections.index') }}" method="GET" style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
            <div class="admin-search-box" style="flex: 2; min-width: 240px; position: relative;">
                <i data-lucide="search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #94a3b8; pointer-events: none; z-index: 2;"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by section name..." class="admin-search-input" data-auto-search="true">
            </div>
            <div style="flex: 1; min-width: 180px;">
                <select name="grade_level" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                    <option value="">All Grade Levels</option>
                    <option value="Kindergarten" {{ request('grade_level') == 'Kindergarten' ? 'selected' : '' }}>Kindergarten</option>
                    @for($i=1; $i<=6; $i++)
                        <option value="Grade {{ $i }}" {{ request('grade_level') == "Grade {$i}" ? 'selected' : '' }}>Grade {{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-navy btn-sm" style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; font-weight: 700;">
                    <i data-lucide="filter" style="width: 15px; height: 15px;"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'grade_level']))
                    <a href="{{ route('admin.sections.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; justify-content: center; padding: 10px 14px;" title="Clear Filters">
                        <i data-lucide="rotate-ccw" style="width: 15px; height: 15px;"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Main Sections Table --}}
    <div class="card" style="padding: 24px;">
        @if($sections->count() > 0)
            <div class="desktop-table-view">
                <div class="dashboard-table-wrap">
                    <table style="width: 100%; border-collapse: collapse; min-width: 700px; font-size: 0.88rem;">
                        <thead>
                            <tr>
                                <th style="padding: 14px 16px;">Section Name</th>
                                <th style="padding: 14px 16px;">Grade Level</th>
                                <th style="padding: 14px 16px;">Class Adviser</th>
                                <th style="padding: 14px 16px;">School Year</th>
                                <th style="padding: 14px 16px;">Max Capacity</th>
                                <th style="padding: 14px 16px; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sections as $section)
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;">
                                <td style="padding: 14px 16px; font-weight: 800; color: #07095a;">
                                    {{ $section->name }}
                                </td>
                                <td style="padding: 14px 16px;">
                                    <span class="admin-badge" style="background: rgba(7, 9, 90, 0.08); color: #07095a; border: 1px solid rgba(7, 9, 90, 0.15);">
                                        {{ $section->grade_level }}
                                    </span>
                                </td>
                                <td style="padding: 14px 16px;">
                                    @if($section->teacher)
                                        <span style="font-weight: 700; color: #1e293b; display: inline-flex; align-items: center; gap: 6px;">
                                            <i data-lucide="user-check" style="width: 14px; height: 14px; color: #15803d;"></i>
                                            {{ $section->teacher->name }}
                                        </span>
                                    @else
                                        <span style="color: #94a3b8; font-style: italic;">Unassigned</span>
                                    @endif
                                </td>
                                <td style="padding: 14px 16px; color: #64748b;">
                                    {{ $section->schoolYear->name ?? '—' }}
                                </td>
                                <td style="padding: 14px 16px;">
                                    <span class="admin-badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-weight: 800;">
                                        {{ $section->capacity }} Learners
                                    </span>
                                </td>
                                <td style="padding: 14px 16px; text-align: right;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end; align-items: center;">
                                        <a href="{{ route('admin.sections.edit', $section) }}" class="btn btn-gold btn-sm" style="padding: 6px 12px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                            <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                                        </a>
                                        <form action="{{ route('admin.sections.destroy', $section) }}" method="POST" style="display:inline-block; margin: 0;" onsubmit="return confirm('Are you sure you want to delete this section?');">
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
            </div>

            {{-- Mobile Cards View (< 768px) --}}
            <div class="mobile-cards-view">
                @foreach($sections as $section)
                    <div class="portal-card-record">
                        <div class="portal-card-record-header">
                            <div>
                                <div class="portal-card-record-title">{{ $section->name }}</div>
                                <div class="portal-card-record-sub">
                                    {{ $section->schoolYear->name ?? 'Current Academic Year' }}
                                </div>
                            </div>
                            <div>
                                <span class="admin-badge badge-navy" style="font-size: 0.7rem;">
                                    {{ $section->grade_level }}
                                </span>
                            </div>
                        </div>

                        <div class="portal-card-record-grid">
                            <div class="portal-card-record-item">
                                <span class="portal-card-record-label">Class Adviser</span>
                                <span class="portal-card-record-value">
                                    @if($section->teacher)
                                        <span style="font-weight: 700; color: #1e293b; display: inline-flex; align-items: center; gap: 4px;">
                                            <i data-lucide="user-check" style="width: 13px; height: 13px; color: #15803d;"></i>
                                            {{ $section->teacher->name }}
                                        </span>
                                    @else
                                        <span style="color: #94a3b8; font-style: italic;">Unassigned</span>
                                    @endif
                                </span>
                            </div>
                            <div class="portal-card-record-item">
                                <span class="portal-card-record-label">Max Capacity</span>
                                <span class="portal-card-record-value">{{ $section->capacity }} Learners</span>
                            </div>
                        </div>

                        <div class="portal-card-record-actions">
                            <a href="{{ route('admin.sections.edit', $section) }}" class="btn btn-gold btn-sm" style="flex: 1; min-height: 38px; font-weight: 700;">
                                <i data-lucide="edit-3" style="width: 14px; height: 14px;"></i> Edit Section
                            </a>
                            <form action="{{ route('admin.sections.destroy', $section) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete this section?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline btn-sm" style="min-height: 38px; padding: 0 14px; color: #cf0707; border-color: #fca5a5;">
                                    <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
            
            <div style="margin-top: 20px;">
                {{ $sections->links('vendor.pagination.cca') }}
            </div>
        @else
            <div style="text-align: center; padding: 48px 20px; color: #94a3b8;">
                <i data-lucide="layout-grid" style="width: 44px; height: 44px; opacity: 0.5; margin-bottom: 8px;"></i>
                <p style="margin: 0; font-weight: 600; font-size: 0.95rem;">No sections configured yet matching your criteria.</p>
            </div>
        @endif
    </div>
</div>
@endsection
