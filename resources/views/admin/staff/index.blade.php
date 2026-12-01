@extends('layouts.dashboard')

@section('title', 'Manage Staff - Admin')
@section('page_title', 'Faculty & Admin Roster')

@section('content')
<style>
    .staff-table-card {
        padding: 0 !important;
        overflow: visible;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.03);
    }
    .staff-table-container {
        width: 100%;
        overflow-x: auto;
    }
    .staff-responsive-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.86rem;
    }
    .staff-responsive-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 14px 16px;
        border-bottom: 2px solid #e2e8f0;
        white-space: nowrap;
        text-align: left;
    }
    .staff-responsive-table thead th.th-actions {
        width: 100px;
        min-width: 100px;
        text-align: center;
    }
    .staff-responsive-table tbody td {
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .staff-responsive-table tbody tr:hover td {
        background: #f8fafc;
    }
    .staff-card-label {
        display: none;
    }
    .staff-card-value {
        display: block;
    }

    /* ── Status dot + text (no pill) ── */
    .staff-status-inline {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.82rem;
        font-weight: 600;
    }
    .staff-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .staff-status-dot--active  { background: #22c55e; box-shadow: 0 0 0 2px rgba(34,197,94,0.2); }
    .staff-status-dot--inactive { background: #ef4444; box-shadow: 0 0 0 2px rgba(239,68,68,0.2); }

    /* ── Permissions: max 3 badges + "+N" chip ── */
    .perm-badge-row {
        display: flex;
        flex-wrap: nowrap;
        gap: 4px;
        align-items: center;
        max-width: 280px;
    }
    .perm-chip-more {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        padding: 2px 7px;
        font-size: 0.68rem;
        font-weight: 800;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
        cursor: default;
        position: relative;
        white-space: nowrap;
    }

    /* ── Actions: inline edit icon + ⋯ dropdown ── */
    .staff-actions-row {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        white-space: nowrap;
    }
    .staff-action-ghost {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: #475569;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
        flex-shrink: 0;
        text-decoration: none;
    }
    .staff-action-ghost:hover {
        background: #f1f5f9;
        color: #07095a;
    }

    /* ⋯ overflow menu */
    .staff-overflow-wrap {
        position: relative;
    }
    .staff-overflow-menu {
        display: none;
        position: absolute;
        right: 0;
        top: calc(100% + 4px);
        min-width: 190px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 10px 30px -4px rgba(7, 9, 90, 0.14), 0 2px 8px -2px rgba(0,0,0,0.06);
        z-index: 9000;
        padding: 4px 0;
        opacity: 0;
        transform: scale(0.95) translateY(-4px);
        transform-origin: top right;
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .staff-overflow-menu.is-open {
        display: block;
        opacity: 1;
        transform: scale(1) translateY(0);
    }
    .staff-overflow-item {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 8px 14px;
        font-size: 0.82rem;
        font-weight: 600;
        color: #334155;
        background: none;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: background 0.12s;
        white-space: nowrap;
    }
    .staff-overflow-item:hover {
        background: #f8fafc;
    }
    .staff-overflow-item--danger {
        color: #dc2626;
    }
    .staff-overflow-item--danger:hover {
        background: #fef2f2;
    }
    .staff-overflow-divider {
        height: 1px;
        background: #f1f5f9;
        margin: 4px 0;
    }

    /* ── Modal Overlay & Card ── */
    .user-delete-modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(7, 9, 90, 0.65);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 99999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .user-delete-modal-card {
        background: #ffffff;
        border-radius: 16px;
        max-width: 460px;
        width: 100%;
        box-shadow: 0 25px 50px -12px rgba(7, 9, 90, 0.35);
        overflow: hidden;
        border: 1px solid #e2e8f0;
        animation: deleteModalFade 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes deleteModalFade {
        from { opacity: 0; transform: scale(0.95) translateY(6px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
    .user-delete-modal-header {
        padding: 18px 22px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f8fafc;
    }
    .user-delete-modal-close {
        background: transparent;
        border: none;
        font-size: 1.4rem;
        color: #64748b;
        cursor: pointer;
        line-height: 1;
        padding: 4px;
        border-radius: 6px;
    }
    .user-delete-modal-close:hover {
        color: #07095a;
        background: #e2e8f0;
    }
    .user-delete-modal-body {
        padding: 22px;
    }
    .user-delete-modal-footer {
        padding: 14px 22px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    /* ── Mobile Card View ── */
    @media (max-width: 850px) {
        .staff-table-card {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }
        .staff-responsive-table,
        .staff-responsive-table tbody {
            display: flex;
            flex-direction: column;
            gap: 14px;
            width: 100%;
        }
        .staff-responsive-table thead {
            display: none;
        }
        .staff-responsive-table tbody tr {
            display: block;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(7, 9, 90, 0.05);
            transition: transform 0.2s ease, opacity 0.2s ease;
        }
        .staff-responsive-table tbody tr:hover td {
            background: transparent;
        }
        .staff-responsive-table tbody td {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px dashed #f1f5f9;
            width: 100%;
            box-sizing: border-box;
        }
        .staff-responsive-table tbody td:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .staff-card-label {
            display: block;
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            flex-shrink: 0;
            min-width: 110px;
            padding-top: 2px;
        }
        .staff-card-value {
            text-align: right;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            word-break: break-word;
        }

        /* Card Header */
        .staff-responsive-table tbody td.cell-staff-header {
            display: block;
            background: #f8fafc;
            margin: -16px -16px 12px -16px;
            padding: 12px 16px;
            border-top-left-radius: 13px;
            border-top-right-radius: 13px;
            border-bottom: 1px solid #e2e8f0;
            width: calc(100% + 32px);
        }
        .staff-responsive-table tbody td.cell-staff-header .staff-card-value {
            align-items: flex-start;
            text-align: left;
        }

        /* Actions in card: horizontal row */
        .staff-responsive-table tbody td.cell-staff-actions {
            display: block;
            padding-top: 12px;
            margin-top: 6px;
            border-top: 1px solid #e2e8f0;
            border-bottom: none;
            width: 100%;
        }
        .staff-responsive-table tbody td.cell-staff-actions .staff-card-value {
            align-items: stretch;
            width: 100%;
        }
        .staff-responsive-table tbody td.cell-staff-actions .staff-actions-row {
            justify-content: flex-end;
        }

        /* Permissions wrap on mobile */
        .perm-badge-row {
            flex-wrap: wrap;
            max-width: 100%;
            justify-content: flex-end;
        }
    }
</style>

<div style="display: flex; flex-direction: column; gap: 20px;">
    {{-- Modern Glowing Admin Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Personnel Directory</span>
            </div>
            <h1 class="admin-hero-title">Faculty & Administrative Roster</h1>
            <p class="admin-hero-subtitle">
                Manage teacher and administrator accounts, assign institutional roles, and configure fine-grained module permissions.
            </p>
        </div>
        <div class="admin-hero-actions">
            @if(auth()->user()->isSuperAdmin())
                <a href="{{ route('admin.staff.create') }}" class="btn btn-hero-gold btn-sm">
                    <i data-lucide="user-plus"></i> <span>Add New Staff Member</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Modern Filter Toolbar --}}
    <div class="card" style="padding: 16px 20px;">
        <form action="{{ route('admin.staff.index') }}" method="GET" style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <label style="font-weight: 700; color: #07095a; font-size: 0.85rem; white-space: nowrap;">Portal Role:</label>
                <select name="role" onchange="this.form.submit()" class="admin-select-pill" style="min-width: 150px;">
                    <option value="">All Staff</option>
                    <option value="teacher" {{ request('role') == 'teacher' ? 'selected' : '' }}>Teachers Only</option>
                    <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admins Only</option>
                </select>
            </div>

            @if(request('role') === 'admin' || !request('role'))
                <div style="display: flex; align-items: center; gap: 10px;">
                    <label style="font-weight: 700; color: #07095a; font-size: 0.85rem; white-space: nowrap;">Designation:</label>
                    <select name="admin_role" onchange="this.form.submit()" class="admin-select-pill" style="min-width: 180px;">
                        <option value="">All Designations</option>
                        @foreach($adminRoleTitles as $rKey => $rLabel)
                            <option value="{{ $rKey }}" {{ request('admin_role') == $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if(request()->hasAny(['role', 'admin_role']))
                <a href="{{ route('admin.staff.index') }}" class="btn btn-outline btn-sm" style="font-size: 0.8rem; padding: 6px 12px; margin-left: auto;">
                    <i data-lucide="rotate-ccw" style="width: 13px; height: 13px;"></i> Clear Filters
                </a>
            @endif
        </form>
    </div>

    {{-- Live AJAX Feedback Banner --}}
    <div id="deleteFeedbackAlert" style="display: none; padding: 12px 18px; border-radius: 12px; font-weight: 600; font-size: 0.88rem; align-items: center; gap: 10px; transition: all 0.3s ease;">
        <i id="deleteFeedbackIcon" data-lucide="check-circle" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
        <span id="deleteFeedbackText"></span>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; padding: 12px 18px; border-radius: 12px; color: #047857; font-weight: 600; font-size: 0.88rem; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background: #fef2f2; border: 1px solid #fecaca; padding: 12px 18px; border-radius: 12px; color: #cf0707; font-weight: 600; font-size: 0.88rem; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="alert-triangle" style="width: 18px; height: 18px;"></i>
            {{ session('error') }}
        </div>
    @endif

    {{-- Main Staff Table / Card View --}}
    <div class="card staff-table-card">
        @if($staff->count() > 0)
            <div class="staff-table-container">
                <table class="staff-responsive-table">
                    <thead>
                        <tr>
                            <th>Staff Member</th>
                            <th>Contact / Email</th>
                            <th>Role & Designation</th>
                            <th>Module Permissions</th>
                            <th>Status</th>
                            <th class="th-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($staff as $member)
                        @php
                            $isSelf = auth()->id() === $member->id;
                            $isMasterAdmin = $member->email === 'admin@ccalipacity.edu.ph';
                            $isSuperAdmin = auth()->user()->isSuperAdmin();
                            $canEdit = $isSuperAdmin || $isSelf;
                            $canDeactivate = !$isSelf && $member->is_active && !$isMasterAdmin && $isSuperAdmin;
                            $canDelete = $isSuperAdmin && !$isSelf && !$isMasterAdmin;
                            $hasOverflow = true; // always show ⋯ for ID Card at minimum
                        @endphp
                        <tr data-user-row="{{ $member->id }}" style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s; {{ !$member->is_active ? 'opacity: 0.6; background: #fafafa;' : '' }}">
                            {{-- Staff Member --}}
                            <td class="cell-staff-header">
                                <span class="staff-card-label">Staff Member</span>
                                <div class="staff-card-value">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        @if($member->avatar_url)
                                            <img src="{{ $member->avatar_url }}" alt="{{ $member->name }}" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #ffde1b; box-shadow: 0 2px 8px rgba(7, 9, 90, 0.1); flex-shrink: 0;">
                                        @else
                                            <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.88rem; font-weight: 800; border: 2px solid #ffde1b; box-shadow: 0 2px 8px rgba(7, 9, 90, 0.1); flex-shrink: 0;">
                                                {{ $member->initials }}
                                            </div>
                                        @endif
                                        <div>
                                            <div style="font-weight: 800; color: #07095a; font-size: 0.92rem;">
                                                {{ $member->name }}
                                                @if($isMasterAdmin)
                                                    <span title="Primary Master Admin" style="display: inline-block; margin-left: 4px; color: #d4af37;">★</span>
                                                @endif
                                            </div>
                                            @if($member->phone)
                                                <div style="font-size: 0.78rem; color: #64748b;">{{ $member->phone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Contact / Email --}}
                            <td>
                                <span class="staff-card-label">Contact / Email</span>
                                <div class="staff-card-value" style="color: #64748b; font-family: monospace; font-size: 0.84rem;">
                                    {{ $member->email }}
                                </div>
                            </td>

                            {{-- Role & Designation --}}
                            <td>
                                <span class="staff-card-label">Role & Designation</span>
                                <div class="staff-card-value">
                                    @if($member->role === 'admin')
                                        <span class="admin-badge" style="background: #07095a; color: #ffffff; border: 1px solid #07095a;">
                                            {{ $member->admin_role_title }}
                                        </span>
                                    @else
                                        <span class="admin-badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">
                                            {{ !empty($member->admin_role) ? $member->admin_role : 'TEACHER' }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- Module Permissions (max 3 + "+N") --}}
                            <td>
                                <span class="staff-card-label">Permissions</span>
                                <div class="staff-card-value">
                                    @if($member->role === 'admin')
                                        @if($member->isSuperAdmin())
                                            <span class="admin-badge" style="background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe;">
                                                Full Access (All Modules)
                                            </span>
                                        @else
                                            @php
                                                $perms = $member->getEffectiveAdminPermissions();
                                                $permLabels = [
                                                    'finance'       => ['Finance',   '#ecfdf5', '#047857', '#a7f3d0'],
                                                    'documents'     => ['Documents', '#eff6ff', '#1d4ed8', '#bfdbfe'],
                                                    'students'      => ['Students',  '#fefce8', '#a16207', '#fef08a'],
                                                    'communication' => ['CMS',       '#fff7ed', '#c2410c', '#fed7aa'],
                                                    'academics'     => ['Academics', '#faf5ff', '#7e22ce', '#e9d5ff'],
                                                    'analytics'     => ['Analytics', '#f8fafc', '#475569', '#cbd5e1'],
                                                ];
                                                $activeBadges = [];
                                                foreach ($permLabels as $permKey => $meta) {
                                                    if (in_array($permKey, $perms)) {
                                                        $activeBadges[] = $meta;
                                                    }
                                                }
                                                $visibleBadges = array_slice($activeBadges, 0, 3);
                                                $overflowBadges = array_slice($activeBadges, 3);
                                            @endphp
                                            <div class="perm-badge-row">
                                                @foreach($visibleBadges as $badge)
                                                    <span class="admin-badge" style="background: {{ $badge[1] }}; color: {{ $badge[2] }}; border: 1px solid {{ $badge[3] }}; font-size: 0.7rem; padding: 2px 7px;">{{ $badge[0] }}</span>
                                                @endforeach
                                                @if(count($overflowBadges) > 0)
                                                    <span class="perm-chip-more" title="{{ implode(', ', array_column($overflowBadges, 0)) }}">
                                                        +{{ count($overflowBadges) }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    @else
                                        <span style="color: #94a3b8; font-size: 0.8rem;">Faculty Portal Only</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Status (dot + text) --}}
                            <td>
                                <span class="staff-card-label">Status</span>
                                <div class="staff-card-value">
                                    @if($member->is_active)
                                        <span class="staff-status-inline" style="color: #16a34a;">
                                            <span class="staff-status-dot staff-status-dot--active"></span> Active
                                        </span>
                                    @else
                                        <span class="staff-status-inline" style="color: #dc2626;">
                                            <span class="staff-status-dot staff-status-dot--inactive"></span> Inactive
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- Actions: Edit icon + ⋯ dropdown --}}
                            <td class="cell-staff-actions">
                                <span class="staff-card-label">Actions</span>
                                <div class="staff-card-value">
                                    <div class="staff-actions-row">
                                        {{-- Edit ghost icon --}}
                                        @if($canEdit)
                                            <a href="{{ route('admin.staff.edit', $member) }}"
                                               class="staff-action-ghost"
                                               title="Edit {{ $member->name }}"
                                               aria-label="Edit {{ $member->name }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                            </a>
                                        @endif

                                        {{-- ⋯ overflow button --}}
                                        <div class="staff-overflow-wrap">
                                            <button type="button"
                                                    class="staff-action-ghost staff-overflow-trigger"
                                                    aria-label="More actions for {{ $member->name }}"
                                                    aria-haspopup="true"
                                                    aria-expanded="false"
                                                    title="More actions">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                            </button>
                                            <div class="staff-overflow-menu" role="menu">
                                                {{-- ID Card --}}
                                                <a href="{{ route('admin.staff.id-card', $member) }}" class="staff-overflow-item" role="menuitem">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                                    View ID Card
                                                </a>

                                                {{-- Deactivate / Activate --}}
                                                @if($canDeactivate)
                                                    <form action="{{ route('admin.staff.destroy', $member) }}" method="POST" class="staff-deactivate-form" style="margin: 0;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="staff-overflow-item" role="menuitem"
                                                                onclick="return confirm('Are you sure you want to deactivate {{ $member->name }}? They will no longer be able to log in.');">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="17" x2="22" y1="11" y2="11"/></svg>
                                                            Deactivate
                                                        </button>
                                                    </form>
                                                @elseif(!$member->is_active && $isSuperAdmin && !$isSelf && !$isMasterAdmin)
                                                    {{-- Placeholder for activate; no route exists yet --}}
                                                    <span class="staff-overflow-item" style="opacity: 0.5; cursor: default;" title="Re-activation is not available yet">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                                                        Activate
                                                    </span>
                                                @endif

                                                {{-- Divider + Delete --}}
                                                @if($canDelete)
                                                    <div class="staff-overflow-divider"></div>
                                                    <button type="button"
                                                            class="staff-overflow-item staff-overflow-item--danger btn-delete-user"
                                                            role="menuitem"
                                                            data-user-id="{{ $member->id }}"
                                                            data-user-name="{{ $member->name }}"
                                                            data-user-email="{{ $member->email }}">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                                        Delete
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0; background: #f8fafc;">
                {{ $staff->appends(request()->query())->links('vendor.pagination.cca') }}
            </div>
        @else
            <div style="text-align: center; padding: 48px 20px; color: #94a3b8;">
                <i data-lucide="users" style="width: 44px; height: 44px; opacity: 0.5; margin-bottom: 8px;"></i>
                <p style="margin: 0; font-weight: 600; font-size: 0.95rem;">No faculty or administrative staff members found matching the selected filter.</p>
            </div>
        @endif
    </div>
</div>

{{-- Delete Confirmation Modal --}}
<div class="user-delete-modal-overlay" id="deleteUserModal">
    <div class="user-delete-modal-card">
        <div class="user-delete-modal-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #07095a;">Confirm User Deletion</h3>
                    <div style="font-size: 0.75rem; color: #64748b;">Super Admin Authorization Required</div>
                </div>
            </div>
            <button type="button" class="user-delete-modal-close" id="closeDeleteModalBtn" aria-label="Close modal">&times;</button>
        </div>
        <div class="user-delete-modal-body">
            <p style="margin: 0 0 14px 0; font-size: 0.95rem; color: #1e293b; font-weight: 700;">
                Delete this user? This can't be undone.
            </p>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px;">
                <div id="deleteTargetUserName" style="font-weight: 800; color: #07095a; font-size: 0.95rem;"></div>
                <div id="deleteTargetUserEmail" style="font-size: 0.8rem; color: #64748b; font-family: monospace; margin-top: 2px;"></div>
            </div>
            <div id="deleteModalError" style="display: none; margin-top: 12px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; padding: 10px 14px; border-radius: 8px; font-size: 0.82rem; font-weight: 600;"></div>
        </div>
        <div class="user-delete-modal-footer">
            <button type="button" class="btn btn-outline" id="cancelDeleteBtn" style="padding: 8px 18px; font-size: 0.85rem;">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirmDeleteBtn" style="padding: 8px 20px; font-size: 0.85rem; font-weight: 700; background: #dc2626; border-color: #dc2626; color: #ffffff; display: inline-flex; align-items: center; gap: 6px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                <span id="confirmDeleteBtnText">Confirm Delete</span>
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    /* ─── Overflow Dropdown Logic ─── */
    let activeMenu = null;

    function closeAllMenus() {
        document.querySelectorAll('.staff-overflow-menu.is-open').forEach(function(menu) {
            menu.classList.remove('is-open');
            var trigger = menu.parentElement.querySelector('.staff-overflow-trigger');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
        activeMenu = null;
    }

    document.querySelectorAll('.staff-overflow-trigger').forEach(function(trigger) {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            var menu = this.nextElementSibling;
            var isOpen = menu.classList.contains('is-open');
            closeAllMenus();
            if (!isOpen) {
                menu.classList.add('is-open');
                this.setAttribute('aria-expanded', 'true');
                activeMenu = menu;
            }
        });
    });

    // Close on outside click
    document.addEventListener('click', function() {
        closeAllMenus();
    });

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeAllMenus();
    });

    // Prevent menu click from closing itself
    document.querySelectorAll('.staff-overflow-menu').forEach(function(menu) {
        menu.addEventListener('click', function(e) {
            // Only stop propagation for non-form items
            if (!e.target.closest('.staff-deactivate-form') && !e.target.closest('.btn-delete-user')) {
                e.stopPropagation();
            }
        });
    });

    /* ─── Delete Modal Logic ─── */
    const modal = document.getElementById('deleteUserModal');
    const closeBtn = document.getElementById('closeDeleteModalBtn');
    const cancelBtn = document.getElementById('cancelDeleteBtn');
    const confirmBtn = document.getElementById('confirmDeleteBtn');
    const confirmBtnText = document.getElementById('confirmDeleteBtnText');
    const targetNameEl = document.getElementById('deleteTargetUserName');
    const targetEmailEl = document.getElementById('deleteTargetUserEmail');
    const errorBox = document.getElementById('deleteModalError');
    const feedbackAlert = document.getElementById('deleteFeedbackAlert');
    const feedbackText = document.getElementById('deleteFeedbackText');
    const feedbackIcon = document.getElementById('deleteFeedbackIcon');

    let currentUserId = null;
    let isDeleting = false;

    function showFeedback(type, message) {
        if (!feedbackAlert) return;
        feedbackAlert.style.display = 'flex';
        feedbackText.textContent = message;
        if (type === 'success') {
            feedbackAlert.style.background = '#ecfdf5';
            feedbackAlert.style.border = '1px solid #a7f3d0';
            feedbackAlert.style.color = '#047857';
            if (feedbackIcon) feedbackIcon.setAttribute('data-lucide', 'check-circle');
        } else {
            feedbackAlert.style.background = '#fef2f2';
            feedbackAlert.style.border = '1px solid #fecaca';
            feedbackAlert.style.color = '#b91c1c';
            if (feedbackIcon) feedbackIcon.setAttribute('data-lucide', 'alert-triangle');
        }
        if (window.lucide) window.lucide.createIcons();
        setTimeout(function() {
            feedbackAlert.style.display = 'none';
        }, 5000);
    }

    function openModal(userId, userName, userEmail) {
        closeAllMenus();
        currentUserId = userId;
        targetNameEl.textContent = userName;
        targetEmailEl.textContent = userEmail || 'No email on record';
        errorBox.style.display = 'none';
        errorBox.textContent = '';
        confirmBtn.disabled = false;
        confirmBtnText.textContent = 'Confirm Delete';
        modal.style.display = 'flex';
        if (window.lucide) window.lucide.createIcons();
    }

    function closeModal() {
        if (isDeleting) return;
        modal.style.display = 'none';
        currentUserId = null;
    }

    document.querySelectorAll('.btn-delete-user').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            openModal(this.dataset.userId, this.dataset.userName, this.dataset.userEmail);
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) closeModal();
        });
    }

    // Escape closes modal too
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal && modal.style.display === 'flex') {
            closeModal();
        }
    });

    if (confirmBtn) {
        confirmBtn.addEventListener('click', async function() {
            if (!currentUserId || isDeleting) return;
            isDeleting = true;
            confirmBtn.disabled = true;
            confirmBtnText.textContent = 'Deleting...';
            errorBox.style.display = 'none';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            try {
                const response = await fetch('/api/users/' + currentUserId, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    }
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    const deletedId = currentUserId;
                    isDeleting = false;
                    closeModal();

                    // Remove row/card with animation
                    document.querySelectorAll('[data-user-row="' + deletedId + '"]').forEach(function(r) {
                        r.style.transition = 'all 0.3s ease';
                        r.style.opacity = '0';
                        r.style.transform = 'scale(0.95)';
                        setTimeout(function() { r.remove(); }, 300);
                    });

                    showFeedback('success', data.message || 'User has been successfully deleted.');
                } else {
                    isDeleting = false;
                    confirmBtn.disabled = false;
                    confirmBtnText.textContent = 'Confirm Delete';
                    errorBox.textContent = data.error || 'Failed to delete user account.';
                    errorBox.style.display = 'block';
                }
            } catch (err) {
                isDeleting = false;
                confirmBtn.disabled = false;
                confirmBtnText.textContent = 'Confirm Delete';
                errorBox.textContent = 'A network error occurred. Please try again.';
                errorBox.style.display = 'block';
            }
        });
    }
});
</script>
@endsection
