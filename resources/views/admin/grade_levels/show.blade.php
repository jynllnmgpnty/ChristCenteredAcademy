@extends('layouts.dashboard')

@section('title', $gradeLevel . ' — Grade Level Management')
@section('page_title', $gradeLevel . ' Management')

@section('content')
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:var(--space-lg);">
    <a href="{{ route('admin.grade-levels.index', ['school_year_id' => $selectedSchoolYearId]) }}" style="display:inline-flex;align-items:center;gap:6px;font-size:0.84rem;color:#07095a;text-decoration:none;font-weight:700;">
        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Back to Grade Levels
    </a>
    <div style="display:flex;align-items:center;gap:8px;">
        @if($selectedSchoolYear)
            <span class="admin-badge {{ $selectedSchoolYear->is_current ? 'badge-success' : 'badge-warning' }}" style="font-size:0.75rem;padding:4px 10px;">
                <i data-lucide="{{ $selectedSchoolYear->is_current ? 'calendar-check' : 'archive' }}" style="width:12px;height:12px;"></i>
                S.Y. {{ $selectedSchoolYear->name }} {{ $selectedSchoolYear->is_current ? '(Active Term)' : '(Archived)' }}
            </span>
        @elseif($isAllYears)
            <span class="admin-badge badge-navy" style="font-size:0.75rem;padding:4px 10px;">All Academic Years (Cumulative)</span>
        @endif
    </div>
</div>

@if($selectedSchoolYear && !$selectedSchoolYear->is_current)
    <div style="margin-bottom:var(--space-lg);padding:12px 18px;border-radius:12px;background:#fffbeb;border:1px solid #fef3c7;color:#92400e;display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:0.86rem;font-weight:600;">
        <div style="display:flex;align-items:center;gap:10px;">
            <i data-lucide="archive" style="width:18px;height:18px;color:#d97706;flex-shrink:0;"></i>
            <span>Viewing Historical Academic Year: <strong>{{ $selectedSchoolYear->name }}</strong>. All student enrollees and teaching loads reflect archived records.</span>
        </div>
        <a href="{{ route('admin.grade-levels.show', [urlencode($gradeLevel), 'school_year_id' => $activeSchoolYear?->id]) }}" style="font-size:0.82rem;font-weight:800;color:#07095a;text-decoration:none;">
            Back to Active Term ({{ $activeSchoolYear->name ?? 'Current' }}) &rarr;
        </a>
    </div>
@endif

