@extends('layouts.dashboard')

@section('title', 'Academic Years - Admin')
@section('page_title', 'Academic Year Management')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 750px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="calendar" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Academic Operations • Calendar Cycles</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Academic Year Management
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                Configure school calendar years, designate the active operational enrollment term, and schedule academic cycle durations.
            </p>
        </div>

        <div class="admin-hero-actions">
            <a href="{{ route('admin.school-years.create') }}" class="btn btn-hero-gold">
                <i data-lucide="plus-circle"></i> <span>Add Academic Year</span>
            </a>
        </div>
    </div>

    {{-- Main Academic Years Card --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.15rem; font-weight: 800;">School Calendar Cycles</h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.82rem;">Academic calendar iterations registered in institutional system</p>
            </div>
            <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #07095a; font-weight: 800; font-size: 0.78rem; padding: 4px 12px; border-radius: 20px;">
                {{ $schoolYears->total() }} Term{{ $schoolYears->total() == 1 ? '' : 's' }}
            </span>
        </div>

        @if($schoolYears->count() > 0)
            <div class="dashboard-table-wrap" style="border: none; border-radius: 0;">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: separate; border-spacing: 0; min-width: 750px;">
                        <thead>
                            <tr>
                                <th style="padding: 14px 18px;">Academic Year</th>
                                <th style="padding: 14px 18px;">Start Date</th>
                                <th style="padding: 14px 18px;">End Date</th>
                                <th style="padding: 14px 18px; text-align: center;">Enrolled Students</th>
                                <th style="padding: 14px 18px; text-align: center;">Status</th>
                                <th style="padding: 14px 18px; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($schoolYears as $sy)
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;">
                                <td style="padding: 14px 18px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 1rem; display: flex; align-items: center; gap: 8px;">
                                        <i data-lucide="calendar" style="width: 16px; height: 16px; color: #d4af37;"></i>
                                        {{ $sy->name }}
                                    </div>
                                </td>
                                <td style="padding: 14px 18px; vertical-align: middle; color: #334155; font-size: 0.88rem; font-weight: 600;">
                                    {{ $sy->start_date ? $sy->start_date->format('F d, Y') : 'Not Configured' }}
                                </td>
                                <td style="padding: 14px 18px; vertical-align: middle; color: #334155; font-size: 0.88rem; font-weight: 600;">
                                    {{ $sy->end_date ? $sy->end_date->format('F d, Y') : 'Not Configured' }}
                                </td>
                                <td style="padding: 14px 18px; vertical-align: middle; text-align: center;">
                                    <span class="admin-badge badge-navy" style="font-size: 0.78rem; font-weight: 800;">
                                        {{ number_format($sy->students_count ?? 0) }} Students
                                    </span>
                                </td>
                                <td style="padding: 14px 18px; vertical-align: middle; text-align: center;">
                                    @if($sy->is_current)
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; padding: 4px 12px; border-radius: 999px; font-size: 0.74rem; font-weight: 800; text-transform: uppercase;">
                                            <i data-lucide="check" style="width: 12px; height: 12px;"></i> Active Current
                                        </span>
                                    @elseif($sy->isPast())
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #f8fafc; border: 1px solid #e2e8f0; color: #64748b; padding: 4px 12px; border-radius: 999px; font-size: 0.74rem; font-weight: 800; text-transform: uppercase;" title="Historical academic year. Past data cannot be activated, but can be searched and displayed directly in SIS.">
                                            <i data-lucide="archive" style="width: 12px; height: 12px;"></i> Past Data
                                        </span>
                                    @else
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #fef9c3; border: 1px solid #fde047; color: #854d0e; padding: 4px 12px; border-radius: 999px; font-size: 0.74rem; font-weight: 800; text-transform: uppercase;">
                                            Upcoming
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 14px 18px; vertical-align: middle; text-align: right;">
                                    <div style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; flex-wrap: wrap;">
                                        <a href="{{ route('admin.students.index', ['school_year_id' => $sy->id]) }}" style="background: #f8fafc; border: 1px solid #cbd5e1; color: #07095a; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; padding: 6px 10px; border-radius: 8px; font-size: 0.76rem;" title="View and search SIS data for this academic year without activation">
                                            <i data-lucide="users" style="width: 13px; height: 13px;"></i> <span>View SIS Data</span>
                                        </a>

                                        @if($sy->is_current)
                                        <span style="color: #047857; font-weight: 800; font-size: 0.74rem; display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 5px 9px; border-radius: 8px;">
                                            <i data-lucide="check-circle" style="width: 13px; height: 13px;"></i> Active
                                        </span>
                                        @elseif($sy->isPast())
                                        <span style="color: #64748b; font-weight: 700; font-size: 0.74rem; display: inline-flex; align-items: center; gap: 4px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 5px 9px; border-radius: 8px;" title="Historical past data cannot be activated. View and search records in SIS directly without activation.">
                                            <i data-lucide="lock" style="width: 12px; height: 12px;"></i> Archived
                                        </span>
                                        @else
                                        <form action="{{ route('admin.school-years.set-active', $sy) }}" method="POST" style="margin: 0; display: inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-gold btn-sm" style="font-weight: 800; padding: 6px 11px; font-size: 0.76rem; display: inline-flex; align-items: center; gap: 4px;" title="Make this the active operational year">
                                                <i data-lucide="power" style="width: 13px; height: 13px;"></i> Set Active
                                            </button>
                                        </form>
                                        @endif

                                        <a href="{{ route('admin.school-years.edit', $sy) }}" style="background: #f0f4ff; border: 1px solid #c7d7fe; color: #143a91; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; padding: 6px 10px; border-radius: 8px; font-size: 0.76rem;" title="Edit Year">
                                            <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> <span>Edit</span>
                                        </a>

                                        @if(!$sy->is_current)
                                        <form action="{{ route('admin.school-years.destroy', $sy) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this Academic Year? This cannot be undone if students are already linked.');" style="margin: 0; display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" style="background: #fff1f2; border: 1px solid #fecdd3; color: #cf0707; font-weight: 700; padding: 6px 9px; border-radius: 8px; font-size: 0.76rem; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;" title="Delete Academic Year">
                                                <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View --}}
                <div class="mobile-cards-view" style="padding: 16px;">
                    @foreach($schoolYears as $sy)
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid {{ $sy->is_current ? '#047857' : '#94a3b8' }};">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 8px;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 800; color: #07095a; font-size: 1.05rem; display: flex; align-items: center; gap: 6px;">
                                    <i data-lucide="calendar" style="width: 16px; height: 16px; color: #d4af37; flex-shrink: 0;"></i>
                                    {{ $sy->name }}
                                </div>
                            </div>
                            <div style="flex-shrink: 0;">
                                @if($sy->is_current)
                                    <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; padding: 3px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase;">
                                        <i data-lucide="check" style="width: 11px; height: 11px;"></i> Current
                                    </span>
                                @elseif($sy->isPast())
                                    <span style="display: inline-flex; align-items: center; gap: 4px; background: #f8fafc; border: 1px solid #e2e8f0; color: #64748b; padding: 3px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase;">
                                        <i data-lucide="archive" style="width: 11px; height: 11px;"></i> Past Data
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 4px; background: #fef9c3; border: 1px solid #fde047; color: #854d0e; padding: 3px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase;">
                                        Upcoming
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="portal-card-meta-grid" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; margin-bottom: 12px; font-size: 0.8rem; background: #f8fafc; padding: 10px; border-radius: 8px;">
                            <div>
                                <div style="color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">Start Date</div>
                                <div style="font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $sy->start_date ? $sy->start_date->format('M d, Y') : 'Not Set' }}</div>
                            </div>
                            <div>
                                <div style="color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">End Date</div>
                                <div style="font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $sy->end_date ? $sy->end_date->format('M d, Y') : 'Not Set' }}</div>
                            </div>
                            <div>
                                <div style="color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">Learners</div>
                                <div style="font-weight: 800; color: #07095a; margin-top: 2px;">{{ number_format($sy->students_count ?? 0) }}</div>
                            </div>
                        </div>

                        <div class="portal-card-actions" style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 8px; flex-wrap: wrap;">
                            <a href="{{ route('admin.students.index', ['school_year_id' => $sy->id]) }}" style="background: #f8fafc; border: 1px solid #cbd5e1; color: #07095a; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; border-radius: 8px; font-size: 0.76rem;" title="View and search SIS data for this academic year without activation">
                                <i data-lucide="users" style="width: 13px; height: 13px;"></i> <span>View SIS Data</span>
                            </a>

                            @if(!$sy->is_current && !$sy->isPast())
                            <form action="{{ route('admin.school-years.set-active', $sy) }}" method="POST" style="margin: 0; display: inline;">
                                @csrf
                                <button type="submit" class="btn btn-gold btn-sm" style="font-weight: 800; padding: 6px 12px; font-size: 0.76rem; display: inline-flex; align-items: center; gap: 4px;" title="Make this the active operational year">
                                    <i data-lucide="power" style="width: 12px; height: 12px;"></i> Set Active
                                </button>
                            </form>
                            @endif

                            <a href="{{ route('admin.school-years.edit', $sy) }}" style="background: #f0f4ff; border: 1px solid #c7d7fe; color: #143a91; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; padding: 6px 14px; border-radius: 8px; font-size: 0.78rem;" title="Edit Year">
                                <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> <span>Edit</span>
                            </a>
                            @if(!$sy->is_current)
                            <form action="{{ route('admin.school-years.destroy', $sy) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this Academic Year? This cannot be undone if students are already linked.');" style="margin: 0; display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: #fff1f2; border: 1px solid #fecdd3; color: #cf0707; font-weight: 700; padding: 6px 10px; border-radius: 8px; font-size: 0.78rem; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;" title="Delete Academic Year">
                                    <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div style="padding: 16px 24px; border-top: 1px solid #f1f5f9; background: #fafbfc;">
                {{ $schoolYears->links() }}
            </div>
        @else
            <div style="text-align: center; padding: 60px 20px;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: rgba(7, 9, 90, 0.05); color: #07095a; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                    <i data-lucide="calendar-range" style="width: 30px; height: 30px;"></i>
                </div>
                <h4 style="margin: 0 0 4px 0; color: #07095a; font-weight: 800; font-size: 1.05rem;">No Academic Years Defined</h4>
                <p style="margin: 0 0 16px 0; color: #64748b; font-size: 0.85rem;">Set up your first school year cycle to begin enrollment management.</p>
                <a href="{{ route('admin.school-years.create') }}" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 8px;">
                    <i data-lucide="plus-circle" style="width: 16px; height: 16px;"></i> Define First Year
                </a>
            </div>
        @endif
    </div>

</div>
@endsection
