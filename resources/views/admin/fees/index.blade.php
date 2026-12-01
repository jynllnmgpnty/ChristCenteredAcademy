@extends('layouts.dashboard')

@section('title', 'Fee Structures - Finance')
@section('page_title', 'Institutional Fee Schedules')

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px;">
    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Tuition & Fee Policy</span>
            </div>
            <h1 class="admin-hero-title">Fee Structures & Schedules</h1>
            <p class="admin-hero-subtitle">
                Configure grade-level tuition rates, miscellaneous fees, and mandatory academic charges.
            </p>
        </div>
        <div class="admin-hero-actions">
            <form action="{{ route('admin.fees.batchAssess') }}" method="POST" style="margin: 0; display: inline-block;" onsubmit="return confirm('Assess active fee schedules to all currently enrolled students? Existing student ledger entries will be preserved.');">
                @csrf
                @if(request('grade_level'))
                    <input type="hidden" name="grade_level" value="{{ request('grade_level') }}">
                @endif
                <button type="submit" class="btn btn-hero-glass btn-sm" title="Push fee definitions to student ledgers">
                    <i data-lucide="refresh-cw" style="color: #ffde1b;"></i>
                    <span>{{ request('grade_level') ? 'Assess ' . request('grade_level') . ' Students' : 'Assess All Enrolled Students' }}</span>
                </button>
            </form>
            <a href="{{ route('admin.fees.create') }}" class="btn btn-hero-gold btn-sm">
                <i data-lucide="plus"></i> <span>Create New Fee</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success" style="padding: 14px 18px; border-radius: 8px; background: #dcfce7; color: #166534; font-weight: 600; display: flex; align-items: center; gap: 10px; border: 1px solid #bbf7d0;">
            <i data-lucide="check-circle-2" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning" style="padding: 14px 18px; border-radius: 8px; background: #fef3c7; color: #92400e; font-weight: 600; display: flex; align-items: center; gap: 10px; border: 1px solid #fde68a;">
            <i data-lucide="alert-triangle" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger" style="padding: 14px 18px; border-radius: 8px; background: #fee2e2; color: #991b1b; font-weight: 600; display: flex; align-items: center; gap: 10px; border: 1px solid #fecaca;">
            <i data-lucide="alert-circle" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Filter Toolbar --}}
    <div class="card" style="padding: 16px 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            {{-- Status Tabs --}}
            <div style="display: flex; gap: 6px; align-items: center;">
                <a href="{{ request()->fullUrlWithQuery(['status' => 'active', 'page' => 1]) }}" class="btn btn-sm" style="font-weight: 700; font-size: 0.8rem; padding: 7px 14px; text-decoration: none; border-radius: 8px; {{ ($status ?? 'active') === 'active' ? 'background: #07095a; color: #fff;' : 'background: #f1f5f9; color: #475569;' }}">
                    Active ({{ $activeCount ?? 0 }})
                </a>
                <a href="{{ request()->fullUrlWithQuery(['status' => 'archived', 'page' => 1]) }}" class="btn btn-sm" style="font-weight: 700; font-size: 0.8rem; padding: 7px 14px; text-decoration: none; border-radius: 8px; {{ ($status ?? 'active') === 'archived' ? 'background: #07095a; color: #fff;' : 'background: #f1f5f9; color: #475569;' }}">
                    Archived ({{ $archivedCount ?? 0 }})
                </a>
                <a href="{{ request()->fullUrlWithQuery(['status' => 'all', 'page' => 1]) }}" class="btn btn-sm" style="font-weight: 700; font-size: 0.8rem; padding: 7px 14px; text-decoration: none; border-radius: 8px; {{ ($status ?? 'active') === 'all' ? 'background: #07095a; color: #fff;' : 'background: #f1f5f9; color: #475569;' }}">
                    All
                </a>
            </div>

            <form action="{{ route('admin.fees.index') }}" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin: 0;">
                <input type="hidden" name="status" value="{{ $status ?? 'active' }}">
                <div style="min-width: 180px;">
                    <select name="grade_level" class="admin-select-pill" style="width: 100%;" onchange="this.form.submit()">
                        <option value="">All Grade Levels</option>
                        <option value="Kindergarten" {{ in_array(request('grade_level'), ['Kinder', 'Kindergarten']) ? 'selected' : '' }}>Kinder / Kindergarten</option>
                        @for($i=1; $i<=6; $i++)
                            <option value="Grade {{ $i }}" {{ request('grade_level') == "Grade {$i}" ? 'selected' : '' }}>Grade {{ $i }}</option>
                        @endfor
                    </select>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="btn btn-navy btn-sm" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px;">
                        <i data-lucide="filter" style="width: 14px; height: 14px;"></i> Filter
                    </button>
                    @if(request()->has('grade_level'))
                        <a href="{{ route('admin.fees.index', ['status' => $status ?? 'active']) }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; justify-content: center; padding: 8px 12px;" title="Clear Filters">
                            <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Main Fees Table --}}
    <div class="card" style="padding: 24px;">
        @if($fees->count() > 0)
            <div class="dashboard-table-wrap">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: collapse; min-width: 720px; font-size: 0.88rem;">
                        <thead>
                            <tr>
                                <th style="padding: 14px 16px;">Fee Name</th>
                                <th style="padding: 14px 16px;">School Year</th>
                                <th style="padding: 14px 16px;">Grade Level</th>
                                <th style="padding: 14px 16px;">Type</th>
                                <th style="padding: 14px 16px;">Amount</th>
                                <th style="padding: 14px 16px;">Status</th>
                                <th style="padding: 14px 16px; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($fees as $fee)
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;">
                                <td style="padding: 14px 16px; font-weight: 800; color: #07095a;">
                                    {{ $fee->name }}
                                </td>
                                <td style="padding: 14px 16px; color: #64748b;">
                                    {{ $fee->schoolYear->name }}
                                </td>
                                <td style="padding: 14px 16px;">
                                    <span class="admin-badge" style="background: rgba(7, 9, 90, 0.08); color: #07095a; border: 1px solid rgba(7, 9, 90, 0.15);">
                                        {{ $fee->grade_level }}
                                    </span>
                                </td>
                                <td style="padding: 14px 16px;">
                                    <span class="admin-badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; text-transform: capitalize;">
                                        {{ $fee->fee_type }}
                                    </span>
                                </td>
                                <td style="padding: 14px 16px; font-weight: 850; color: #07095a; font-size: 0.95rem;">
                                    ₱{{ number_format($fee->amount, 2) }}
                                </td>
                                <td style="padding: 14px 16px;">
                                    @if($fee->isRetired())
                                        <span class="admin-badge" style="background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; font-weight: 700;">
                                            Archived
                                        </span>
                                    @else
                                        <span class="admin-badge" style="background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; font-weight: 700;">
                                            Active
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 14px 16px; text-align: right; white-space: nowrap;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end; align-items: center;">
                                        @if($fee->isRetired())
                                            <form action="{{ route('admin.fees.restore', $fee) }}" method="POST" style="display: inline-block; margin: 0;">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-outline btn-sm" style="padding: 6px 12px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; border-color: #07095a; color: #07095a;">
                                                    <i data-lucide="rotate-ccw" style="width: 13px; height: 13px;"></i> Restore
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.fees.edit', $fee) }}" class="btn btn-gold btn-sm" style="padding: 6px 12px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                                <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                                            </a>
                                        @endif
                                        <form action="{{ route('admin.fees.destroy', $fee) }}" method="POST" onsubmit="return confirm('{{ $fee->isRetired() ? 'Permanently delete this archived fee structure?' : 'Delete or archive this fee structure?' }}');" style="display: inline-block; margin: 0;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm" style="background: transparent; border: 1px solid #fca5a5; color: #cf0707; padding: 6px 10px; font-size: 0.78rem; font-weight: 700; border-radius: 8px;" title="Delete">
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
                    @foreach($fees as $fee)
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid {{ $fee->isRetired() ? '#94a3b8' : '#07095a' }};">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 8px;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 800; color: #07095a; font-size: 0.98rem; word-break: break-word;">{{ $fee->name }}</div>
                                <span style="font-size: 0.75rem; color: #64748b;">{{ $fee->schoolYear->name }}</span>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <div style="font-weight: 900; color: #07095a; font-size: 1.05rem;">₱{{ number_format($fee->amount, 2) }}</div>
                            </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px;">
                            <span class="admin-badge" style="background: rgba(7, 9, 90, 0.08); color: #07095a; border: 1px solid rgba(7, 9, 90, 0.15); font-size: 0.72rem;">
                                {{ $fee->grade_level }}
                            </span>
                            <span class="admin-badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.72rem; text-transform: capitalize;">
                                {{ $fee->fee_type }}
                            </span>
                            @if($fee->isRetired())
                                <span class="admin-badge" style="background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; font-size: 0.72rem; font-weight: 700;">
                                    Archived
                                </span>
                            @else
                                <span class="admin-badge" style="background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; font-size: 0.72rem; font-weight: 700;">
                                    Active
                                </span>
                            @endif
                        </div>

                        <div class="portal-card-actions" style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 8px;">
                            @if($fee->isRetired())
                                <form action="{{ route('admin.fees.restore', $fee) }}" method="POST" style="display: inline-block; margin: 0;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline btn-sm" style="padding: 6px 14px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; border-color: #07095a; color: #07095a;">
                                        <i data-lucide="rotate-ccw" style="width: 13px; height: 13px;"></i> Restore
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('admin.fees.edit', $fee) }}" class="btn btn-gold btn-sm" style="padding: 6px 14px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                    <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                                </a>
                            @endif
                            <form action="{{ route('admin.fees.destroy', $fee) }}" method="POST" onsubmit="return confirm('{{ $fee->isRetired() ? 'Permanently delete this archived fee structure?' : 'Delete or archive this fee structure?' }}');" style="display: inline-block; margin: 0;">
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
                {{ $fees->links('vendor.pagination.cca') }}
            </div>
        @else
            <div style="text-align: center; padding: 48px 20px; color: #94a3b8;">
                <i data-lucide="receipt" style="width: 44px; height: 44px; opacity: 0.5; margin-bottom: 8px;"></i>
                <p style="margin: 0; font-weight: 600; font-size: 0.95rem;">No fee structures defined yet matching your filter.</p>
            </div>
        @endif
    </div>
</div>
@endsection
