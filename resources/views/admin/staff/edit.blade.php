@extends('layouts.dashboard')

@section('title', 'Edit Staff Member - Admin')
@section('page_title', 'Update Staff Account & Permissions')

@section('content')
<style>
    .staff-form-layout {
        display: grid;
        grid-template-columns: 1.3fr 0.9fr;
        gap: 24px;
        align-items: start;
    }
    .staff-form-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
    }
    .staff-preview-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.06);
        position: sticky;
        top: 24px;
    }
    .form-label {
        display: block;
        font-weight: 800;
        margin-bottom: 6px;
        color: #07095a;
        font-size: 0.82rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .form-input-control {
        width: 100%;
        padding: 10px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.88rem;
        color: #1e293b;
        background: #f8fafc;
        transition: all 0.2s ease;
        box-sizing: border-box;
    }
    .form-input-control:focus {
        background: #ffffff;
        border-color: #07095a;
        outline: none;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
    }
    .role-preset-pill {
        padding: 7px 14px;
        border-radius: 999px;
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .role-preset-pill:hover {
        background: #edf2f7;
        color: #07095a;
        border-color: #cbd5e1;
    }
    .role-preset-pill.active {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.18);
    }
    .role-preset-pill.active i {
        color: #ffde1b;
    }
    .perm-category-wrap {
        margin-bottom: 16px;
    }
    .perm-category-title {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .perm-category-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    .perm-card {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 10px 12px;
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
        user-select: none;
    }
    .perm-card:hover {
        border-color: #cbd5e1;
        background: #f8fafc;
    }
    .perm-card.active {
        border-color: #07095a;
        background: #f0f7ff;
        box-shadow: 0 2px 6px rgba(7, 9, 90, 0.06);
    }
    .perm-card input[type="checkbox"] {
        margin-top: 2px;
        accent-color: #07095a;
        width: 15px;
        height: 15px;
        cursor: pointer;
    }

    /* Live Staff Access Card */
    .id-badge-card {
        background: linear-gradient(145deg, #07095a 0%, #0d1e70 100%);
        border-radius: 14px;
        padding: 22px;
        color: #ffffff;
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.2);
        position: relative;
        overflow: hidden;
    }
    .id-badge-card::before {
        content: "";
        position: absolute;
        top: -40px;
        right: -40px;
        width: 130px;
        height: 130px;
        border-radius: 50%;
        background: rgba(255, 222, 27, 0.12);
        pointer-events: none;
    }
    .id-badge-card::after {
        content: "";
        position: absolute;
        bottom: -30px;
        left: -30px;
        width: 110px;
        height: 110px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.05);
        pointer-events: none;
    }

    @media (max-width: 992px) {
        .staff-form-layout { grid-template-columns: 1fr; }
        .staff-preview-card { position: static; margin-top: 24px; }
    }
    @media (max-width: 640px) {
        .staff-name-grid { grid-template-columns: 1fr !important; }
        .staff-contact-role-grid { grid-template-columns: 1fr !important; }
        .perm-category-grid { grid-template-columns: 1fr !important; }
    }
</style>

{{-- Breadcrumb Navigation --}}
<div style="margin-bottom: 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
    <a href="{{ route('admin.staff.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
        <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Back to Staff Directory
    </a>
    <span style="font-size: 0.8rem; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 4px 12px; border-radius: 999px;">
        Personnel ID: #{{ $staff->id }} &bull; {{ $staff->role === 'admin' ? 'Administrator' : 'Faculty Member' }}
    </span>
</div>

@if($errors->any())
    <div style="background: #fef2f2; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.86rem;">
        <div style="font-weight: 800; color: #cf0707; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
            <i data-lucide="alert-circle" style="width: 16px; height: 16px;"></i> Please correct the following errors:
        </div>
        <ul style="color: #b91c1c; margin: 0; padding-left: 20px; line-height: 1.5;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $isMasterAdmin = ($staff->email === 'admin@ccalipacity.edu.ph');
@endphp

<div class="staff-form-layout">
    {{-- Left Column: Edit Form --}}
    <div class="staff-form-card">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid #e2e8f0;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #07095a, #143a91); color: #ffde1b; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);">
                <i data-lucide="user-cog" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="margin: 0; color: #07095a; font-size: 1.35rem; font-weight: 800;">Update Staff Profile</h2>
                <p style="margin: 4px 0 0 0; color: #64748b; font-size: 0.85rem;">Modify credentials, role designations, active status, and granular permissions.</p>
            </div>
        </div>

        <form action="{{ route('admin.staff.update', $staff) }}" method="POST" enctype="multipart/form-data" id="staffEditForm">
            @csrf
            @method('PUT')
            
            {{-- Profile Photo Upload Section --}}
            <div style="margin-bottom: 22px; padding-bottom: 22px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 20px;">
                <div id="photoPreviewContainer" style="width: 84px; height: 84px; border-radius: 50%; border: 3px solid #ffde1b; background: #f8fafc; overflow: hidden; display: flex; align-items: center; justify-content: center; position: relative; flex-shrink: 0; box-shadow: 0 4px 14px rgba(7, 9, 90, 0.08);">
                    <div id="photoDefaultPlaceholder" style="display: {{ $staff->avatar_url ? 'none' : 'flex' }}; align-items: center; justify-content: center; width: 100%; height: 100%; background: #07095a; color: #ffde1b; font-weight: 800; font-size: 1.5rem;">
                        <span id="photoInitialsDisplay">{{ $staff->initials }}</span>
                    </div>
                    <img id="photoPreviewImage" src="{{ $staff->avatar_url ?? '#' }}" alt="{{ $staff->name }}" style="display: {{ $staff->avatar_url ? 'block' : 'none' }}; width: 100%; height: 100%; object-fit: cover;">
                </div>

                <div style="flex: 1;">
                    <label class="form-label">Profile Photo</label>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <button type="button" id="btnChoosePhoto" class="btn btn-outline btn-sm" style="font-size: 0.8rem; padding: 6px 14px; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; font-weight: 700;">
                            <i data-lucide="camera" style="width: 14px; height: 14px;"></i> {{ $staff->avatar_url ? 'Change Photo' : 'Upload Photo' }}
                        </button>
                        <button type="button" id="btnRecropPhoto" class="btn btn-outline btn-sm" style="display: none; font-size: 0.8rem; padding: 6px 14px; align-items: center; gap: 6px; cursor: pointer; font-weight: 700;">
                            <i data-lucide="crop" style="width: 14px; height: 14px;"></i> Adjust Crop
                        </button>
                        <button type="button" id="btnRemovePhoto" class="btn btn-sm" style="display: {{ $staff->avatar_url ? 'inline-flex' : 'none' }}; font-size: 0.78rem; padding: 6px 12px; background: transparent; border: 1px solid #fca5a5; color: #cf0707; border-radius: 8px; cursor: pointer; align-items: center; gap: 4px; font-weight: 700;">
                            <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i> Remove Photo
                        </button>
                        <span id="removedBadge" style="display: none; color: #cf0707; font-size: 0.75rem; font-weight: 700;">(Photo will be removed)</span>
                    </div>
                    <input type="file" name="avatar" id="avatarInput" accept="image/jpeg,image/png,image/webp,image/gif" style="display: none;">
                    <input type="hidden" name="avatar_base64" id="avatarBase64Input" value="">
                    <input type="hidden" name="remove_avatar" id="removeAvatarInput" value="0">
                    <small style="color: #94a3b8; display: block; margin-top: 6px; font-size: 0.76rem;">JPG, PNG, or WEBP up to 5MB. Crop & position frame opens automatically upon photo selection.</small>
                </div>
            </div>

            {{-- Full Name Grid --}}
            <div class="staff-name-grid" style="display: grid; grid-template-columns: 2fr 1fr 2fr; gap: 14px; margin-bottom: 18px;">
                <div>
                    <label class="form-label">First Name <span style="color:#cf0707;">*</span></label>
                    <input type="text" name="first_name" id="firstNameInput" value="{{ old('first_name', $staff->first_name) }}" required class="form-input-control">
                </div>
                <div>
                    <label class="form-label">M.I. <span style="font-weight: 400; color: #64748b; font-size: 0.76rem; text-transform: none;">(Optional)</span></label>
                    <input type="text" name="middle_name" id="middleNameInput" value="{{ old('middle_name', $staff->middle_name) }}" maxlength="10" placeholder="e.g. M." class="form-input-control" style="text-transform: uppercase;">
                </div>
                <div>
                    <label class="form-label">Last Name <span style="color:#cf0707;">*</span></label>
                    <input type="text" name="last_name" id="lastNameInput" value="{{ old('last_name', $staff->last_name) }}" required class="form-input-control">
                </div>
            </div>

            {{-- Credentials & Role Grid --}}
            <div style="margin-bottom: 18px;">
                <label class="form-label">Email Address <span style="color:#cf0707;">*</span></label>
                <input type="email" name="email" id="emailInput" value="{{ old('email', $staff->email) }}" required {{ $isMasterAdmin ? 'readonly' : '' }} class="form-input-control" style="{{ $isMasterAdmin ? 'background: #f1f5f9; cursor: not-allowed;' : '' }}">
                @if($isMasterAdmin)
                    <small style="color: #2563eb; font-size: 0.76rem; margin-top: 4px; display: block; font-weight: 600;">
                        <i data-lucide="lock" style="width: 12px; height: 12px; vertical-align: middle;"></i> Master administrator email address is protected and cannot be altered.
                    </small>
                @endif
            </div>

            <div class="staff-contact-role-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 22px;">
                <div>
                    <label class="form-label">Contact Number</label>
                    <input type="text" name="phone" id="phoneInput" value="{{ old('phone', $staff->phone) }}" placeholder="e.g. 0917-123-4567" class="form-input-control">
                </div>
                <div>
                    <label class="form-label">Portal Role <span style="color:#cf0707;">*</span></label>
                    @if(auth()->id() === $staff->id || $isMasterAdmin)
                        <input type="text" value="{{ ucfirst($staff->role) }}" disabled class="form-input-control" style="background: #f1f5f9; cursor: not-allowed; font-weight: 700;">
                        <input type="hidden" name="role" id="portalRoleSelect" value="{{ $staff->role }}">
                        <small style="color: #64748b; font-size: 0.74rem;">Cannot modify own administrative portal role.</small>
                    @else
                        <select name="role" id="portalRoleSelect" required class="form-input-control" style="font-weight: 700;">
                            <option value="admin" {{ old('role', $staff->role) == 'admin' ? 'selected' : '' }}>Administrator</option>
                            <option value="teacher" {{ old('role', $staff->role) == 'teacher' ? 'selected' : '' }}>Teacher (Faculty)</option>
                        </select>
                    @endif
                </div>
            </div>

            {{-- Account Status Toggle --}}
            <div style="margin-bottom: 22px; padding: 14px 18px; background: {{ $staff->is_active ? '#ecfdf5' : '#fef2f2' }}; border: 1.5px solid {{ $staff->is_active ? '#a7f3d0' : '#fecaca' }}; border-radius: 12px;" id="accountStatusWrap">
                <label style="display: flex; align-items: center; gap: 10px; font-weight: 700; cursor: pointer; margin: 0; font-size: 0.88rem; color: {{ $staff->is_active ? '#065f46' : '#991b1b' }};">
                    @if(auth()->id() === $staff->id || $isMasterAdmin)
                        <input type="hidden" name="is_active" value="1">
                        <i data-lucide="shield-check" style="width: 18px; height: 18px; color: #059669;"></i>
                        <span>Active Master Account <small style="font-weight: 400; opacity: 0.8;">(Self-deactivation is prevented)</small></span>
                    @else
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $staff->is_active) ? 'checked' : '' }} id="isActiveCheckbox" style="accent-color: #059669; width: 17px; height: 17px;">
                        <span id="accountStatusLabel">{{ $staff->is_active ? 'Active Account (Permitted to sign in)' : 'Disabled Account (Login blocked)' }}</span>
                    @endif
                </label>
            </div>

            {{-- Teacher Designation Section --}}
            <div id="teacherDesignationSection" style="display: {{ $staff->role === 'teacher' ? 'block' : 'none' }}; margin-top: 10px; margin-bottom: 22px; padding: 18px 20px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 14px;">
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: #e0e7ff; color: #4338ca; display: flex; align-items: center; justify-content: center;">
                        <i data-lucide="book-open" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #07095a;">Faculty Designation & Teaching Department</h4>
                        <p style="margin: 2px 0 0; font-size: 0.78rem; color: #64748b;">Specify their academic assignment, grade level specialization, and title.</p>
                    </div>
                </div>
                <div>
                    <label class="form-label">Role / Designation Title <span style="color:#cf0707;">*</span></label>
                    <input type="text" id="teacherRoleInput" value="{{ old('admin_role', $staff->role === 'teacher' ? $staff->admin_role : 'Elementary Faculty') }}" placeholder="e.g. Grade 3 Adviser, Science Faculty, English Department" class="form-input-control" style="font-weight: 700;">
                    <small style="color: #64748b; font-size: 0.76rem; display: block; margin-top: 5px;">This title appears on official faculty rosters, teaching loads, and SF9 cards.</small>
                </div>
            </div>

            {{-- Dynamic Admin RBAC Section --}}
            <div id="adminRbacSection" style="display: {{ $staff->role === 'admin' ? 'block' : 'none' }}; margin-top: 10px; margin-bottom: 22px; padding: 20px; background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 14px; box-shadow: 0 2px 10px rgba(7, 9, 90, 0.02);">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
                    <div style="width: 34px; height: 34px; border-radius: 8px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center;">
                        <i data-lucide="shield-check" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #07095a;">Administrative Role & Granular Permissions</h4>
                        <p style="margin: 2px 0 0; font-size: 0.78rem; color: #64748b;">Manage designation title and selectively adjust module permissions.</p>
                    </div>
                </div>

                @if($isMasterAdmin)
                    <div style="background: #eef2ff; border: 1px solid #c7d2fe; padding: 12px 16px; border-radius: 10px; color: #3730a3; font-size: 0.84rem; margin-bottom: 14px; display: flex; align-items: center; gap: 10px;">
                        <i data-lucide="lock" style="width: 18px; height: 18px; flex-shrink: 0; color: #4338ca;"></i>
                        <span><strong>Master Administrator Account:</strong> Holds permanent unrestricted access (`*`) to all institutional modules and settings.</span>
                    </div>
                    <input type="hidden" name="admin_role" value="super_admin">
                @else
                    {{-- Role Preset Pills --}}
                    <div style="margin-bottom: 18px;">
                        <label class="form-label">Role Presets</label>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px;" id="rolePresetPillsWrap">
                            <button type="button" class="role-preset-pill" data-preset="secretary" data-title="School Secretary">
                                <i data-lucide="award" style="width: 14px; height: 14px;"></i> School Secretary
                            </button>
                            <button type="button" class="role-preset-pill" data-preset="finance_officer" data-title="Finance Officer / Cashier">
                                <i data-lucide="banknote" style="width: 14px; height: 14px;"></i> Finance Officer
                            </button>
                            <button type="button" class="role-preset-pill" data-preset="registrar" data-title="Registrar">
                                <i data-lucide="graduation-cap" style="width: 14px; height: 14px;"></i> Registrar
                            </button>
                            <button type="button" class="role-preset-pill" data-preset="super_admin" data-title="Super Administrator">
                                <i data-lucide="shield-alert" style="width: 14px; height: 14px;"></i> Super Admin (All)
                            </button>
                            <button type="button" class="role-preset-pill" data-preset="custom" data-title="Custom Administrator">
                                <i data-lucide="sliders" style="width: 14px; height: 14px;"></i> Custom Role...
                            </button>
                        </div>

                        <label class="form-label">Role / Designation Title <span style="color:#cf0707;">*</span></label>
                        <input type="text" name="admin_role" id="adminRoleInput" value="{{ old('admin_role', $adminRoleTitles[$staff->admin_role] ?? $staff->admin_role ?? 'School Secretary') }}" placeholder="e.g. School Secretary, Finance Officer, Registrar" required class="form-input-control" style="font-weight: 700;">
                        <small style="color: #64748b; font-size: 0.76rem; display: block; margin-top: 5px;">
                            Clicking a preset sets the title and checks standard permissions. You can also customize title and checkboxes freely.
                        </small>
                    </div>

                    {{-- Granular Permissions Grid Grouped by Domain --}}
                    <div style="border-top: 1px dashed #cbd5e1; padding-top: 16px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
                            <label class="form-label" style="margin: 0;">
                                Granular Module Permissions (<span id="permsSelectedCount">0</span>/{{ count($adminModuleDefinitions) }} Granted)
                            </label>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <button type="button" id="btnSelectAllPerms" style="background: none; border: none; color: #2563eb; font-size: 0.76rem; font-weight: 700; cursor: pointer; text-decoration: underline;">Select All</button>
                                <span style="color: #cbd5e1;">|</span>
                                <button type="button" id="btnResetPresetPerms" style="background: none; border: none; color: #64748b; font-size: 0.76rem; font-weight: 700; cursor: pointer; text-decoration: underline;">Reset to Preset</button>
                            </div>
                        </div>

                        @php
                            $groupedModules = $adminModuleGroups ?? \App\Models\User::ADMIN_MODULE_GROUPS;
                        @endphp

                        @foreach($groupedModules as $groupTitle => $groupMeta)
                            <div class="perm-category-wrap">
                                <div class="perm-category-title">
                                    <i data-lucide="{{ $groupMeta['icon'] }}" style="width: 13px; height: 13px; color: #07095a;"></i>
                                    {{ $groupTitle }}
                                </div>
                                <div class="perm-category-grid">
                                    @foreach($groupMeta['keys'] as $modKey)
                                        @if(isset($adminModuleDefinitions[$modKey]))
                                            @php
                                                $modInfo = $adminModuleDefinitions[$modKey];
                                                $isChecked = in_array($modKey, $currentPermissions, true) || in_array('*', $currentPermissions, true);
                                            @endphp
                                            <label class="perm-card {{ $isChecked ? 'active' : '' }}" id="perm_wrapper_{{ $modKey }}">
                                                <input type="checkbox" name="admin_permissions[]" value="{{ $modKey }}" class="perm-checkbox" id="perm_{{ $modKey }}" {{ $isChecked ? 'checked' : '' }}>
                                                <div style="flex: 1;">
                                                    <div style="font-weight: 700; font-size: 0.82rem; color: #07095a; display: flex; align-items: center; gap: 6px;">
                                                        <i data-lucide="{{ $modInfo['icon'] }}" style="width: 14px; height: 14px; color: #2563eb;"></i>
                                                        {{ $modInfo['label'] }}
                                                    </div>
                                                    <div style="font-size: 0.72rem; color: #64748b; line-height: 1.3; margin-top: 3px;">
                                                        {{ $modInfo['description'] }}
                                                    </div>
                                                </div>
                                            </label>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Password Reset / Override --}}
            <div style="margin-bottom: 24px; padding: 18px 20px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px;">
                <label class="form-label">
                    Reset Password <span style="font-weight: 400; color: #64748b; font-size: 0.76rem; text-transform: none;">(Leave blank to keep current password)</span>
                </label>

                <div style="position: relative; display: flex; align-items: center; margin-bottom: 8px;">
                    <input type="password" name="password" id="passwordInput" minlength="8" placeholder="••••••••••••" class="form-input-control" style="padding-right: 80px;">
                    <div style="position: absolute; right: 10px; display: flex; align-items: center; gap: 6px;">
                        <button type="button" id="btnTogglePassword" style="background: none; border: none; color: #64748b; cursor: pointer; padding: 4px; display: flex; align-items: center;" title="Show/Hide Password">
                            <i data-lucide="eye" id="togglePasswordIcon" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                    <button type="button" id="btnGeneratePassword" class="btn btn-outline btn-sm" style="font-size: 0.76rem; padding: 4px 10px; font-weight: 700; display: inline-flex; align-items: center; gap: 5px;">
                        <i data-lucide="key" style="width: 12px; height: 12px;"></i> Generate New Password
                    </button>
                    <span id="genPwNotice" style="display: none; font-size: 0.74rem; font-weight: 700; color: #059669;">
                        <i data-lucide="check" style="width: 12px; height: 12px; vertical-align: middle;"></i> Generated & Set!
                    </span>
                </div>
            </div>

            {{-- Form Submission Actions --}}
            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; margin-top: 24px; padding-top: 18px; border-top: 1px solid #f1f5f9;">
                <a href="{{ route('admin.staff.index') }}" class="btn btn-outline btn-sm" style="padding: 10px 18px;">Cancel</a>
                <button type="submit" class="btn btn-gold btn-sm" style="padding: 10px 24px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 14px rgba(255, 222, 27, 0.3);">
                    <i data-lucide="save" style="width: 15px; height: 15px;"></i> Save Changes
                </button>
            </div>
        </form>
    </div>

    {{-- Right Column: Live Staff ID Card & Access Preview --}}
    <div class="staff-preview-card">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <i data-lucide="id-card" style="width: 16px; height: 16px; color: #07095a;"></i>
                <span style="font-size: 0.84rem; font-weight: 800; color: #07095a; text-transform: uppercase; letter-spacing: 0.04em;">Live Access Card Preview</span>
            </div>
            <span style="font-size: 0.7rem; font-weight: 800; color: #059669; background: #ecfdf5; padding: 2px 8px; border-radius: 999px;">
                ● Live Sync
            </span>
        </div>

        {{-- Simulated CCA Staff Badge --}}
        <div class="id-badge-card">
            {{-- Badge Header --}}
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; position: relative; z-index: 2;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 26px; height: 26px; border-radius: 6px; background: rgba(255, 222, 27, 0.2); display: flex; align-items: center; justify-content: center; color: #ffde1b;">
                        <i data-lucide="shield" style="width: 14px; height: 14px;"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.68rem; font-weight: 900; letter-spacing: 0.08em; color: #ffde1b; line-height: 1.1;">CHRIST CENTERED ACADEMY</div>
                        <div style="font-size: 0.58rem; font-weight: 700; color: #cbd5e1; letter-spacing: 0.04em;">LIPA CITY &bull; OFFICIAL PERSONNEL BADGE</div>
                    </div>
                </div>
                <span id="badgePortalPill" style="font-size: 0.65rem; font-weight: 800; background: rgba(255, 255, 255, 0.18); padding: 2px 8px; border-radius: 999px; text-transform: uppercase;">
                    {{ strtoupper($staff->role) }}
                </span>
            </div>

            {{-- Badge Photo & Primary Identity --}}
            <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 16px; position: relative; z-index: 2;">
                <div id="badgePhotoWrapper" style="width: 68px; height: 68px; border-radius: 50%; border: 2.5px solid #ffde1b; background: rgba(255, 255, 255, 0.1); overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);">
                    <span id="badgeInitials" style="font-size: 1.3rem; font-weight: 900; color: #ffde1b; display: {{ $staff->avatar_url ? 'none' : 'inline' }};">{{ $staff->initials }}</span>
                    <img id="badgeAvatarImg" src="{{ $staff->avatar_url ?? '#' }}" alt="Staff" style="display: {{ $staff->avatar_url ? 'block' : 'none' }}; width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="flex: 1; min-width: 0;">
                    <h3 id="badgeFullName" style="margin: 0; font-size: 1.1rem; font-weight: 900; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.2;">
                        {{ $staff->name }}
                    </h3>
                    <div id="badgeRoleTitle" style="color: #ffde1b; font-size: 0.82rem; font-weight: 700; margin-top: 3px;">
                        {{ $adminRoleTitles[$staff->admin_role] ?? $staff->admin_role ?? ($staff->role === 'teacher' ? 'Faculty Member' : 'Administrator') }}
                    </div>
                    <div id="badgeEmailSnippet" style="color: #cbd5e1; font-size: 0.72rem; margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        {{ $staff->email }}
                    </div>
                </div>
            </div>

            {{-- Badge Footer Bar --}}
            <div style="border-top: 1px solid rgba(255, 255, 255, 0.15); padding-top: 10px; display: flex; align-items: center; justify-content: space-between; font-size: 0.7rem; color: #cbd5e1; position: relative; z-index: 2;">
                <div>
                    <span style="opacity: 0.7;">Contact:</span>
                    <strong id="badgePhoneSnippet" style="color: #ffffff; margin-left: 2px;">{{ $staff->phone ?? '—' }}</strong>
                </div>
                <div id="badgeStatusIndicator" style="display: flex; align-items: center; gap: 4px; color: {{ $staff->is_active ? '#22c55e' : '#ef4444' }}; font-weight: 700;">
                    <i data-lucide="{{ $staff->is_active ? 'check-circle' : 'x-circle' }}" style="width: 12px; height: 12px;"></i>
                    <span id="badgeStatusText">{{ $staff->is_active ? 'Active Identity' : 'Deactivated' }}</span>
                </div>
            </div>
        </div>

        {{-- Access Scope & Permissions Summary --}}
        <div style="margin-top: 20px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                <span style="font-size: 0.78rem; font-weight: 800; color: #07095a; text-transform: uppercase;">
                    Granted Module Scope
                </span>
                <span id="badgePermCountBadge" style="font-size: 0.72rem; font-weight: 800; color: #07095a; background: #eff6ff; padding: 2px 8px; border-radius: 999px;">
                    0 of 9 Modules
                </span>
            </div>
            <div style="width: 100%; height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-bottom: 12px;">
                <div id="badgePermProgressBar" style="width: 0%; height: 100%; background: linear-gradient(90deg, #2563eb, #059669); border-radius: 999px; transition: width 0.3s ease;"></div>
            </div>

            {{-- Active Module Chips List --}}
            <div id="badgeActiveModuleChips" style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px;">
                {{-- Dynamically injected chips --}}
            </div>

            {{-- Security & Verification Status Box --}}
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; font-size: 0.75rem; color: #475569; display: flex; align-items: flex-start; gap: 10px;">
                <i data-lucide="shield" style="width: 16px; height: 16px; color: #2563eb; flex-shrink: 0; margin-top: 2px;"></i>
                <div>
                    <strong style="color: #07095a; display: block; margin-bottom: 2px;">Personnel Integrity & Permissions</strong>
                    <span id="badgeSecurityNotice">Modifications to access permissions take effect on the staff member's next authenticated session.</span>
                </div>
            </div>
        </div>
    </div>
