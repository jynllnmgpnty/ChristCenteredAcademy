@extends('layouts.dashboard')

@section('title', 'Manage Subjects - Admin')
@section('page_title', 'Curriculum & Subject Catalog')

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px;">
    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Curriculum Catalog</span>
            </div>
            <h1 class="admin-hero-title">Academic Subject Catalog</h1>
            <p class="admin-hero-subtitle">
                Configure curriculum course codes, subject specifications, and grade-level allocations.
            </p>
        </div>
        <div class="admin-hero-actions">
            <a href="{{ route('admin.subjects.create') }}" class="btn btn-hero-gold btn-sm">
                <i data-lucide="plus"></i> <span>Add New Subject</span>
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card" style="padding: 16px 20px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <form action="{{ route('admin.subjects.index') }}" method="GET" style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
            <div class="admin-search-box" style="flex: 2; min-width: 240px; position: relative;">
                <i data-lucide="search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #94a3b8; pointer-events: none; z-index: 2;"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by subject title..." class="admin-search-input" data-auto-search="true">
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
                    <a href="{{ route('admin.subjects.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; justify-content: center; padding: 10px 14px;" title="Clear Filters">
                        <i data-lucide="rotate-ccw" style="width: 15px; height: 15px;"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Main Subjects Table --}}
    <div class="card" style="padding: 24px;">
        @if($subjects->count() > 0)
            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: collapse; min-width: 650px; font-size: 0.88rem;">
                        <thead>
                            <tr>
                                <th style="padding: 14px 16px;">Subject Title</th>
                                <th style="padding: 14px 16px;">Grade Level</th>
                                <th style="padding: 14px 16px;">Description</th>
                                <th style="padding: 14px 16px; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($subjects as $subject)
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;">
                                <td style="padding: 14px 16px; font-weight: 800; color: #07095a;">
                                    <div>{{ $subject->name }}</div>
                                    @if($subject->is_subject)
                                        <span style="display: inline-block; font-size: 0.68rem; font-weight: 700; color: #166534; background: #dcfce7; border: 1px solid #bbf7d0; padding: 1px 7px; border-radius: 999px; margin-top: 3px;">
                                            Academic Subject
                                        </span>
                                    @else
                                        <span style="display: inline-block; font-size: 0.68rem; font-weight: 700; color: #9a3412; background: #ffedd5; border: 1px solid #fed7aa; padding: 1px 7px; border-radius: 999px; margin-top: 3px;">
                                            Routine / Non-Academic
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 14px 16px;">
                                    <span class="admin-badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">
                                        {{ $subject->grade_level }}
                                    </span>
                                </td>
                                <td style="padding: 14px 16px; color: #64748b; font-size: 0.82rem;">
                                    {{ Str::limit($subject->description, 55) ?: '—' }}
                                </td>
                                <td style="padding: 14px 16px; text-align: right;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end; align-items: center;">
                                        <a href="{{ route('admin.subjects.edit', $subject) }}" class="btn btn-gold btn-sm" style="padding: 6px 12px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                            <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                                        </a>
                                        <form action="{{ route('admin.subjects.destroy', $subject) }}" method="POST" style="display:inline-block; margin: 0;" onsubmit="return confirm('Are you sure you want to delete this Subject?');">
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
                    @foreach($subjects as $subject)
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid #1d4ed8;">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 8px;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px;">
                                    <span class="admin-badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.72rem;">
                                        {{ $subject->grade_level }}
                                    </span>
                                </div>
                                <div style="font-weight: 800; color: #07095a; font-size: 0.98rem; word-break: break-word;">{{ $subject->name }}</div>
                                @if($subject->is_subject)
                                    <span style="display: inline-block; font-size: 0.68rem; font-weight: 700; color: #166534; background: #dcfce7; border: 1px solid #bbf7d0; padding: 1px 7px; border-radius: 999px; margin-top: 3px;">
                                        Academic Subject
                                    </span>
                                @else
                                    <span style="display: inline-block; font-size: 0.68rem; font-weight: 700; color: #9a3412; background: #ffedd5; border: 1px solid #fed7aa; padding: 1px 7px; border-radius: 999px; margin-top: 3px;">
                                        Routine / Non-Academic
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if($subject->description)
                            <div style="font-size: 0.82rem; color: #64748b; margin-bottom: 10px; line-height: 1.4; word-break: break-word;">
                                {{ $subject->description }}
                            </div>
                        @endif

                        <div class="portal-card-actions" style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 8px;">
                            <a href="{{ route('admin.subjects.edit', $subject) }}" class="btn btn-gold btn-sm" style="padding: 6px 14px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                            </a>
                            <form action="{{ route('admin.subjects.destroy', $subject) }}" method="POST" style="display:inline-block; margin: 0;" onsubmit="return confirm('Are you sure you want to delete this Subject?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm" style="background: transparent; border: 1px solid #fca5a5; color: #cf0707; padding: 6px 10px; font-size: 0.78rem; font-weight: 700; border-radius: 8px;" title="Delete">
                                    <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            
            <div style="margin-top: 20px;">
                {{ $subjects->links('vendor.pagination.cca') }}
            </div>
        @else
            <div style="text-align: center; padding: 48px 20px; color: #94a3b8;">
                <i data-lucide="book-open" style="width: 44px; height: 44px; opacity: 0.5; margin-bottom: 8px;"></i>
                <p style="margin: 0; font-weight: 600; font-size: 0.95rem;">No subjects configured yet matching your criteria.</p>
            </div>
        @endif
    </div>
</div>
@endsection
