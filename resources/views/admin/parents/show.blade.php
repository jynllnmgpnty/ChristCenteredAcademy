@extends('layouts.dashboard')

@section('title', 'Parent Details - Admin')
@section('page_title', 'Parent Profile & Linked Students')

@section('content')
<style>
    .parent-show-grid {
        display: grid;
        grid-template-columns: 1fr 2fr;
        gap: 24px;
    }
    @media (max-width: 900px) {
        .parent-show-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
    <a href="{{ route('admin.registration.index', ['tab' => 'parents']) }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
        <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> Back to Parent Directory
    </a>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('admin.parents.edit', $parent->id) }}" class="btn btn-gold btn-sm" style="font-weight: 800; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 14px rgba(255, 222, 27, 0.3);">
            <i data-lucide="edit-3" style="width: 14px; height: 14px;"></i> Edit Parent Record
        </a>
        @if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasAdminPermission('students')))
            <button type="button" id="btnOpenDeleteParentModal" class="btn btn-sm" style="font-weight: 800; display: inline-flex; align-items: center; gap: 6px; background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; cursor: pointer;">
                <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i> Delete Parent Record
            </button>
        @endif
    </div>
</div>

<div class="parent-show-grid">
    <!-- Parent Profile Info -->
    <div class="card" style="padding: 24px;">
        <div style="text-align: center; margin-bottom: 24px;">
            <div style="width: 84px; height: 84px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffde1b; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; font-weight: 800; margin: 0 auto 14px; border: 3px solid #ffde1b; box-shadow: 0 4px 16px rgba(7, 9, 90, 0.15); overflow: hidden;">
                @if($parent->user?->avatar_url)
                    <img src="{{ $parent->user->avatar_url }}" alt="{{ $parent->full_name }}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                @else
                    {{ substr($parent->first_name, 0, 1) }}{{ substr($parent->last_name, 0, 1) }}
                @endif
            </div>
            <h2 style="margin: 0; font-size: 1.35rem; font-weight: 800; color: #07095a;">{{ $parent->full_name }}</h2>
            @if($parent->occupation)
                <p style="margin: 4px 0 0; color: #64748b; font-size: 0.88rem; font-weight: 600;">{{ $parent->occupation }}</p>
            @endif
        </div>

        <div style="display: flex; flex-direction: column; gap: 14px;">
            <div style="padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
                <div style="font-size: 0.72rem; color: #94a3b8; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 4px;">Email Address</div>
                <div style="color: #1e293b; font-weight: 600; font-size: 0.9rem;">
                    @if($parent->email)
                        <a href="mailto:{{ $parent->email }}" style="color: #1d4ed8; text-decoration: none;">{{ $parent->email }}</a>
                    @else
                        <span style="color: #94a3b8; font-style: italic;">Not provided</span>
                    @endif
                </div>
            </div>
            
            <div style="padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
                <div style="font-size: 0.72rem; color: #94a3b8; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 4px;">Phone Number</div>
                <div style="color: #1e293b; font-weight: 600; font-size: 0.9rem;">
                    {{ $parent->phone ?: 'Not provided' }}
                </div>
            </div>

            <div>
                <div style="font-size: 0.72rem; color: #94a3b8; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 4px;">Residential Address</div>
                <div style="color: #1e293b; font-weight: 600; font-size: 0.9rem; line-height: 1.45;">
                    {{ $parent->address ?: 'Not provided' }}
                </div>
            </div>
        </div>
        
        <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #f1f5f9; text-align: right;">
            <form action="{{ route('admin.parents.destroy', $parent->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this parent record? Linked students will not be deleted.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm" style="background: transparent; border: 1px solid #fca5a5; color: #cf0707; font-weight: 700; border-radius: 8px; padding: 6px 14px; display: inline-flex; align-items: center; gap: 6px;">
                    <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i> Delete Record
                </button>
            </form>
        </div>
    </div>

    <!-- Linked Students Card -->
    <div class="card" style="padding: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #07095a; display: flex; align-items: center; gap: 8px;">
                <i data-lucide="graduation-cap" style="width: 20px; height: 20px; color: #143a91;"></i> 
                Linked Students ({{ $parent->students->count() }})
            </h3>
            <a href="{{ route('admin.registration.index', ['tab' => 'parents', 'open_link_parent' => $parent->id]) }}" class="btn btn-navy btn-sm" style="font-size: 0.8rem; display: inline-flex; align-items: center; gap: 6px;">
                <i data-lucide="plus" style="width: 14px; height: 14px;"></i> Link Child
            </a>
        </div>

        @if($parent->students->count() > 0)
            <div style="display: flex; flex-direction: column; gap: 12px;">
                @foreach($parent->students as $student)
                    <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; display: flex; align-items: center; gap: 16px; background: #ffffff; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.boxShadow='0 4px 14px rgba(7,9,90,0.06)'" onmouseout="this.style.boxShadow='none'">
                        <div style="width: 46px; height: 46px; border-radius: 50%; background: linear-gradient(135deg, #07095a, #143a91); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; border: 2px solid #ffde1b; flex-shrink: 0; overflow: hidden;">
                            @if($student->avatar_url)
                                <img src="{{ $student->avatar_url }}" alt="{{ $student->full_name }}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block;">
                            @else
                                {{ $student->initials }}
                            @endif
                        </div>
                        <div style="flex: 1;">
                            <a href="{{ route('admin.students.show', $student->id) }}" style="text-decoration: none; color: #07095a; font-weight: 800; font-size: 0.98rem; display: block; margin-bottom: 4px;">
                                {{ $student->full_name }}
                            </a>
                            <div style="font-size: 0.82rem; color: #64748b; display: flex; gap: 14px; flex-wrap: wrap;">
                                <span><strong style="color:#1e293b;">ID:</strong> {{ $student->student_number }}</span>
                                <span><strong style="color:#1e293b;">Grade:</strong> {{ $student->grade_level }}</span>
                                <span class="admin-badge" style="background: rgba(207, 7, 7, 0.08); color: #cf0707; border: 1px solid rgba(207, 7, 7, 0.2); font-size: 0.72rem; padding: 2px 8px;">
                                    {{ $student->pivot->relationship ?? 'Guardian' }}
                                </span>
                            </div>
                        </div>
                        <div>
                            @if($student->enrollment_status === 'enrolled')
                                <span class="admin-badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">Enrolled</span>
                            @else
                                <span class="admin-badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">{{ ucfirst($student->enrollment_status) }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div style="text-align: center; padding: 36px 20px; color: #94a3b8; background: #f8fafc; border-radius: 12px; border: 2px dashed #cbd5e1;">
                <i data-lucide="link-2-off" style="width: 40px; height: 40px; margin-bottom: 8px; opacity: 0.5;"></i>
                <p style="margin: 0 0 12px; font-weight: 600;">No students are currently linked to this parent account.</p>
                <a href="{{ route('admin.registration.index', ['tab' => 'parents', 'open_link_parent' => $parent->id]) }}" class="btn btn-gold btn-sm" style="font-weight: 800;">
                    <i data-lucide="plus" style="width: 14px; height: 14px;"></i> Link Child Now
                </a>
            </div>
        @endif
    </div>
</div>

@if(auth()->user() && (auth()->user()->isSuperAdmin() || auth()->user()->hasAdminPermission('students')))
<style>
    .parent-show-del-overlay {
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
    .parent-show-del-card {
        background: #ffffff;
        border-radius: 14px;
        max-width: 480px;
        width: 100%;
        box-shadow: 0 25px 50px -12px rgba(7, 9, 90, 0.35);
        overflow: hidden;
        border: 1px solid #e2e8f0;
        animation: parentShowDelFade 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes parentShowDelFade {
        from { opacity: 0; transform: scale(0.95) translateY(6px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
</style>

<div class="parent-show-del-overlay" id="deleteParentModal">
    <div class="parent-show-del-card">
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

        <form method="POST" action="{{ route('admin.parents.destroy', $parent->id) }}" id="deleteParentModalForm">
            @csrf
            @method('DELETE')
            <input type="hidden" name="redirect_to" value="admin.registration.index">

            <div style="padding: 20px 22px;">
                <p style="margin: 0 0 14px; font-size: 0.88rem; color: #334155; line-height: 1.5;">
                    Are you sure you want to permanently delete the parent/guardian profile for:
                </p>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px;">
                    <div style="font-size: 1rem; font-weight: 800; color: #07095a;">{{ $parent->full_name }}</div>
                    <div style="font-size: 0.82rem; color: #64748b; margin-top: 2px;">{{ $parent->email ?: 'No email registered' }}</div>
                </div>

                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 12px 14px; font-size: 0.82rem; color: #92400e; display: flex; gap: 10px; align-items: flex-start;">
                    <i data-lucide="info" style="width: 16px; height: 16px; flex-shrink: 0; margin-top: 2px;"></i>
                    <div>
                        <strong>Notice:</strong> This action will safely unbind all linked student records ({{ $parent->students->count() }} currently linked). Student profiles will <strong>not</strong> be deleted. The parent portal login account will be permanently removed.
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
    const openBtn = document.getElementById('btnOpenDeleteParentModal');
    const closeBtn = document.getElementById('closeDeleteParentModalBtn');
    const cancelBtn = document.getElementById('cancelDeleteParentModalBtn');

    if (openBtn && deleteModal) {
        openBtn.addEventListener('click', function() {
            deleteModal.style.display = 'flex';
            if (window.lucide) window.lucide.createIcons();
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
@endif
@endsection
