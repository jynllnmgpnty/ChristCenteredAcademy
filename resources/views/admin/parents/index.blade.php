@extends('layouts.dashboard')

@section('title', 'Parent Directory - Admin')
@section('page_title', 'Parent Directory')

@section('content')
<style>
    .directory-table th {
        background: var(--navy-dark);
        color: white;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
        padding: 12px 16px;
        border: none;
    }
    .directory-table td {
        padding: 14px 16px;
        vertical-align: middle;
        border-bottom: 1px solid var(--gray-200);
        color: var(--gray-800);
        font-size: 0.9rem;
    }
    .directory-table tr:hover td {
        background-color: var(--gray-50);
    }
    .parent-name {
        font-weight: 600;
        color: var(--navy-dark);
        display: block;
        margin-bottom: 2px;
    }
    .parent-email {
        font-size: 0.8rem;
        color: var(--gray-500);
    }
    .stat-card {
        background: white;
        border-radius: var(--radius-md);
        padding: 20px;
        box-shadow: var(--shadow-sm);
        display: flex;
        align-items: center;
        gap: 15px;
    }
    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: rgba(43, 76, 126, 0.1);
        color: var(--navy-dark);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .stat-info h4 {
        margin: 0;
        font-size: 0.85rem;
        color: var(--gray-500);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .stat-info .number {
        margin: 5px 0 0;
        font-size: 1.5rem;
        color: var(--navy-dark);
        font-weight: bold;
    }
</style>

<div style="display: flex; gap: 20px; margin-bottom: var(--space-lg);">
    <div class="stat-card" style="flex: 1;">
        <div class="stat-icon">
            <i data-lucide="users" style="width:24px;height:24px;"></i>
        </div>
        <div class="stat-info">
            <h4>Total Registered Parents</h4>
            <div class="number">{{ number_format($totalParents) }}</div>
        </div>
    </div>
    <div class="stat-card" style="flex: 1;">
        <div class="stat-icon" style="background: rgba(190, 24, 45, 0.1); color: var(--red-cca);">
            <i data-lucide="link" style="width:24px;height:24px;"></i>
        </div>
        <div class="stat-info">
            <h4>Linked Student Accounts</h4>
            <div class="number">{{ number_format($linkedStudents) }}</div>
        </div>
    </div>
    <div class="stat-card" style="flex: 1; justify-content: center; background: transparent; box-shadow: none;">
        <a href="{{ route('admin.parents.create') }}" class="btn btn-primary" style="padding: 12px 24px; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="plus" style="width: 18px; height: 18px;"></i> Add New Parent
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding: 18px 20px;">
        <h3 style="margin: 0; font-size: 1.1rem; color: var(--navy-dark);"><i data-lucide="users" style="width: 18px; height: 18px; vertical-align: middle; margin-right: 6px;"></i> Directory List</h3>
        
        <form method="GET" action="{{ route('admin.parents.index') }}" style="display: flex; gap: 10px; flex-wrap: wrap; flex: 1; max-width: 480px; justify-content: flex-end;">
            <input type="text" name="search" class="form-control" placeholder="Search by name, email, phone..." value="{{ $search }}" style="flex: 1; min-width: 180px;" data-auto-search="true">
            <button type="submit" class="btn btn-primary" style="min-height: 38px;"><i data-lucide="search" style="width:16px;height:16px;"></i></button>
            @if($search)
                <a href="{{ route('admin.parents.index') }}" class="btn btn-outline" style="padding: 8px 12px; min-height: 38px; display: inline-flex; align-items: center;">Clear</a>
            @endif
        </form>
    </div>

    <div class="desktop-table-view">
        <div style="overflow-x: auto;">
            <table class="directory-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th>Parent / Guardian</th>
                        <th>Contact Info</th>
                        <th>Linked Students</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($parents as $parent)
                    <tr>
                        <td>
                            <span class="parent-name">{{ $parent->full_name }}</span>
                            @if($parent->occupation)
                                <span style="font-size: 0.8rem; color: var(--gray-500);">{{ $parent->occupation }}</span>
                            @endif
                        </td>
                        <td>
                            @if($parent->email)
                                <div style="margin-bottom: 3px;"><i data-lucide="mail" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;"></i> {{ $parent->email }}</div>
                            @endif
                            @if($parent->phone)
                                <div><i data-lucide="phone" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;"></i> {{ $parent->phone }}</div>
                            @endif
                            @if(!$parent->email && !$parent->phone)
                                <span style="color: var(--gray-400); font-style: italic;">No contact info</span>
                            @endif
                        </td>
                        <td>
                            @if($parent->students->count() > 0)
                                <span class="badge" style="background: var(--navy-dark); color: white; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem;">
                                    {{ $parent->students->count() }} Student(s)
                                </span>
                                <div style="margin-top: 5px; font-size: 0.8rem; color: var(--gray-600);">
                                    @foreach($parent->students->take(2) as $student)
                                        <div>{{ $student->full_name }}</div>
                                    @endforeach
                                    @if($parent->students->count() > 2)
                                        <div><em style="color: var(--gray-400);">+ {{ $parent->students->count() - 2 }} more</em></div>
                                    @endif
                                </div>
                            @else
                                <span style="color: var(--gray-400); font-size: 0.85rem;">None linked</span>
                            @endif
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <a href="{{ route('admin.parents.show', $parent->id) }}" class="btn btn-sm btn-outline" style="padding: 5px 10px; font-size: 0.8rem;">
                                    <i data-lucide="eye" style="width: 14px; height: 14px;"></i> View
                                </a>
                                <a href="{{ route('admin.parents.edit', $parent->id) }}" class="btn btn-sm btn-primary" style="padding: 5px 10px; font-size: 0.8rem;">
                                    <i data-lucide="edit" style="width: 14px; height: 14px;"></i> Edit
                                </a>
                                @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasAdminPermission('students')))
                                    <button type="button" class="btn btn-sm btn-delete-parent"
                                            data-parent-id="{{ $parent->id }}"
                                            data-parent-name="{{ $parent->full_name }}"
                                            data-parent-email="{{ $parent->email }}"
                                            data-students-count="{{ $parent->students->count() }}"
                                            data-delete-url="{{ route('admin.parents.destroy', $parent->id) }}"
                                            style="padding: 5px 10px; font-size: 0.8rem; background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; cursor: pointer; border-radius: var(--radius-sm); display: inline-flex; align-items: center; gap: 4px;"
                                            title="Delete Parent Record">
                                        <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i> Delete
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 40px; color: var(--gray-500);">
                            <i data-lucide="users" style="width:48px;height:48px;color:var(--gray-300);margin-bottom:10px;display:block;margin-left:auto;margin-right:auto;"></i>
                            No parent records found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Cards View (< 768px) --}}
    <div class="mobile-cards-view" style="padding: 14px;">
        @forelse($parents as $parent)
            <div class="portal-card-record">
                <div class="portal-card-record-header">
                    <div style="min-width: 0;">
                        <a href="{{ route('admin.parents.show', $parent->id) }}" class="portal-card-record-title" style="text-decoration: none;">
                            {{ $parent->full_name }}
                        </a>
                        @if($parent->occupation)
                            <div class="portal-card-record-sub">{{ $parent->occupation }}</div>
                        @endif
                    </div>
                    <div>
                        <span class="admin-badge badge-navy" style="font-size: 0.68rem;">
                            {{ $parent->students->count() }} Learner(s)
                        </span>
                    </div>
                </div>

                <div class="portal-card-record-grid">
                    <div class="portal-card-record-item">
                        <span class="portal-card-record-label">Email Address</span>
                        <span class="portal-card-record-value" style="font-family: monospace; font-size: 0.78rem;">
                            {{ $parent->email ?: 'No email on file' }}
                        </span>
                    </div>
                    <div class="portal-card-record-item">
                        <span class="portal-card-record-label">Phone Number</span>
                        <span class="portal-card-record-value">{{ $parent->phone ?: 'No phone on file' }}</span>
                    </div>
                    <div class="portal-card-record-item full-width">
                        <span class="portal-card-record-label">Linked Learners</span>
                        <span class="portal-card-record-value">
                            @if($parent->students->count() > 0)
                                <div style="display: flex; gap: 4px; flex-wrap: wrap; margin-top: 3px;">
                                    @foreach($parent->students as $student)
                                        <a href="{{ route('admin.students.show', $student->id) }}" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 0.72rem;">
                                            <i data-lucide="user" style="width: 11px; height: 11px;"></i> {{ $student->full_name }}
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <span style="color: #94a3b8; font-style: italic; font-size: 0.8rem;">No students linked</span>
                            @endif
                        </span>
                    </div>
                </div>

                <div class="portal-card-record-actions">
                    <a href="{{ route('admin.parents.show', $parent->id) }}" class="btn btn-outline btn-sm" style="flex: 1; min-height: 38px;">
                        <i data-lucide="eye" style="width: 14px; height: 14px;"></i> View
                    </a>
                    <a href="{{ route('admin.parents.edit', $parent->id) }}" class="btn btn-navy btn-sm" style="flex: 1; min-height: 38px; font-weight: 700;">
                        <i data-lucide="edit" style="width: 14px; height: 14px;"></i> Edit
                    </a>
                    @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasAdminPermission('students')))
                        <button type="button" class="btn btn-sm btn-delete-parent"
                                data-parent-id="{{ $parent->id }}"
                                data-parent-name="{{ $parent->full_name }}"
                                data-parent-email="{{ $parent->email }}"
                                data-students-count="{{ $parent->students->count() }}"
                                data-delete-url="{{ route('admin.parents.destroy', $parent->id) }}"
                                style="min-height: 38px; padding: 0 12px; background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; cursor: pointer; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;"
                                title="Delete Parent Record">
                            <i data-lucide="trash-2" style="width: 15px; height: 15px;"></i>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div style="text-align: center; padding: 36px 16px; color: var(--gray-500);">
                No parent records found.
            </div>
        @endforelse
    </div>
    
    @if($parents->hasPages())
    <div style="padding: 20px; border-top: 1px solid var(--gray-200);">
        {{ $parents->links() }}
    </div>
    @endif