{{-- Stats row --}}
<div class="grid-responsive-3" style="margin-bottom:var(--space-lg);">
    <div style="background:#07095a;color:white;border-radius:14px;padding:var(--space-lg);display:flex;align-items:center;gap:var(--space-md);box-shadow:0 4px 16px rgba(7,9,90,0.1);">
        <i data-lucide="users" style="width:28px;height:28px;color:#ffde1b;flex-shrink:0;"></i>
        <div>
            <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.5rem;">{{ $students->total() }}</div>
            <div style="font-size:0.75rem;opacity:0.8;text-transform:uppercase;letter-spacing:0.04em;">Total Learners</div>
        </div>
    </div>
    <div style="background:white;border:1px solid #e2e8f0;border-radius:14px;padding:var(--space-lg);display:flex;align-items:center;gap:var(--space-md);box-shadow:0 2px 8px rgba(0,0,0,0.03);">
        <i data-lucide="book-open" style="width:28px;height:28px;color:#07095a;flex-shrink:0;"></i>
        <div>
            <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.5rem;color:#07095a;">
                {{ $subjects->count() }}
                <span style="font-size:0.82rem;font-weight:600;color:#64748b;">({{ $assignments->count() }} assigned)</span>
            </div>
            <div style="font-size:0.75rem;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;">Curriculum Subjects</div>
        </div>
    </div>
    <div style="background:white;border:1px solid #e2e8f0;border-radius:14px;padding:var(--space-lg);display:flex;align-items:center;gap:var(--space-md);box-shadow:0 2px 8px rgba(0,0,0,0.03);">
        <i data-lucide="user-check" style="width:28px;height:28px;color:#059669;flex-shrink:0;"></i>
        <div>
            <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.5rem;color:#07095a;">
                {{ $enrolledCount }}
            </div>
            <div style="font-size:0.75rem;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;">Officially Enrolled</div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.2fr 0.8fr;gap:var(--space-lg);align-items:start;">

    {{-- Students Panel --}}
    <div style="background:white;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 4px 16px rgba(7,9,90,0.03);">
        <div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <div style="display:flex;align-items:center;gap:8px;">
                <i data-lucide="graduation-cap" style="width:18px;height:18px;color:#07095a;"></i>
                <h4 style="margin:0;font-family:'Montserrat',sans-serif;font-weight:800;color:#07095a;font-size:1rem;">Learner Roster ({{ $gradeLevel }})</h4>
            </div>
            <a href="{{ route('admin.students.create', ['grade_level' => $gradeLevel]) }}" class="btn btn-navy btn-sm" style="font-size:0.75rem;display:inline-flex;align-items:center;gap:5px;font-weight:700;">
                <i data-lucide="plus" style="width:13px;height:13px;"></i> Add Student
            </a>
        </div>

        {{-- Search & School Year Filter Toolbar --}}
        <form method="GET" action="{{ route('admin.grade-levels.show', urlencode($gradeLevel)) }}"
              style="padding:12px 16px;border-bottom:1px solid #f1f5f9;display:flex;gap:8px;flex-wrap:wrap;background:#f8fafc;">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Search learner name, LRN, student #..."
                   style="flex:2;min-width:180px;padding:8px 12px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:0.84rem;background:#ffffff;outline:none;" data-auto-search="true">
            
            <select name="school_year_id" style="flex:1;min-width:140px;padding:8px 12px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:0.84rem;background:#ffffff;outline:none;cursor:pointer;" onchange="this.form.submit()">
                <option value="all" {{ $selectedSchoolYearId === 'all' ? 'selected' : '' }}>All Academic Years</option>
                @foreach($schoolYears as $sy)
                    <option value="{{ $sy->id }}" {{ (string)$selectedSchoolYearId === (string)$sy->id ? 'selected' : '' }}>
                        S.Y. {{ $sy->name }}{{ $sy->is_current ? ' (Current)' : '' }}
                    </option>
                @endforeach
            </select>

            <select name="status" style="flex:1;min-width:110px;padding:8px 12px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:0.84rem;background:#ffffff;outline:none;cursor:pointer;" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="enrolled" {{ request('status')=='enrolled'?'selected':'' }}>Enrolled</option>
                <option value="pending" {{ request('status')=='pending'?'selected':'' }}>Pending</option>
                <option value="dropped" {{ request('status')=='dropped'?'selected':'' }}>Dropped</option>
            </select>
            
            <button type="submit" class="btn btn-navy btn-sm" style="padding:8px 14px;font-weight:700;">Filter</button>
            @if(request()->filled('search') || request()->filled('status') || ($selectedSchoolYearId && (string)$selectedSchoolYearId !== (string)($activeSchoolYear?->id ?? '')))
                <a href="{{ route('admin.grade-levels.show', urlencode($gradeLevel)) }}" class="btn btn-outline btn-sm" style="padding:8px 10px;" title="Reset filters">
                    <i data-lucide="rotate-ccw" style="width:14px;height:14px;"></i>
                </a>
            @endif
        </form>

        <div>
            @forelse($students as $student)
            @php
                $displayStatus = $student->enrollment_status;
                if (!$isAllYears && $targetSyId) {
                    $yEnr = $student->enrollments->firstWhere('school_year_id', $targetSyId);
                    if ($yEnr) {
                        $displayStatus = $yEnr->enrollment_status;
                    }
                }
            @endphp
            <div style="display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid #f1f5f9;transition:background 0.15s;"
                 onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                <div style="width:36px;height:36px;border-radius:50%;background:#07095a;color:white;display:flex;align-items:center;justify-content:center;font-family:'Montserrat',sans-serif;font-weight:700;font-size:0.78rem;flex-shrink:0;overflow:hidden;border:1.5px solid #ffde1b;">
                    @if($student->avatar_url)
                        <img src="{{ $student->avatar_url }}" alt="{{ $student->full_name }}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;display:block;">
                    @else
                        {{ $student->initials }}
                    @endif
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;color:#07095a;font-size:0.88rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <a href="{{ route('admin.students.show', $student) }}" style="color:inherit;text-decoration:none;">
                            {{ $student->full_name }}
                        </a>
                    </div>
                    <div style="font-size:0.74rem;color:#64748b;font-family:monospace;">
                        {{ $student->student_number }} &nbsp;&bull;&nbsp; LRN: {{ $student->lrn ?? 'N/A' }}
                    </div>
                </div>
                <span class="admin-badge {{ $displayStatus === 'enrolled' ? 'badge-success' : ($displayStatus === 'pending' ? 'badge-warning' : 'badge-danger') }}" style="font-size:0.72rem;">
                    {{ ucfirst($displayStatus) }}
                </span>
                <a href="{{ route('admin.students.show', $student) }}" class="btn btn-outline btn-sm" style="padding:4px 8px;" title="View Student Profile">
                    <i data-lucide="chevron-right" style="width:14px;height:14px;"></i>
                </a>
            </div>
            @empty
            <div style="text-align:center;padding:36px 20px;color:#94a3b8;font-size:0.88rem;">
                <i data-lucide="inbox" style="width:32px;height:32px;margin:0 auto 8px;display:block;opacity:0.5;"></i>
                No students found in {{ $gradeLevel }} for the selected term.
            </div>
            @endforelse
        </div>

        @if($students->hasPages())
        <div style="padding:12px 16px;border-top:1px solid #f1f5f9;background:#f8fafc;">
            {{ $students->links('vendor.pagination.cca') }}
        </div>
        @endif
    </div>

    {{-- Curriculum Subjects & Teaching Loads Panel --}}
    <div style="background:white;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 4px 16px rgba(7,9,90,0.03);">
        <div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <div style="display:flex;align-items:center;gap:8px;">
                <i data-lucide="book-open" style="width:18px;height:18px;color:#07095a;"></i>
                <h4 style="margin:0;font-family:'Montserrat',sans-serif;font-weight:800;color:#07095a;font-size:1rem;">Curriculum Subjects &amp; Loads ({{ $gradeLevel }})</h4>
            </div>
            <a href="{{ route('admin.assignments.create', ['grade_level' => $gradeLevel, 'school_year_id' => $targetSyId]) }}" class="btn btn-navy btn-sm" style="font-size:0.75rem;display:inline-flex;align-items:center;gap:5px;font-weight:700;">
                <i data-lucide="plus" style="width:13px;height:13px;"></i> Assign Subject
            </a>
        </div>

        @forelse($subjects as $subject)
        @php
            $assignment = $assignments->firstWhere('subject_id', $subject->id);
        @endphp
        <div style="display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid #f1f5f9;transition:background 0.15s;"
             onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
            <div style="width:36px;height:36px;border-radius:10px;background:{{ $assignment ? 'rgba(7,9,90,0.08)' : '#fffbeb' }};color:{{ $assignment ? '#07095a' : '#b45309' }};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i data-lucide="{{ $assignment ? 'book' : 'book-dashed' }}" style="width:17px;height:17px;"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span style="font-weight:700;color:#07095a;font-size:0.88rem;">{{ $subject->name }}</span>
                    <span style="font-size:0.7rem;font-family:monospace;color:#64748b;background:#f1f5f9;padding:1px 6px;border-radius:4px;">{{ $subject->code }}</span>
                </div>
                <div style="font-size:0.75rem;margin-top:2px;">
                    @if($assignment)
                        <span style="color:#047857;font-weight:600;">
                            <i data-lucide="user-check" style="width:12px;height:12px;display:inline-block;vertical-align:middle;"></i>
                            {{ $assignment->teacher?->name ?? 'Assigned / Routine' }}
                        </span>
                        <span style="color:#94a3b8;">&bull; S.Y. {{ $assignment->schoolYear?->name ?? 'Active' }}</span>
                    @else
                        <span style="color:#b45309;font-weight:600;">
                            <i data-lucide="alert-circle" style="width:12px;height:12px;display:inline-block;vertical-align:middle;"></i>
                            No teacher assigned for this term
                        </span>
                    @endif
                </div>
            </div>
            <div>
                @if($assignment)
                    <a href="{{ route('admin.assignments.edit', $assignment) }}" class="btn btn-outline btn-sm" style="padding:4px 8px;" title="Edit Teaching Load">
                        <i data-lucide="edit-3" style="width:14px;height:14px;"></i>
                    </a>
                @else
                    <a href="{{ route('admin.assignments.create', ['grade_level' => $gradeLevel, 'subject_id' => $subject->id, 'school_year_id' => $targetSyId]) }}" class="btn btn-navy btn-sm" style="font-size:0.74rem;padding:4px 10px;font-weight:700;" title="Assign Teacher to this Subject">
                        + Assign
                    </a>
                @endif
            </div>
        </div>
        @empty
        <div style="text-align:center;padding:36px 20px;color:#94a3b8;font-size:0.88rem;">
            <i data-lucide="clipboard" style="width:32px;height:32px;margin:0 auto 8px;display:block;opacity:0.5;"></i>
            No subjects defined for {{ $gradeLevel }} in the curriculum catalog yet.
        </div>
        @endforelse
    </div>
</div>
@endsection