</div>

@include('partials.image-cropper-modal')

<script>
document.addEventListener('DOMContentLoaded', function() {
    const rolePresets = @json($adminRolePresets);
    const adminRoleTitles = @json($adminRoleTitles);
    const moduleDefinitions = @json($adminModuleDefinitions);

    // Form DOM Elements
    const firstNameInput = document.getElementById('firstNameInput');
    const middleNameInput = document.getElementById('middleNameInput');
    const lastNameInput = document.getElementById('lastNameInput');
    const emailInput = document.getElementById('emailInput');
    const phoneInput = document.getElementById('phoneInput');
    const portalRoleSelect = document.getElementById('portalRoleSelect');

    const adminRbacSection = document.getElementById('adminRbacSection');
    const teacherDesignationSection = document.getElementById('teacherDesignationSection');
    const adminRoleInput = document.getElementById('adminRoleInput');
    const teacherRoleInput = document.getElementById('teacherRoleInput');

    const permCheckboxes = document.querySelectorAll('.perm-checkbox');
    const btnSelectAll = document.getElementById('btnSelectAllPerms');
    const btnResetPreset = document.getElementById('btnResetPresetPerms');
    const permsSelectedCount = document.getElementById('permsSelectedCount');
    const rolePresetPills = document.querySelectorAll('.role-preset-pill');

    const passwordInput = document.getElementById('passwordInput');
    const btnTogglePassword = document.getElementById('btnTogglePassword');
    const togglePasswordIcon = document.getElementById('togglePasswordIcon');
    const btnGeneratePassword = document.getElementById('btnGeneratePassword');
    const genPwNotice = document.getElementById('genPwNotice');

    const isActiveCheckbox = document.getElementById('isActiveCheckbox');
    const accountStatusWrap = document.getElementById('accountStatusWrap');
    const accountStatusLabel = document.getElementById('accountStatusLabel');

    // Preview DOM Elements
    const badgePortalPill = document.getElementById('badgePortalPill');
    const badgeInitials = document.getElementById('badgeInitials');
    const badgeAvatarImg = document.getElementById('badgeAvatarImg');
    const photoInitialsDisplay = document.getElementById('photoInitialsDisplay');
    const badgeFullName = document.getElementById('badgeFullName');
    const badgeRoleTitle = document.getElementById('badgeRoleTitle');
    const badgeEmailSnippet = document.getElementById('badgeEmailSnippet');
    const badgePhoneSnippet = document.getElementById('badgePhoneSnippet');
    const badgeStatusIndicator = document.getElementById('badgeStatusIndicator');
    const badgeStatusText = document.getElementById('badgeStatusText');
    const badgePermCountBadge = document.getElementById('badgePermCountBadge');
    const badgePermProgressBar = document.getElementById('badgePermProgressBar');
    const badgeActiveModuleChips = document.getElementById('badgeActiveModuleChips');

    // Photo Cropper logic integration
    const btnRemovePhoto = document.getElementById('btnRemovePhoto');
    const removeAvatarInput = document.getElementById('removeAvatarInput');
    const removedBadge = document.getElementById('removedBadge');

    if (btnRemovePhoto) {
        btnRemovePhoto.addEventListener('click', function() {
            if (removeAvatarInput) removeAvatarInput.value = '1';
            document.getElementById('photoPreviewImage').style.display = 'none';
            document.getElementById('photoDefaultPlaceholder').style.display = 'flex';
            badgeAvatarImg.style.display = 'none';
            badgeInitials.style.display = 'inline';
            btnRemovePhoto.style.display = 'none';
            if (removedBadge) removedBadge.style.display = 'inline';
        });
    }

    if (typeof window.initAvatarCropper === 'function') {
        window.initAvatarCropper({
            avatarInput: document.getElementById('avatarInput'),
            avatarBase64Input: document.getElementById('avatarBase64Input'),
            previewImg: document.getElementById('photoPreviewImage'),
            defaultPlaceholder: document.getElementById('photoDefaultPlaceholder'),
            btnChoose: document.getElementById('btnChoosePhoto'),
            btnRecrop: document.getElementById('btnRecropPhoto'),
            btnClear: document.getElementById('btnRemovePhoto'),
            onUpdate: function(imgSrc) {
                if (imgSrc) {
                    if (removeAvatarInput) removeAvatarInput.value = '0';
                    if (removedBadge) removedBadge.style.display = 'none';
                    badgeAvatarImg.src = imgSrc;
                    badgeAvatarImg.style.display = 'block';
                    badgeInitials.style.display = 'none';
                }
            }
        });
    }

    // Compute composite display name and initials
    function updateIdentityPreview() {
        const first = (firstNameInput.value || '').trim();
        const middle = (middleNameInput.value || '').trim();
        const last = (lastNameInput.value || '').trim();

        let midInitial = '';
        if (middle) {
            const cleanMid = middle.replace(/\./g, '').trim();
            if (cleanMid) midInitial = ' ' + cleanMid.charAt(0).toUpperCase() + '.';
        }

        const fullName = (first || last) ? (first + midInitial + ' ' + last).trim() : 'Staff Member Name';
        badgeFullName.textContent = fullName;

        // Initials calculation
        let inits = '??';
        if (first && last) {
            inits = (first.charAt(0) + last.charAt(0)).toUpperCase();
        } else if (first) {
            inits = first.substring(0, 2).toUpperCase();
        } else if (last) {
            inits = last.substring(0, 2).toUpperCase();
        }
        badgeInitials.textContent = inits;
        if (photoInitialsDisplay) photoInitialsDisplay.textContent = inits;

        badgeEmailSnippet.textContent = (emailInput.value || '').trim() || 'email@ccalipacity.edu.ph';
        badgePhoneSnippet.textContent = (phoneInput.value || '').trim() || '—';
    }

    [firstNameInput, middleNameInput, lastNameInput, emailInput, phoneInput].forEach(inp => {
        inp.addEventListener('input', updateIdentityPreview);
    });

    // Account active state toggle
    if (isActiveCheckbox) {
        isActiveCheckbox.addEventListener('change', function() {
            const isActive = this.checked;
            accountStatusWrap.style.background = isActive ? '#ecfdf5' : '#fef2f2';
            accountStatusWrap.style.borderColor = isActive ? '#a7f3d0' : '#fecaca';
            accountStatusLabel.parentElement.style.color = isActive ? '#065f46' : '#991b1b';
            accountStatusLabel.textContent = isActive ? 'Active Account (Permitted to sign in)' : 'Disabled Account (Login blocked)';
            
            badgeStatusIndicator.style.color = isActive ? '#22c55e' : '#ef4444';
            badgeStatusText.textContent = isActive ? 'Active Identity' : 'Deactivated';
            const icon = badgeStatusIndicator.querySelector('i');
            if (icon) {
                icon.setAttribute('data-lucide', isActive ? 'check-circle' : 'x-circle');
                if (window.lucide) lucide.createIcons();
            }
        });
    }

    // Toggle Admin & Teacher sections based on portal role
    function syncPortalRole() {
        const roleVal = portalRoleSelect ? portalRoleSelect.value : '{{ $staff->role }}';
        const isTeacher = (roleVal === 'teacher');

        if (!isTeacher) {
            if (adminRbacSection) adminRbacSection.style.display = 'block';
            if (teacherDesignationSection) teacherDesignationSection.style.display = 'none';
            if (adminRoleInput) adminRoleInput.name = 'admin_role';
            if (teacherRoleInput) teacherRoleInput.name = '';
            badgePortalPill.textContent = 'ADMINISTRATOR';
            badgePortalPill.style.background = 'rgba(255, 255, 255, 0.18)';
            if (adminRoleInput) badgeRoleTitle.textContent = adminRoleInput.value.trim() || 'Administrator';
            updatePermissionStats();
        } else {
            if (adminRbacSection) adminRbacSection.style.display = 'none';
            if (teacherDesignationSection) teacherDesignationSection.style.display = 'block';
            if (adminRoleInput) adminRoleInput.name = '';
            if (teacherRoleInput) teacherRoleInput.name = 'admin_role';
            badgePortalPill.textContent = 'FACULTY / TEACHER';
            badgePortalPill.style.background = 'rgba(34, 197, 94, 0.25)';
            if (teacherRoleInput) badgeRoleTitle.textContent = teacherRoleInput.value.trim() || 'Faculty Member';
            
            badgePermCountBadge.textContent = 'Faculty Tools';
            badgePermProgressBar.style.width = '100%';
            badgeActiveModuleChips.innerHTML = `
                <span style="font-size:0.7rem;font-weight:700;background:#ecfdf5;color:#065f46;padding:3px 8px;border-radius:6px;border:1px solid #a7f3d0;">
                    ✓ DepEd Term Gradebook
                </span>
                <span style="font-size:0.7rem;font-weight:700;background:#eff6ff;color:#1e40af;padding:3px 8px;border-radius:6px;border:1px solid #bfdbfe;">
                    ✓ Class Attendance Logs
                </span>
                <span style="font-size:0.7rem;font-weight:700;background:#fdf2f8;color:#9d174d;padding:3px 8px;border-radius:6px;border:1px solid #fbcfe8;">
                    ✓ Advisory Roster & SF9
                </span>
                <span style="font-size:0.7rem;font-weight:700;background:#fffbeb;color:#92400e;padding:3px 8px;border-radius:6px;border:1px solid #fde68a;">
                    ✓ Teaching Load Timetable
                </span>
            `;
        }
    }
    if (portalRoleSelect && portalRoleSelect.tagName === 'SELECT') {
        portalRoleSelect.addEventListener('change', syncPortalRole);
    }
    if (adminRoleInput) {
        adminRoleInput.addEventListener('input', function() {
            badgeRoleTitle.textContent = this.value.trim() || 'Administrator';
        });
    }
    if (teacherRoleInput) {
        teacherRoleInput.addEventListener('input', function() {
            badgeRoleTitle.textContent = this.value.trim() || 'Faculty Member';
        });
    }

    // Update Permission Counts, Progress, and Active Chips on the Preview
    function updatePermissionStats() {
        const roleVal = portalRoleSelect ? portalRoleSelect.value : '{{ $staff->role }}';
        if (roleVal === 'teacher') return;

        let checkedCount = 0;
        let chipsHtml = '';

        permCheckboxes.forEach(cb => {
            const wrapper = document.getElementById('perm_wrapper_' + cb.value);
            if (cb.checked) {
                checkedCount++;
                if (wrapper) wrapper.classList.add('active');
                const mod = moduleDefinitions[cb.value];
                const label = mod ? mod.label : cb.value;
                chipsHtml += `
                    <span style="font-size:0.68rem;font-weight:700;background:#eff6ff;color:#1e40af;padding:2px 7px;border-radius:5px;border:1px solid #bfdbfe;white-space:nowrap;">
                        ✓ ${label}
                    </span>
                `;
            } else {
                if (wrapper) wrapper.classList.remove('active');
            }
        });

        const total = permCheckboxes.length || 9;
        const pct = Math.round((checkedCount / total) * 100);

        if (permsSelectedCount) permsSelectedCount.textContent = checkedCount;
        badgePermCountBadge.textContent = `${checkedCount} of ${total} Modules`;
        badgePermProgressBar.style.width = pct + '%';
        badgeActiveModuleChips.innerHTML = chipsHtml || '<span style="font-size:0.72rem;color:#94a3b8;font-style:italic;">No modules currently granted.</span>';
    }

    // Apply Preset Permissions to Checkboxes
    function applyPreset(roleKey) {
        const allowed = rolePresets[roleKey] || [];
        const isSuper = (roleKey === 'super_admin');

        permCheckboxes.forEach(cb => {
            if (isSuper || allowed.includes('*') || allowed.includes(cb.value)) {
                cb.checked = true;
            } else {
                cb.checked = false;
            }
        });

        rolePresetPills.forEach(pill => {
            pill.classList.toggle('active', pill.dataset.preset === roleKey);
        });

        updatePermissionStats();
    }

    // Click handler for Role Preset Pills
    rolePresetPills.forEach(pill => {
        pill.addEventListener('click', function() {
            const presetKey = this.dataset.preset;
            const title = this.dataset.title;

            if (adminRoleInput && title) {
                adminRoleInput.value = title;
                badgeRoleTitle.textContent = title;
            }

            if (presetKey !== 'custom') {
                applyPreset(presetKey);
            } else {
                rolePresetPills.forEach(p => p.classList.toggle('active', p === pill));
                updatePermissionStats();
            }
        });
    });

    permCheckboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            if (adminRoleInput && ['super administrator', 'super_admin'].includes(adminRoleInput.value.trim().toLowerCase())) {
                const totalChecked = Array.from(permCheckboxes).filter(box => box.checked).length;
                if (totalChecked < permCheckboxes.length) {
                    adminRoleInput.value = 'Custom Administrator';
                    if (badgeRoleTitle) badgeRoleTitle.textContent = 'Custom Administrator';
                }
            }
            rolePresetPills.forEach(p => p.classList.toggle('active', p.dataset.preset === 'custom'));
            updatePermissionStats();
        });
    });

    if (btnSelectAll) {
        btnSelectAll.addEventListener('click', function() {
            permCheckboxes.forEach(cb => cb.checked = true);
            const curTitle = (adminRoleInput ? adminRoleInput.value : '').trim().toLowerCase();
            if (curTitle === 'custom administrator' || curTitle === 'super administrator' || curTitle === 'super_admin') {
                if (adminRoleInput) adminRoleInput.value = 'Super Administrator';
                if (badgeRoleTitle) badgeRoleTitle.textContent = 'Super Administrator';
                rolePresetPills.forEach(p => p.classList.toggle('active', p.dataset.preset === 'super_admin'));
            } else {
                rolePresetPills.forEach(p => p.classList.toggle('active', p.dataset.preset === 'custom'));
            }
            updatePermissionStats();
        });
    }

    if (btnResetPreset) {
        btnResetPreset.addEventListener('click', function() {
            const val = (adminRoleInput ? adminRoleInput.value : '').trim().toLowerCase();
            let matchedKey = 'secretary';
            for (const [k, label] of Object.entries(adminRoleTitles)) {
                if (label.toLowerCase() === val || k.toLowerCase() === val) {
                    matchedKey = k;
                    break;
                }
            }
            applyPreset(matchedKey);
        });
    }

    // Password Show / Hide Toggle
    if (btnTogglePassword && passwordInput) {
        btnTogglePassword.addEventListener('click', function() {
            const isPassword = (passwordInput.type === 'password');
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePasswordIcon.setAttribute('data-lucide', isPassword ? 'eye-off' : 'eye');
            if (window.lucide) { lucide.createIcons(); }
        });
    }

    // Generate Strong Password Helper
    if (btnGeneratePassword && passwordInput) {
        btnGeneratePassword.addEventListener('click', function() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%&*';
            let gen = '';
            for (let i = 0; i < 14; i++) {
                gen += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            passwordInput.value = gen;
            passwordInput.type = 'text';
            togglePasswordIcon.setAttribute('data-lucide', 'eye-off');
            if (window.lucide) { lucide.createIcons(); }

            if (genPwNotice) {
                genPwNotice.style.display = 'inline-flex';
                setTimeout(() => { genPwNotice.style.display = 'none'; }, 4000);
            }
        });
    }

    // Initialize preset pill active state matching current staff admin_role (key or display title)
    const currentAdminRole = '{{ strtolower(trim((string) $staff->admin_role)) }}';
    const currentAdminTitle = '{{ strtolower(trim((string) ($adminRoleTitles[$staff->admin_role] ?? $staff->admin_role))) }}';
    let matchedPill = false;
    rolePresetPills.forEach(pill => {
        const pKey = (pill.dataset.preset || '').toLowerCase();
        const pTitle = (pill.dataset.title || '').toLowerCase();
        if (pKey === currentAdminRole || pTitle === currentAdminRole || pTitle === currentAdminTitle) {
            pill.classList.add('active');
            matchedPill = true;
        } else {
            pill.classList.remove('active');
        }
    });
    if (!matchedPill) {
        rolePresetPills.forEach(pill => {
            if (pill.dataset.preset === 'custom') pill.classList.add('active');
        });
    }

    syncPortalRole();
    updateIdentityPreview();
    updatePermissionStats();
});
</script>
@endsection