</div>

{{-- Standalone Delete Parent Modal --}}
<style>
    .parent-del-overlay {
        position: fixed;
        inset: 0;
        background: rgba(7, 9, 90, 0.55);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 10000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .parent-del-card {
        background: #ffffff;
        border-radius: 14px;
        max-width: 480px;
        width: 100%;
        box-shadow: 0 25px 50px -12px rgba(7, 9, 90, 0.35);
        overflow: hidden;
        border: 1px solid #e2e8f0;
        animation: parentDelFade 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes parentDelFade {
        from { opacity: 0; transform: scale(0.95) translateY(6px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
</style>

<div class="parent-del-overlay" id="deleteParentModal">
    <div class="parent-del-card">
        <div style="padding: 18px 22px; border-bottom: 1px solid #fee2e2; display: flex; justify-content: space-between; align-items: center; background: #fff5f5;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="alert-triangle" style="width: 20px; height: 20px;"></i>
                </div>
                <div>
                    <h3 style="color: #991b1b; margin: 0; font-size: 1.15rem; font-weight: 800;">Delete Parent Record</h3>
                    <p style="margin: 2px 0 0; font-size: 0.8rem; color: #64748b;">Confirm permanent deletion of this guardian</p>
                </div>
            </div>
            <button type="button" id="closeDeleteParentModalBtn" style="background: none; border: none; font-size: 1.4rem; color: #64748b; cursor: pointer; line-height: 1;" aria-label="Close modal">&times;</button>
        </div>

        <form method="POST" action="" id="deleteParentModalForm">
            @csrf
            @method('DELETE')
            <input type="hidden" name="redirect_to" value="admin.parents.index">

            <div style="padding: 20px 22px;">
                <p style="margin: 0 0 14px; font-size: 0.88rem; color: #334155; line-height: 1.5;">
                    Are you sure you want to permanently delete the parent/guardian profile for:
                </p>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px;">
                    <div id="delete_modal_parent_name" style="font-size: 1rem; font-weight: 800; color: #07095a;"></div>
                    <div id="delete_modal_parent_email" style="font-size: 0.82rem; color: #64748b; margin-top: 2px;"></div>
                </div>

                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 12px 14px; font-size: 0.82rem; color: #92400e; display: flex; gap: 10px; align-items: flex-start;">
                    <i data-lucide="info" style="width: 16px; height: 16px; flex-shrink: 0; margin-top: 2px;"></i>
                    <div>
                        <strong>Notice:</strong> This action will safely unbind all linked student records (<span id="delete_modal_linked_count">0</span> currently linked). Student profiles will <strong>not</strong> be deleted. The parent portal login account will be permanently removed.
                    </div>
                </div>
            </div>

            <div style="padding: 14px 22px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-outline" id="cancelDeleteParentModalBtn" style="padding: 8px 16px; font-size: 0.88rem;">Cancel</button>
                <button type="submit" class="btn" style="background: #dc2626; color: white; border: none; padding: 8px 20px; font-size: 0.88rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                    <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i>
                    <span>Delete Parent</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const deleteModal = document.getElementById('deleteParentModal');
    const closeBtn = document.getElementById('closeDeleteParentModalBtn');
    const cancelBtn = document.getElementById('cancelDeleteParentModalBtn');
    const openBtns = document.querySelectorAll('.btn-delete-parent');
    const modalForm = document.getElementById('deleteParentModalForm');
    const modalName = document.getElementById('delete_modal_parent_name');
    const modalEmail = document.getElementById('delete_modal_parent_email');
    const modalCount = document.getElementById('delete_modal_linked_count');

    if (openBtns.length > 0 && deleteModal) {
        openBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const parentName = this.dataset.parentName;
                const parentEmail = this.dataset.parentEmail;
                const studentsCount = this.dataset.studentsCount || '0';
                const deleteUrl = this.dataset.deleteUrl;

                if (modalName) modalName.textContent = parentName;
                if (modalEmail) modalEmail.textContent = parentEmail || 'No email registered';
                if (modalCount) modalCount.textContent = studentsCount;
                if (modalForm) modalForm.action = deleteUrl;

                deleteModal.style.display = 'flex';
                if (window.lucide) window.lucide.createIcons();
            });
        });

        const closeModal = () => {
            deleteModal.style.display = 'none';
        };

        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
        deleteModal.addEventListener('click', function(e) {
            if (e.target === deleteModal) closeModal();
        });
    }
});
</script>
@endsection
