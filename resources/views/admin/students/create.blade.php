@extends('layouts.dashboard')

@section('title', 'Add New Student - Admin')
@section('page_title', 'Student Information Sheet Registration')

@section('content')
<style>
    /* Tab System Styling */
    .tab-nav {
        display: flex;
        gap: 8px;
        margin-bottom: 24px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 8px;
        overflow-x: auto;
    }

    .tab-link {
        padding: 10px 18px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        color: #475569;
        font-weight: 700;
        font-size: 0.88rem;
        cursor: pointer;
        transition: all 0.25s ease;
        white-space: nowrap;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .tab-link:hover {
        background: #edf2f7;
        color: #07095a;
        transform: translateY(-1px);
    }

    .tab-link.active {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.2);
    }

    .tab-link.active i {
        color: #ffde1b;
    }

    .tab-pane {
        display: none;
        animation: fadeIn 0.3s ease-in-out;
    }

    .tab-pane.active {
        display: block;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .sub-section-title {
        color: #07095a;
        border-left: 3px solid #ffde1b;
        padding-left: 10px;
        margin-bottom: 16px;
        margin-top: 24px;
        text-transform: uppercase;
        font-size: 0.88rem;
        font-weight: 800;
        letter-spacing: 0.5px;
    }

    .form-group {
        margin-bottom: 16px;
    }

    .form-group label {
        display: block;
        font-weight: 700;
        margin-bottom: 6px;
        color: #1e293b;
        font-size: 0.86rem;
    }

    .form-control {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.9rem;
        transition: all 0.2s;
        box-sizing: border-box;
    }

    .form-control:focus {
        border-color: #07095a;
        outline: none;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.1);
    }

    /* Checklist row styling */
    .checklist-row {
        display: grid;
        grid-template-columns: 2fr 1fr;
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        align-items: center;
        border-radius: 8px;
        transition: background 0.2s;
    }

    .checklist-row:hover {
        background: #f8fafc;
    }

    @keyframes spin {
        100% { transform: rotate(360deg); }
    }

    #autofill-dropzone.dragover {
        border-color: #07095a !important;
        background: #eff6ff !important;
    }
</style>

<div style="margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
    <a href="{{ route('admin.students.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
        <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> Back to Student Directory
    </a>
    <div style="display: flex; align-items: center; gap: 8px;">
        <a href="{{ route('admin.students.import.template') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; color: #1d4ed8; border-color: #bfdbfe; background: #eff6ff;">
            <i data-lucide="download" style="width: 14px; height: 14px;"></i> Download CSV Template
        </a>
    </div>
</div>

<div class="card" style="max-width: 1040px; margin: 0 auto; padding: 28px;">
    <form action="{{ route('admin.students.store') }}" method="POST" enctype="multipart/form-data" id="studentForm" novalidate>
        @csrf
        <input type="hidden" name="_submission_token" value="{{ uniqid('sub_', true) }}">

        {{-- Main profile photo & title --}}
        <div style="display: flex; gap: 24px; margin-bottom: 24px; border-bottom: 2px solid #f1f5f9; padding-bottom: 20px; align-items: flex-end; flex-wrap: wrap;">
            <div style="text-align: center;">
                <div id="photo-preview" style="width: 110px; height: 110px; background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 16px; display: flex; align-items: center; justify-content: center; overflow: hidden; margin-bottom: 10px; position: relative; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.04);">
                    <i data-lucide="user" style="width: 44px; height: 44px; color: #94a3b8;"></i>
                </div>
                <label class="btn btn-sm btn-outline" style="cursor: pointer; padding: 6px 12px; font-size: 0.78rem; display: block; text-align: center; font-weight: 700;">
                    <i data-lucide="camera" style="width: 13px; height: 13px; vertical-align: middle; margin-right: 4px;"></i> Upload Photo
                    <input type="file" name="profile_pic" id="profile_pic" accept="image/*" style="display: none;">
                </label>
                @error('profile_pic') <span style="color: #cf0707; font-size: 0.75rem;">{{ $message }}</span> @enderror
            </div>
            <div style="flex: 1; min-width: 250px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
                    <div>
                        <div style="display: inline-flex; align-items: center; gap: 6px; background: rgba(7, 9, 90, 0.06); padding: 3px 10px; border-radius: 999px; margin-bottom: 6px;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #07095a;"></span>
                            <span style="font-size: 0.75rem; font-weight: 800; color: #07095a; text-transform: uppercase;">Learner Registry</span>
                        </div>
                        <h2 style="margin: 0; color: #07095a; font-size: 1.5rem; font-weight: 800;">Student Information Sheet</h2>
                        <p style="margin: 4px 0 0 0; color: #64748b; font-size: 0.88rem;">Complete the official institutional registry. Fields marked with <span style="color: #cf0707;">*</span> are required.</p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" id="btn-toggle-autofill" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; color: #07095a; border-color: #cbd5e1; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05); padding: 8px 14px; border-radius: 8px;">
                            <i data-lucide="file-spreadsheet" style="width: 16px; height: 16px; color: #16a34a;"></i>
                            <span>Import from Excel / CSV</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Excel / CSV Spreadsheet Auto-Fill Hub --}}
        <div id="spreadsheet-autofill-hub" style="margin-bottom: 24px; background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 12px; padding: 18px 20px; transition: all 0.25s ease;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 12px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #059669; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i data-lucide="file-spreadsheet" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0; color: #07095a; font-size: 0.95rem; font-weight: 800;">Excel &amp; CSV Auto-Fill Import</h4>
                        <p style="margin: 2px 0 0 0; color: #64748b; font-size: 0.8rem;">Upload a spreadsheet (.xlsx, .xls, .csv) to auto-fill matching fields across the 5 registration tabs.</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <a href="{{ route('admin.students.import.template') }}" class="btn btn-outline btn-sm" style="font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px; color: #1d4ed8; border-color: #bfdbfe; background: #eff6ff; padding: 6px 12px; font-weight: 700;">
                        <i data-lucide="download" style="width: 14px; height: 14px;"></i> Download CSV Template
                    </a>
                </div>
            </div>

            {{-- Dropzone Area --}}
            <div id="autofill-dropzone" style="border: 2px dashed #cbd5e1; border-radius: 10px; padding: 20px 16px; text-align: center; background: #ffffff; cursor: pointer; transition: all 0.2s ease;">
                <input type="file" id="autofill_file_input" accept=".csv, .xlsx, .xls, .txt, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" style="display: none;">
                <div id="dropzone-prompt">
                    <i data-lucide="upload-cloud" style="width: 32px; height: 32px; color: #07095a; margin-bottom: 6px;"></i>
                    <p style="margin: 0; font-size: 0.88rem; font-weight: 700; color: #1e293b;">
                        Click to upload spreadsheet or drag &amp; drop file here
                    </p>
                    <p style="margin: 4px 0 0; font-size: 0.78rem; color: #64748b;">
                        Supports Microsoft Excel (.xlsx, .xls) and Comma-Separated Values (.csv)
                    </p>
                </div>

                {{-- Loading Spinner --}}
                <div id="dropzone-loading" style="display: none; padding: 8px 0;">
                    <div style="display: inline-flex; align-items: center; gap: 10px; color: #07095a; font-weight: 700; font-size: 0.88rem;">
                        <div class="spinner" style="width: 20px; height: 20px; border: 2.5px solid #cbd5e1; border-top-color: #07095a; border-radius: 50%; animation: spin 0.8s linear infinite;"></div>
                        <span>Reading spreadsheet &amp; matching registration fields...</span>
                    </div>
                </div>
            </div>

            {{-- Result & Record Navigator (Rendered after successful parse) --}}
            <div id="autofill-results-panel" style="display: none; margin-top: 14px; padding-top: 14px; border-top: 1px solid #e2e8f0;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 10px;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span id="autofill-file-badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 6px; padding: 4px 10px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                            <i data-lucide="check-circle-2" style="width: 14px; height: 14px;"></i>
                            <span id="autofill-filename-text">roster.xlsx</span>
                        </span>
                        <span id="autofill-fields-count-badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 6px; padding: 4px 10px; font-size: 0.8rem; font-weight: 700;">
                            0 fields populated
                        </span>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" id="btn-reupload-spreadsheet" class="btn btn-outline btn-sm" style="font-size: 0.76rem; padding: 4px 10px; font-weight: 700;">
                            <i data-lucide="refresh-cw" style="width: 12px; height: 12px;"></i> Upload Another File
                        </button>
                        <button type="button" id="btn-clear-autofill" class="btn btn-outline btn-sm" style="font-size: 0.76rem; padding: 4px 10px; color: #991b1b; border-color: #fecaca; background: #fff5f5; font-weight: 700;">
                            <i data-lucide="x" style="width: 12px; height: 12px;"></i> Clear Form
                        </button>
                    </div>
                </div>

                {{-- Multi-record selector toolbar --}}
                <div id="autofill-multi-records-toolbar" style="display: none; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 14px; margin-top: 10px; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 0.82rem; font-weight: 700; color: #334155;">Active Record:</span>
                        <select id="autofill-record-select" class="form-control" style="max-width: 320px; font-size: 0.84rem; padding: 6px 10px; height: auto;">
                            <!-- Populated dynamically with students -->
                        </select>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <button type="button" id="btn-prev-autofill-record" class="btn btn-outline btn-sm" style="font-size: 0.78rem; padding: 5px 10px; font-weight: 700;">
                            <i data-lucide="chevron-left" style="width: 14px; height: 14px;"></i> Prev Record
                        </button>
                        <span id="autofill-record-counter" style="font-size: 0.8rem; font-weight: 700; color: #475569; min-width: 60px; text-align: center;">1 / 1</span>
                        <button type="button" id="btn-next-autofill-record" class="btn btn-outline btn-sm" style="font-size: 0.78rem; padding: 5px 10px; font-weight: 700;">
                            Next Record <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                        </button>
                    </div>
                </div>

                {{-- Status message alert --}}
                <div id="autofill-status-alert" style="display: none; margin-top: 10px; padding: 10px 14px; border-radius: 8px; font-size: 0.82rem; font-weight: 600;"></div>
            </div>
        </div>

        {{-- Wizard Progress Bar & Step Tracker --}}
        <div class="wizard-stepper-container" style="margin-bottom: 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 18px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-weight: 800; font-size: 0.8rem; color: #07095a; text-transform: uppercase; letter-spacing: 0.5px;">
                        Step <span id="wizard-step-index">1</span> of 5:
                    </span>
                    <span id="wizard-step-title" style="font-weight: 700; font-size: 0.88rem; color: #1e293b;">Learner Demographics</span>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span id="wizard-autosave-status" style="font-size: 0.74rem; color: #64748b; display: inline-flex; align-items: center; gap: 4px;">
                        <i data-lucide="check-circle-2" style="width: 12px; height: 12px; color: #16a34a;"></i> Autosaved
                    </span>
                    <span id="wizard-percent-text" style="font-weight: 800; font-size: 0.82rem; color: #07095a;">20%</span>
                </div>
            </div>
            <div style="width: 100%; height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden;">
                <div id="wizard-progress-bar" style="width: 20%; height: 100%; background: linear-gradient(90deg, #07095a, #2563eb); transition: width 0.3s ease;"></div>
            </div>
        </div>

        {{-- Autosave Draft Recovery Notice Banner --}}
        <div id="draft-recovery-banner" style="display: none; margin-bottom: 20px; padding: 12px 16px; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 12px;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i data-lucide="history" style="width: 20px; height: 20px; color: #16a34a; flex-shrink: 0;"></i>
                    <div>
                        <div style="font-weight: 800; color: #166534; font-size: 0.86rem;">Unsaved Draft Found</div>
                        <div style="font-size: 0.76rem; color: #15803d;" id="draft-timestamp-text">We found unsaved data from an earlier session. Would you like to restore it?</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" id="btn-restore-draft" class="btn btn-sm btn-navy" style="font-weight: 700; font-size: 0.76rem; padding: 5px 12px;">Restore Draft</button>
                    <button type="button" id="btn-discard-draft" class="btn btn-sm btn-outline" style="font-weight: 700; font-size: 0.76rem; padding: 5px 12px; border-color: #cbd5e1; color: #64748b;">Discard</button>
                </div>
            </div>
        </div>

        {{-- Tab Navigation --}}
        <div class="tab-nav">
            <button type="button" class="tab-link active" data-tab="basic">
                <i data-lucide="user"></i> Basic Info
                <span class="import-tab-badge" id="badge-tab-basic" style="display:none; margin-left: 4px; font-size: 0.72rem; padding: 1px 6px; border-radius: 999px; background: #ffde1b; color: #07095a; font-weight: 800;">0</span>
            </button>
            <button type="button" class="tab-link" data-tab="family">
                <i data-lucide="users"></i> Family Directory
                <span class="import-tab-badge" id="badge-tab-family" style="display:none; margin-left: 4px; font-size: 0.72rem; padding: 1px 6px; border-radius: 999px; background: #ffde1b; color: #07095a; font-weight: 800;">0</span>
            </button>
            <button type="button" class="tab-link" data-tab="residency">
                <i data-lucide="home"></i> Residency & Referral
                <span class="import-tab-badge" id="badge-tab-residency" style="display:none; margin-left: 4px; font-size: 0.72rem; padding: 1px 6px; border-radius: 999px; background: #ffde1b; color: #07095a; font-weight: 800;">0</span>
            </button>
            <button type="button" class="tab-link" data-tab="development">
                <i data-lucide="brain"></i> Dev Flags
                <span class="import-tab-badge" id="badge-tab-development" style="display:none; margin-left: 4px; font-size: 0.72rem; padding: 1px 6px; border-radius: 999px; background: #ffde1b; color: #07095a; font-weight: 800;">0</span>
            </button>
            <button type="button" class="tab-link" data-tab="checklist">
                <i data-lucide="check-square"></i> Document Checklist
                <span class="import-tab-badge" id="badge-tab-checklist" style="display:none; margin-left: 4px; font-size: 0.72rem; padding: 1px 6px; border-radius: 999px; background: #ffde1b; color: #07095a; font-weight: 800;">0</span>
            </button>
        </div>

        {{-- Tab 1: Basic Information --}}
        <div class="tab-pane active" id="tab-basic">
            <h4 class="sub-section-title">Personal Details</h4>
            
            {{-- Demographic duplicate warning banner --}}
            <div id="demographic-dup-alert" style="display: {{ old('first_name') && $errors->has('first_name') && str_contains($errors->first('first_name'), 'Duplicate Record Detected') ? 'block' : 'none' }}; margin-bottom: 18px; padding: 14px 16px; background: #fff1f2; border: 1px solid #fecdd3; border-radius: 10px; color: #be123c; font-size: 0.875rem;">
                <div style="display: flex; align-items: flex-start; gap: 10px;">
                    <i data-lucide="alert-triangle" style="width: 20px; height: 20px; flex-shrink: 0; margin-top: 2px;"></i>
                    <div style="flex: 1;">
                        <span id="demographic-dup-text">{{ $errors->first('first_name') }}</span>
                        <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #fecdd3;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 700; color: #9f1239; margin-bottom: 0;">
                                <input type="checkbox" name="allow_duplicate_demographics" value="1" id="allow_duplicate_demographics" {{ old('allow_duplicate_demographics') ? 'checked' : '' }} style="width: 17px; height: 17px; accent-color: #be123c;">
                                <span>I confirm this is a distinct learner (e.g., twins or shared common name) — Proceed with registration</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid-3">
                <div class="form-group">
                    <label>First Name <span style="color:red;">*</span></label>
                    <input type="text" name="first_name" id="first_name_input" value="{{ old('first_name') }}" required class="form-control" placeholder="First Name">
                    @error('first_name') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>
                
                <div class="form-group">
                    <label>Middle Name</label>
                    <input type="text" name="middle_name" id="middle_name_input" value="{{ old('middle_name') }}" class="form-control" placeholder="Middle Name">
                </div>
                
                <div class="form-group">
                    <label>Last Name <span style="color:red;">*</span></label>
                    <input type="text" name="last_name" id="last_name_input" value="{{ old('last_name') }}" required class="form-control" placeholder="Last Name">
                    @error('last_name') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid-3">
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth" id="dob_input" value="{{ old('date_of_birth') }}" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Age upon Enrollment</label>
                    <input type="number" name="age_upon_enrollment" id="age_input" value="{{ old('age_upon_enrollment') }}" class="form-control" placeholder="Auto-calculated">
                </div>
                
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-control">
                        <option value="">Select Gender...</option>
                        <option value="Male" {{ in_array(strtolower((string)old('gender')), ['male', 'm'], true) ? 'selected' : '' }}>Male</option>
                        <option value="Female" {{ in_array(strtolower((string)old('gender')), ['female', 'f'], true) ? 'selected' : '' }}>Female</option>
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Complete Address</label>
                    <input type="text" name="address" value="{{ old('address') }}" class="form-control" placeholder="Purok, Barangay, City, Province">
                </div>
                <div class="form-group">
                    <label>Number of Siblings (Brothers/Sisters)</label>
                    <input type="number" name="siblings_count" value="{{ old('siblings_count', 0) }}" class="form-control">
                </div>
            </div>

            <h4 class="sub-section-title">Academic & Institutional Registry</h4>
            <div class="grid-3">
                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-xs);">
                        <label style="margin-bottom: 0;">Student Number <span style="color:red;">*</span></label>
                        <button type="button" id="btn-generate-sn" style="background: none; border: none; color: var(--navy-light); font-size: 0.8rem; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 4px; padding: 0;">
                            <i data-lucide="wand-2" style="width: 13px; height: 13px;"></i> Auto-Generate Next ID
                        </button>
                    </div>
                    <input type="text" name="student_number" id="student_number_input" value="{{ old('student_number') }}" required class="form-control" placeholder="e.g. 2026-0001" style="font-family: monospace; font-weight: 700; font-size: 1.05rem;">
                    <div id="sn-feedback" style="font-size: 0.8rem; margin-top: 4px; display: none;"></div>
                    @error('student_number') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label>LRN (Learner Reference Number)</label>
                    <input type="text" name="lrn" id="lrn_input" inputmode="numeric" pattern="[0-9]*" maxlength="12" value="{{ old('lrn') }}" class="form-control" placeholder="12-digit number">
                    <div id="lrn-feedback" style="font-size: 0.8rem; margin-top: 4px; display: none;"></div>
                    @error('lrn') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label>Academic Year <span style="color:red;">*</span></label>
                    <select name="school_year_id" required class="form-control">
                        <option value="">Select Year...</option>
                        @foreach($schoolYears as $sy)
                            <option value="{{ $sy->id }}" {{ old('school_year_id') == $sy->id || ($sy->is_current && !old('school_year_id')) ? 'selected' : '' }}>{{ $sy->name }}</option>
                        @endforeach
                    </select>
                    @error('school_year_id') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Grade Level <span style="color:red;">*</span></label>
                    <select name="grade_level" id="grade_level" required class="form-control">
                        <option value="">Select Grade...</option>
                        <option value="Kindergarten" {{ old('grade_level') == 'Kindergarten' ? 'selected' : '' }}>Kindergarten</option>
                        @for($i=1; $i<=6; $i++)
                            <option value="Grade {{ $i }}" {{ old('grade_level') == "Grade {$i}" ? 'selected' : '' }}>Grade {{ $i }}</option>
                        @endfor
                    </select>
                </div>

                <div class="form-group">
                    <label>Payment Scheme / Plan <span style="color:red;">*</span></label>
                    <select name="payment_scheme" id="payment_scheme_select" required class="form-control" style="font-weight: 600;">
                        <option value="installment" {{ old('payment_scheme', 'installment') == 'installment' ? 'selected' : '' }}>Installment Plan (10 Monthly Terms)</option>
                        <option value="full_payment" {{ old('payment_scheme') == 'full_payment' ? 'selected' : '' }}>Full Payment Plan (One-Time Annual)</option>
                    </select>
                    @error('payment_scheme') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group" style="position: relative;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-xs);">
                        <label style="margin: 0; font-weight: 700;">Discount Policies / Codes <span style="font-weight: 500; font-size: 0.78rem; color: #64748b;">(Multiple Allowed)</span></label>
                        <button type="button" id="btn-browse-discounts" style="background: none; border: none; color: #1d4ed8; font-size: 0.76rem; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 4px; padding: 0;">
                            <i data-lucide="tag" style="width: 12px; height: 12px;"></i> View Policies (Select Multiple)
                        </button>
                    </div>

                    {{-- Selected Discount Chips Container --}}
                    <div id="selected_discounts_container" style="display: none; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;"></div>

                    <div style="display: flex; gap: 6px;">
                        <input type="text" name="discount_code" id="discount_code_input" value="{{ old('discount_code') }}" class="form-control" placeholder="Select policies above or enter codes separated by comma (e.g. SIBLING2, OSF-FULL350)" style="text-transform: uppercase; font-family: monospace; font-weight: 700; font-size: 0.85rem;">
                        <button type="button" id="btn-validate-code" class="btn btn-navy btn-sm" style="padding: 0 14px; font-weight: 700; flex-shrink: 0;">Check</button>
                    </div>
                    <div id="discount-code-preview" style="display: none; margin-top: 6px; padding: 8px 12px; border-radius: 8px; font-size: 0.82rem; font-weight: 600;"></div>
                    @error('discount_code') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label>Date Enrolled</label>
                    <input type="date" name="date_enrolled" value="{{ old('date_enrolled') }}" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label>Remarks</label>
                <input type="text" name="remarks" value="{{ old('remarks') }}" class="form-control" placeholder="Optional notes">
            </div>

            <div style="margin-top: 8px; padding: 12px 16px; border-radius: 10px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; font-size: 0.84rem; display: flex; align-items: center; gap: 10px;">
                <i data-lucide="info" style="width: 18px; height: 18px; color: #2563eb; flex-shrink: 0;"></i>
                <span>
                    <strong>Academic Enrollment &amp; Portal Account:</strong> Admitted and registered students are officially <strong>Enrolled</strong> in school census, class lists, and grade sheets immediately upon registration. Portal login accounts remain in <strong>Pending Invite</strong> status until their activation credentials are dispatched in the Registration Hub.
                </span>
            </div>
        </div>

        {{-- Tab 2: Family Profiles Directory --}}
        <div class="tab-pane" id="tab-family">
            <div class="form-group">
                <label>Parental Marital Status</label>
                <select name="parental_status" class="form-control" style="max-width: 300px;">
                    <option value="">Select status...</option>
                    <option value="Married in Church" {{ old('parental_status') == 'Married in Church' ? 'selected' : '' }}>Married in Church</option>
                    <option value="Married Civilly" {{ old('parental_status') == 'Married Civilly' ? 'selected' : '' }}>Married Civilly</option>
                    <option value="Living Together" {{ old('parental_status') == 'Living Together' ? 'selected' : '' }}>Living Together</option>
                    <option value="Separated" {{ old('parental_status') == 'Separated' ? 'selected' : '' }}>Separated</option>
                    <option value="Annulled" {{ old('parental_status') == 'Annulled' ? 'selected' : '' }}>Annulled</option>
                    <option value="Remarried" {{ old('parental_status') == 'Remarried' ? 'selected' : '' }}>Remarried</option>
                    <option value="Widowed" {{ old('parental_status') == 'Widowed' ? 'selected' : '' }}>Widowed</option>
                    <option value="Other" {{ old('parental_status') == 'Other' ? 'selected' : '' }}>Other</option>
                </select>
            </div>

            {{-- Father Profile --}}
            <h4 class="sub-section-title">Father's Detailed Profile</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>Complete Name</label>
                    <input type="text" name="father_profile[name]" value="{{ old('father_profile.name') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="father_profile[mobile]" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXXX" value="{{ old('father_profile.mobile') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="father_profile[dob]" value="{{ old('father_profile.dob') }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Religion</label>
                    <input type="text" name="father_profile[religion]" value="{{ old('father_profile.religion') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Nationality</label>
                    <input type="text" name="father_profile[nationality]" value="{{ old('father_profile.nationality') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Educational Attainment</label>
                    <input type="text" name="father_profile[education]" value="{{ old('father_profile.education') }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Occupation</label>
                    <input type="text" name="father_profile[occupation]" value="{{ old('father_profile.occupation') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Employer / Company Name</label>
                    <input type="text" name="father_profile[employer]" value="{{ old('father_profile.employer') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Home Address</label>
                    <input type="text" name="father_profile[address]" value="{{ old('father_profile.address') }}" class="form-control">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>FB / Messenger Account Name</label>
                    <input type="text" name="father_profile[fb]" value="{{ old('father_profile.fb') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="father_profile[email]" value="{{ old('father_profile.email') }}" class="form-control">
                </div>
            </div>

            {{-- Mother Profile --}}
            <h4 class="sub-section-title">Mother's Detailed Profile (Maiden Name)</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>Complete Name</label>
                    <input type="text" name="mother_profile[name]" value="{{ old('mother_profile.name') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="mother_profile[mobile]" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXXX" value="{{ old('mother_profile.mobile') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="mother_profile[dob]" value="{{ old('mother_profile.dob') }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Religion</label>
                    <input type="text" name="mother_profile[religion]" value="{{ old('mother_profile.religion') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Nationality</label>
                    <input type="text" name="mother_profile[nationality]" value="{{ old('mother_profile.nationality') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Educational Attainment</label>
                    <input type="text" name="mother_profile[education]" value="{{ old('mother_profile.education') }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Occupation</label>
                    <input type="text" name="mother_profile[occupation]" value="{{ old('mother_profile.occupation') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Employer Name</label>
                    <input type="text" name="mother_profile[employer]" value="{{ old('mother_profile.employer') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Home Address</label>
                    <input type="text" name="mother_profile[address]" value="{{ old('mother_profile.address') }}" class="form-control">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>FB / Messenger Account Name</label>
                    <input type="text" name="mother_profile[fb]" value="{{ old('mother_profile.fb') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="mother_profile[email]" value="{{ old('mother_profile.email') }}" class="form-control">
                </div>
            </div>

            {{-- Guardian Profile --}}
            <h4 class="sub-section-title">Guardian Profile (If not living with parents)</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>Complete Name</label>
                    <input type="text" name="guardian_profile[name]" value="{{ old('guardian_profile.name') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Relationship to Student</label>
                    <input type="text" name="guardian_profile[relationship]" value="{{ old('guardian_profile.relationship') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="guardian_profile[mobile]" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXXX" value="{{ old('guardian_profile.mobile') }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="guardian_profile[email]" value="{{ old('guardian_profile.email') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Occupation</label>
                    <input type="text" name="guardian_profile[occupation]" value="{{ old('guardian_profile.occupation') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Home Address</label>
                    <input type="text" name="guardian_profile[address]" value="{{ old('guardian_profile.address') }}" class="form-control">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>FB / Messenger Account</label>
                    <input type="text" name="guardian_profile[fb]" value="{{ old('guardian_profile.fb') }}" class="form-control">
                </div>
            </div>
        </div>

        {{-- Tab 3: Residency & Marketing Details --}}
        <div class="tab-pane" id="tab-residency">
            <h4 class="sub-section-title">Residency Status</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>Living Status</label>
                    <select name="residency_status" class="form-control">
                        <option value="">Select living setup...</option>
                        <option value="With parents" {{ old('residency_status') == 'With parents' ? 'selected' : '' }}>With parents</option>
                        <option value="With siblings" {{ old('residency_status') == 'With siblings' ? 'selected' : '' }}>With siblings</option>
                        <option value="With grandparents" {{ old('residency_status') == 'With grandparents' ? 'selected' : '' }}>With grandparents</option>
                        <option value="With guardians / others" {{ old('residency_status') == 'With guardians / others' ? 'selected' : '' }}>With guardians / others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Home Ownership</label>
                    <select name="home_ownership" class="form-control">
                        <option value="">Select ownership...</option>
                        <option value="Owned" {{ old('home_ownership') == 'Owned' ? 'selected' : '' }}>Owned</option>
                        <option value="Rented" {{ old('home_ownership') == 'Rented' ? 'selected' : '' }}>Rented</option>
                        <option value="Living with relatives" {{ old('home_ownership') == 'Living with relatives' ? 'selected' : '' }}>Living with relatives</option>
                        <option value="Other" {{ old('home_ownership') == 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Last School Attended</label>
                    <input type="text" name="previous_school" value="{{ old('previous_school') }}" class="form-control" placeholder="Name of School">
                </div>
            </div>

            <h4 class="sub-section-title">Transferee & Disciplinary Background Checks</h4>
            <div class="form-group">
                <label>Disciplinary History Check</label>
                <textarea name="disciplinary_history" rows="3" class="form-control" placeholder="Provide description of previous disciplinary incidents, warnings, or behavior flags if transferee. Leave blank if none.">{{ old('disciplinary_history') }}</textarea>
            </div>

            <h4 class="sub-section-title">Marketing & Referral Metrics</h4>
            <div class="form-group">
                <label>How did you learn about Christ Centered Academy?</label>
                <select name="marketing_referral" class="form-control" style="max-width: 300px;">
                    <option value="">Select marketing metric...</option>
                    <option value="Tarpaulin" {{ old('marketing_referral') == 'Tarpaulin' ? 'selected' : '' }}>Tarpaulin Signages</option>
                    <option value="Flyers" {{ old('marketing_referral') == 'Flyers' ? 'selected' : '' }}>Flyers & Brochures</option>
                    <option value="Internet / Social Media" {{ old('marketing_referral') == 'Internet / Social Media' ? 'selected' : '' }}>Internet / Facebook Page</option>
                    <option value="Friends / Neighbors" {{ old('marketing_referral') == 'Friends / Neighbors' ? 'selected' : '' }}>Friends / Neighbors Recommendations</option>
                    <option value="Signage / Drive-by" {{ old('marketing_referral') == 'Signage / Drive-by' ? 'selected' : '' }}>School Site Signage</option>
                    <option value="Others" {{ old('marketing_referral') == 'Others' ? 'selected' : '' }}>Others</option>
                </select>
            </div>
        </div>

        {{-- Tab 4: Special Development Flags --}}
        <div class="tab-pane" id="tab-development">
            <h4 class="sub-section-title">Student Developmental & Learning Evaluation Flags</h4>
            <p style="color: var(--gray-500); font-size: 0.85rem; margin-bottom: var(--space-md);">
                Input any special flags or behavioral tags requiring monitoring or active classroom interventions by instructors.
            </p>

            <div class="form-group">
                <label>1. Physical Challenges / Allergies / Medical Issues</label>
                <input type="text" name="dev_flags_physical" value="{{ old('dev_flags_physical') }}" class="form-control" placeholder="Allergies, asthma, vision, hearing, etc.">
            </div>

            <div class="form-group">
                <label>2. Social Difficulties (dealing with peers or adults)</label>
                <input type="text" name="dev_flags_social" value="{{ old('dev_flags_social') }}" class="form-control" placeholder="Difficulty making friends, excessive shyness, isolation, etc.">
            </div>

            <div class="form-group">
                <label>3. Emotional Outbursts (tantrums / behavioral controls)</label>
                <input type="text" name="dev_flags_emotional" value="{{ old('dev_flags_emotional') }}" class="form-control" placeholder="Tantrums, crying fits, aggression tags, behavioral triggers.">
            </div>

            <div class="form-group">
                <label>4. Cognitive / Mental Difficulties (mathematics, spelling, reading)</label>
                <input type="text" name="dev_flags_cognitive" value="{{ old('dev_flags_cognitive') }}" class="form-control" placeholder="Struggles in reading level, mathematics logic, spelling backlogs.">
            </div>

            <div class="form-group">
                <label>5. Verbal / Speech Expression limitations</label>
                <input type="text" name="dev_flags_speech" value="{{ old('dev_flags_speech') }}" class="form-control" placeholder="Speech impediments, late talking, expression limits.">
            </div>
        </div>

        {{-- Tab 5: Document checklists --}}
        <div class="tab-pane" id="tab-checklist">
            <h4 class="sub-section-title">Grade-Specific Document Requirements Check</h4>
            <p style="color: var(--gray-500); font-size: 0.85rem; margin-bottom: var(--space-md);">
                Dynamic checklists will activate based on the student's selected grade level.
            </p>

            <div style="background: var(--off-white); border-radius: var(--radius-md); border: 1px solid var(--gray-200); padding: var(--space-md);">
                
                {{-- Global Core Items --}}
                <div class="checklist-row">
                    <div>
                        <strong>Interview with School Head</strong>
                        <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Primary screening interview results.</p>
                    </div>
                    <select name="document_checklist[interview]" class="form-control">
                        <option value="no" {{ old('document_checklist.interview') == 'no' ? 'selected' : '' }}>Not Received</option>
                        <option value="yes" {{ old('document_checklist.interview', 'yes') == 'yes' ? 'selected' : '' }}>Completed / Received</option>
                    </select>
                </div>

                <div class="checklist-row">
                    <div>
                        <strong>Original PSA Birth Certificate</strong>
                        <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">PSA certified birth copy registry.</p>
                    </div>
                    <select name="document_checklist[psa]" class="form-control">
                        <option value="no" {{ old('document_checklist.psa') == 'no' ? 'selected' : '' }}>Not Received</option>
                        <option value="yes" {{ old('document_checklist.psa') == 'yes' ? 'selected' : '' }}>Received</option>
                        <option value="to_follow" {{ old('document_checklist.psa') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                    </select>
                </div>

                <div class="checklist-row">
                    <div>
                        <strong>Two 2x2 Photos (White Background)</strong>
                        <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">ID profile headshots.</p>
                    </div>
                    <select name="document_checklist[photos]" class="form-control">
                        <option value="no" {{ old('document_checklist.photos') == 'no' ? 'selected' : '' }}>Not Received</option>
                        <option value="yes" {{ old('document_checklist.photos') == 'yes' ? 'selected' : '' }}>Received</option>
                        <option value="to_follow" {{ old('document_checklist.photos') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                    </select>
                </div>

                {{-- Kindergarten Only Checklists --}}
                <div id="check-kinder-block" style="display:none;">
                    <!-- Kindergarten is blocked entirely by above 3 requirements -->
                </div>

                {{-- Grade 1 Specific Checklists --}}
                <div id="check-grade1-block" style="display:none;">
                    <div class="checklist-row">
                        <div>
                            <strong>Kindergarten Progress Report Card (SF9)</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Kindergarten final grades block.</p>
                        </div>
                        <select name="document_checklist[sf9_kinder]" class="form-control">
                            <option value="no">Not Received</option>
                            <option value="yes">Received</option>
                            <option value="to_follow">To Follow</option>
                        </select>
                    </div>
                    
                    <div class="checklist-row">
                        <div>
                            <strong>ECCD Checklist</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Early Childhood Care and Development metrics.</p>
                        </div>
                        <select name="document_checklist[eccd]" class="form-control">
                            <option value="no">Not Received</option>
                            <option value="yes">Received</option>
                            <option value="to_follow">To Follow</option>
                        </select>
                    </div>

                    <div class="checklist-row">
                        <div>
                            <strong>Kindergarten Certificate of Completion</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Moving up certification.</p>
                        </div>
                        <select name="document_checklist[kinder_certificate]" class="form-control">
                            <option value="no">Not Received</option>
                            <option value="yes">Received</option>
                            <option value="to_follow">To Follow</option>
                        </select>
                    </div>

                    <div class="checklist-row">
                        <div>
                            <strong>Learner Permanent Record (SF10-ES) / Form 137</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Permanent elementary records tracker.</p>
                        </div>
                        <select name="document_checklist[sf10_es]" class="form-control">
                            <option value="no">Not Received</option>
                            <option value="yes">Received</option>
                            <option value="to_follow" selected>To Follow</option>
                        </select>
                    </div>
                </div>

                {{-- Transferee (Grade 2 to 6) Specific Checklists --}}
                <div id="check-transferee-block" style="display:none;">
                    <div class="checklist-row">
                        <div>
                            <strong>Original Report Card / Progress Report Card (SF9)</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Previous school year end report.</p>
                        </div>
                        <select name="document_checklist[sf9_transferee]" class="form-control">
                            <option value="no">Not Received</option>
                            <option value="yes">Received</option>
                            <option value="to_follow">To Follow</option>
                        </select>
                    </div>

                    <div class="checklist-row">
                        <div>
                            <strong>Transcript of Records (SF10)</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Student permanent progress card.</p>
                        </div>
                        <select name="document_checklist[sf10_transferee]" class="form-control">
                            <option value="no">Not Received</option>
                            <option value="yes">Received</option>
                            <option value="to_follow" selected>To Follow</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Wizard Stepper Footer Navigation --}}
        <div style="margin-top: 32px; padding-top: 20px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
            <div>
                <button type="button" id="btn-wizard-prev" class="btn btn-outline" style="display: none; align-items: center; gap: 8px; font-weight: 700; padding: 10px 20px; border-color: #cbd5e1; color: #475569;">
                    <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
                    <span>Previous Step</span>
                </button>
            </div>
            <div style="display: flex; align-items: center; gap: 12px;">
                <a href="{{ route('admin.students.index') }}" style="text-decoration: none; color: #64748b; font-weight: 600; font-size: 0.88rem; padding: 8px 12px;">Cancel</a>
                
                <button type="button" id="btn-wizard-next" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 700; padding: 10px 24px; font-size: 0.95rem; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.18);">
                    <span id="btn-wizard-next-label">Next: Family Directory</span>
                    <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
                </button>

                <button type="submit" id="btn-submit-student" class="btn btn-gold" style="display: none; padding: 10px 28px; font-weight: 800; font-size: 0.95rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(244, 208, 63, 0.4); align-items: center; gap: 8px; color: #07095a;">
                    <i data-lucide="user-check" style="width: 18px; height: 18px;"></i>
                    <span id="btn-submit-text">Create Student Profile</span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Wizard Stepper Navigation System
    const tabs = document.querySelectorAll('.tab-link');
    const panes = document.querySelectorAll('.tab-pane');
    const wizardSteps = [
        { id: 'basic', title: 'Learner Demographics', nextLabel: 'Next: Family Directory' },
        { id: 'family', title: 'Family Directory', nextLabel: 'Next: Residency & Referral' },
        { id: 'residency', title: 'Residency & Academic Profile', nextLabel: 'Next: Developmental Flags' },
        { id: 'development', title: 'Developmental Flags', nextLabel: 'Next: Document Checklist' },
        { id: 'checklist', title: 'Document Checklist & Finalize', nextLabel: '' }
    ];
    let currentStepIdx = 0;

    const btnPrev = document.getElementById('btn-wizard-prev');
    const btnNext = document.getElementById('btn-wizard-next');
    const btnNextLabel = document.getElementById('btn-wizard-next-label');
    const btnSubmit = document.getElementById('btn-submit-student');
    const stepIndexSpan = document.getElementById('wizard-step-index');
    const stepTitleSpan = document.getElementById('wizard-step-title');
    const progressBar = document.getElementById('wizard-progress-bar');
    const percentText = document.getElementById('wizard-percent-text');

    function goToStep(index) {
        if (index < 0 || index >= wizardSteps.length) return;
        currentStepIdx = index;
        const currentStep = wizardSteps[currentStepIdx];

        // Update tabs and panes
        tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === currentStep.id));
        panes.forEach(p => p.classList.toggle('active', p.id === `tab-${currentStep.id}`));

        // Update Stepper header
        if (stepIndexSpan) stepIndexSpan.textContent = currentStepIdx + 1;
        if (stepTitleSpan) stepTitleSpan.textContent = currentStep.title;
        const percent = Math.round(((currentStepIdx + 1) / wizardSteps.length) * 100);
        if (progressBar) progressBar.style.width = percent + '%';
        if (percentText) percentText.textContent = percent + '%';

        // Update footer buttons
        if (btnPrev) btnPrev.style.display = currentStepIdx > 0 ? 'inline-flex' : 'none';
        if (currentStepIdx === wizardSteps.length - 1) {
            if (btnNext) btnNext.style.display = 'none';
            if (btnSubmit) btnSubmit.style.display = 'inline-flex';
        } else {
            if (btnNext) btnNext.style.display = 'inline-flex';
            if (btnNextLabel) btnNextLabel.textContent = currentStep.nextLabel;
            if (btnSubmit) btnSubmit.style.display = 'none';
        }

        // Scroll smoothly to top of card on step change
        const cardElem = document.querySelector('.wizard-stepper-container');
        if (cardElem) cardElem.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // Step validation guard before moving forward
    function validateStep(index) {
        if (index === 0) { // Demographics step
            const fName = document.querySelector('input[name="first_name"]');
            const lName = document.querySelector('input[name="last_name"]');
            const sn = document.querySelector('input[name="student_number"]');
            const sy = document.querySelector('select[name="school_year_id"]');
            const grade = document.querySelector('select[name="grade_level"]');
            const scheme = document.querySelector('select[name="payment_scheme"]');

            const missing = [];
            if (fName && !fName.value.trim()) missing.push(fName);
            if (lName && !lName.value.trim()) missing.push(lName);
            if (sn && !sn.value.trim()) missing.push(sn);
            if (sy && !sy.value.trim()) missing.push(sy);
            if (grade && !grade.value.trim()) missing.push(grade);
            if (scheme && !scheme.value.trim()) missing.push(scheme);

            if (missing.length > 0) {
                missing.forEach(input => {
                    input.classList.add('is-invalid');
                    input.style.borderColor = '#dc2626';
                    input.addEventListener('input', () => {
                        input.classList.remove('is-invalid');
                        input.style.borderColor = '';
                    }, { once: true });
                });
                missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                missing[0].focus();
                const fieldName = missing[0].getAttribute('placeholder') || missing[0].name;
                if (typeof Toast !== 'undefined' && Toast.warning) {
                    Toast.warning(`Please fill in the required field: ${fieldName} (*)`);
                } else {
                    alert(`Please fill in the required field: ${fieldName} (*)`);
                }
                return false;
            }
        }
        return true;
    }

    if (btnNext) {
        btnNext.addEventListener('click', () => {
            if (validateStep(currentStepIdx)) {
                goToStep(currentStepIdx + 1);
            }
        });
    }

    if (btnPrev) {
        btnPrev.addEventListener('click', () => {
            goToStep(currentStepIdx - 1);
        });
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetId = this.dataset.tab;
            const targetIdx = wizardSteps.findIndex(s => s.id === targetId);
            if (targetIdx !== -1) {
                if (targetIdx > currentStepIdx && !validateStep(currentStepIdx)) return;
                goToStep(targetIdx);
            }
        });
    });

    // 2. LocalStorage Draft Autosave & Recovery System
    const form = document.getElementById('studentForm');
    const DRAFT_KEY = 'cca_student_create_draft';
    const draftBanner = document.getElementById('draft-recovery-banner');
    const draftTimeText = document.getElementById('draft-timestamp-text');
    const btnRestore = document.getElementById('btn-restore-draft');
    const btnDiscard = document.getElementById('btn-discard-draft');
    const autosaveStatus = document.getElementById('wizard-autosave-status');

    function saveDraft() {
        if (!form) return;
        const formData = new FormData(form);
        const draftObj = {};
        formData.forEach((value, key) => {
            if (key === '_token' || key === '_submission_token' || key === 'profile_pic') return;
            draftObj[key] = value;
        });

        const hasSubstantialData = (draftObj.first_name && draftObj.first_name.length > 1) ||
                                   (draftObj.last_name && draftObj.last_name.length > 1) ||
                                   (draftObj.lrn && draftObj.lrn.length > 3);
        if (!hasSubstantialData) return;

        localStorage.setItem(DRAFT_KEY, JSON.stringify({
            data: draftObj,
            time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
            date: new Date().toLocaleDateString()
        }));

        if (autosaveStatus) {
            autosaveStatus.innerHTML = '<i data-lucide="check-circle-2" style="width: 12px; height: 12px; color: #16a34a;"></i> Autosaved';
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    }

    let autosaveTimer = null;
    if (form) {
        form.addEventListener('input', () => {
            if (autosaveStatus) {
                autosaveStatus.innerHTML = '<i data-lucide="refresh-cw" style="width: 12px; height: 12px; color: #f59e0b; animation: spin 1s linear infinite;"></i> Saving...';
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
            clearTimeout(autosaveTimer);
            autosaveTimer = setTimeout(saveDraft, 600);
        });

        form.addEventListener('change', () => {
            clearTimeout(autosaveTimer);
            autosaveTimer = setTimeout(saveDraft, 300);
        });

        form.addEventListener('submit', () => {
            localStorage.removeItem(DRAFT_KEY);
        });
    }

    // Check for saved draft on page load
    const savedDraftRaw = localStorage.getItem(DRAFT_KEY);
    if (savedDraftRaw && !window.location.search.includes('submitted')) {
        try {
            const savedDraft = JSON.parse(savedDraftRaw);
            if (savedDraft && savedDraft.data && (savedDraft.data.first_name || savedDraft.data.last_name)) {
                if (draftBanner) {
                    draftBanner.style.display = 'block';
                    if (draftTimeText) {
                        draftTimeText.textContent = `Found unsaved student profile (${savedDraft.data.first_name || ''} ${savedDraft.data.last_name || ''}) saved at ${savedDraft.time} on ${savedDraft.date}.`;
                    }
                }
            }
        } catch (e) {}
    }

    if (btnRestore) {
        btnRestore.addEventListener('click', () => {
            try {
                const savedDraft = JSON.parse(localStorage.getItem(DRAFT_KEY));
                if (savedDraft && savedDraft.data && form) {
                    Object.entries(savedDraft.data).forEach(([key, val]) => {
                        const input = form.querySelector(`[name="${key}"]`);
                        if (input) {
                            if (input.type === 'checkbox' || input.type === 'radio') {
                                input.checked = (input.value === val);
                            } else {
                                input.value = val;
                            }
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                    if (draftBanner) draftBanner.style.display = 'none';
                    if (typeof Toast !== 'undefined' && Toast.success) {
                        Toast.success('Student draft restored successfully!');
                    }
                }
            } catch (e) {}
        });
    }

    if (btnDiscard) {
        btnDiscard.addEventListener('click', () => {
            localStorage.removeItem(DRAFT_KEY);
            if (draftBanner) draftBanner.style.display = 'none';
        });
    }

    // 2. Profile Photo Preview
    const fileInput = document.getElementById('profile_pic');
    const preview = document.getElementById('photo-preview');
    if (fileInput && preview) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
                }
                reader.readAsDataURL(file);
            }
        });
    }

    // 3. Auto-calculate Age on Birthdate Entry
    const dobInput = document.getElementById('dob_input');
    const ageInput = document.getElementById('age_input');
    if (dobInput && ageInput) {
        dobInput.addEventListener('change', function() {
            const birthdate = new Date(this.value);
            if (birthdate) {
                const today = new Date();
                let age = today.getFullYear() - birthdate.getFullYear();
                const m = today.getMonth() - birthdate.getMonth();
                if (m < 0 || (m === 0 && today.getDate() < birthdate.getDate())) {
                    age--;
                }
                ageInput.value = age >= 0 ? age : '';
            }
        });
    }

    // 4. Dynamic Level-Based Document checklist filters
    const gradeLevelSelect = document.getElementById('grade_level');
    const kinderBlock = document.getElementById('check-kinder-block');
    const grade1Block = document.getElementById('check-grade1-block');
    const transfereeBlock = document.getElementById('check-transferee-block');

    function toggleDocumentChecklist() {
        const val = gradeLevelSelect.value;
        
        // Hide all custom blocks
        if (kinderBlock) kinderBlock.style.display = 'none';
        if (grade1Block) grade1Block.style.display = 'none';
        if (transfereeBlock) transfereeBlock.style.display = 'none';

        if (val === 'Kindergarten') {
            if (kinderBlock) kinderBlock.style.display = 'block';
        } else if (val === 'Grade 1') {
            if (grade1Block) grade1Block.style.display = 'block';
        } else if (val && val !== 'Kindergarten' && val !== 'Grade 1') {
            // Grades 2 to 6 transferees
            if (transfereeBlock) transfereeBlock.style.display = 'block';
        }
    }

    if (gradeLevelSelect) {
        gradeLevelSelect.addEventListener('change', toggleDocumentChecklist);
        toggleDocumentChecklist(); // Initialize
    }

    // 5. Double-Submission & Comprehensive Form Validation Shield
    const submitBtn = document.getElementById('btn-submit-student');
    const submitText = document.getElementById('btn-submit-text');
    let isSubmitting = false;

    if (form && submitBtn) {
        form.addEventListener('submit', function(e) {
            // Guard: Check all required fields across all tabs
            const requiredInputs = form.querySelectorAll('[required]');
            let firstInvalid = null;
            let invalidPaneId = null;

            for (const input of requiredInputs) {
                if (!input.value || !input.value.trim()) {
                    firstInvalid = input;
                    const pane = input.closest('.tab-pane');
                    if (pane) {
                        invalidPaneId = pane.id.replace('tab-', '');
                    }
                    break;
                }
            }

            if (firstInvalid) {
                e.preventDefault();
                isSubmitting = false;
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
                if (submitText) submitText.textContent = 'Create Student Profile';

                if (invalidPaneId) {
                    const stepIdx = wizardSteps.findIndex(s => s.id === invalidPaneId);
                    if (stepIdx !== -1) {
                        goToStep(stepIdx);
                    }
                }

                firstInvalid.classList.add('is-invalid');
                firstInvalid.style.borderColor = '#dc2626';
                firstInvalid.addEventListener('input', () => {
                    firstInvalid.classList.remove('is-invalid');
                    firstInvalid.style.borderColor = '';
                }, { once: true });
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus();

                const label = firstInvalid.closest('.form-group')?.querySelector('label')?.textContent?.replace('*', '').trim() || firstInvalid.name;
                if (typeof Toast !== 'undefined' && Toast.warning) {
                    Toast.warning(`Please complete the required field: ${label} (*)`);
                } else {
                    alert(`Please complete the required field: ${label} (*)`);
                }
                return false;
            }

            if (isSubmitting) {
                e.preventDefault();
                return false;
            }
            isSubmitting = true;
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.75';
            submitBtn.style.cursor = 'not-allowed';
            if (submitText) {
                submitText.textContent = 'Saving Record & Provisioning Account...';
            }
        });
    }

    // 6. Auto-Generate Next Student Number
    const btnGenSn = document.getElementById('btn-generate-sn');
    const snInput = document.getElementById('student_number_input');
    if (btnGenSn && snInput) {
        btnGenSn.addEventListener('click', function() {
            btnGenSn.disabled = true;
            btnGenSn.innerHTML = '<span>Generating...</span>';
            fetch('{{ route('admin.students.next-number') }}')
                .then(r => r.json())
                .then(data => {
                    if (data.next_student_number) {
                        snInput.value = data.next_student_number;
                        snInput.dispatchEvent(new Event('input'));
                    }
                })
                .catch(() => {})
                .finally(() => {
                    btnGenSn.disabled = false;
                    btnGenSn.innerHTML = '<i data-lucide="wand-2" style="width: 13px; height: 13px;"></i> Auto-Generate Next ID';
                    if (window.lucide) lucide.createIcons();
                });
        });
    }

    // 7. Debounced Live Duplicate Checker
    let checkTimeout = null;
    const snFeedback = document.getElementById('sn-feedback');
    const lrnInput = document.getElementById('lrn_input');
    const lrnFeedback = document.getElementById('lrn-feedback');
    const firstNameInput = document.getElementById('first_name_input');
    const middleNameInput = document.getElementById('middle_name_input');
    const lastNameInput = document.getElementById('last_name_input');
    const demoAlert = document.getElementById('demographic-dup-alert');
    const demoText = document.getElementById('demographic-dup-text');
    const allowDupCheckbox = document.getElementById('allow_duplicate_demographics');

    if (allowDupCheckbox) {
        allowDupCheckbox.addEventListener('change', function() {
            if (this.checked && demoAlert) {
                demoAlert.style.background = '#fefce8';
                demoAlert.style.borderColor = '#fef08a';
                demoAlert.style.color = '#854d0e';
            } else if (demoAlert) {
                demoAlert.style.background = '#fff1f2';
                demoAlert.style.borderColor = '#fecdd3';
                demoAlert.style.color = '#be123c';
            }
        });
    }

    function runDuplicateCheck() {
        clearTimeout(checkTimeout);
        checkTimeout = setTimeout(() => {
            const payload = {
                student_number: snInput ? snInput.value.trim() : '',
                lrn: lrnInput ? lrnInput.value.trim() : '',
                first_name: firstNameInput ? firstNameInput.value.trim() : '',
                middle_name: middleNameInput ? middleNameInput.value.trim() : '',
                last_name: lastNameInput ? lastNameInput.value.trim() : '',
                date_of_birth: dobInput ? dobInput.value : ''
            };

            // Only query if at least one key field is filled
            if (!payload.student_number && !payload.lrn && (!payload.first_name || !payload.last_name || !payload.date_of_birth)) {
                if (snFeedback) snFeedback.style.display = 'none';
                if (lrnFeedback) lrnFeedback.style.display = 'none';
                if (demoAlert && (!allowDupCheckbox || !allowDupCheckbox.checked)) demoAlert.style.display = 'none';
                return;
            }

            fetch('{{ route('admin.students.check-duplicate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(data => {
                // Student Number Feedback
                if (snFeedback && payload.student_number) {
                    if (data.conflicts && data.conflicts.student_number) {
                        snFeedback.style.display = 'block';
                        snFeedback.style.color = 'var(--error)';
                        snFeedback.textContent = '⚠️ ' + data.conflicts.student_number;
                    } else {
                        snFeedback.style.display = 'block';
                        snFeedback.style.color = '#15803d';
                        snFeedback.textContent = '✓ Student Number is available';
                    }
                } else if (snFeedback) {
                    snFeedback.style.display = 'none';
                }

                // LRN Feedback
                if (lrnFeedback && payload.lrn) {
                    if (data.conflicts && data.conflicts.lrn) {
                        lrnFeedback.style.display = 'block';
                        lrnFeedback.style.color = 'var(--error)';
                        lrnFeedback.textContent = '⚠️ ' + data.conflicts.lrn;
                    } else {
                        lrnFeedback.style.display = 'block';
                        lrnFeedback.style.color = '#15803d';
                        lrnFeedback.textContent = '✓ LRN is available';
                    }
                } else if (lrnFeedback) {
                    lrnFeedback.style.display = 'none';
                }

                // Demographic Duplicate Feedback
                if (demoAlert && demoText) {
                    if (data.conflicts && data.conflicts.demographic) {
                        demoAlert.style.display = 'block';
                        demoText.textContent = data.conflicts.demographic;
                        if (window.lucide) lucide.createIcons();
                    } else if (!allowDupCheckbox || !allowDupCheckbox.checked) {
                        demoAlert.style.display = 'none';
                    }
                }
            })
            .catch(() => {});
        }, 400);
    }

    if (snInput) snInput.addEventListener('input', runDuplicateCheck);
    if (lrnInput) lrnInput.addEventListener('input', runDuplicateCheck);
    if (firstNameInput) firstNameInput.addEventListener('input', runDuplicateCheck);
    if (middleNameInput) middleNameInput.addEventListener('input', runDuplicateCheck);
    if (lastNameInput) lastNameInput.addEventListener('input', runDuplicateCheck);
    if (dobInput) dobInput.addEventListener('change', runDuplicateCheck);

    // 8. Excel & CSV Auto-Fill Hub Logic
    const toggleAutofillBtn = document.getElementById('btn-toggle-autofill');
    const autofillHub = document.getElementById('spreadsheet-autofill-hub');
    const autofillDropzone = document.getElementById('autofill-dropzone');
    const autofillFileInput = document.getElementById('autofill_file_input');
    const dropzonePrompt = document.getElementById('dropzone-prompt');
    const dropzoneLoading = document.getElementById('dropzone-loading');
    const autofillResultsPanel = document.getElementById('autofill-results-panel');
    const autofillFilenameText = document.getElementById('autofill-filename-text');
    const autofillFieldsCountBadge = document.getElementById('autofill-fields-count-badge');
    const autofillStatusAlert = document.getElementById('autofill-status-alert');
    const autofillMultiRecordsToolbar = document.getElementById('autofill-multi-records-toolbar');
    const autofillRecordSelect = document.getElementById('autofill-record-select');
    const autofillRecordCounter = document.getElementById('autofill-record-counter');
    const btnPrevRecord = document.getElementById('btn-prev-autofill-record');
    const btnNextRecord = document.getElementById('btn-next-autofill-record');
    const btnReupload = document.getElementById('btn-reupload-spreadsheet');
    const btnClearAutofill = document.getElementById('btn-clear-autofill');

    let parsedSpreadsheetData = null;
    let currentRecordIndex = 0;

    // Toggle hub visibility if user clicks toggle button
    if (toggleAutofillBtn && autofillHub) {
        toggleAutofillBtn.addEventListener('click', function() {
            if (autofillHub.style.display === 'none') {
                autofillHub.style.display = 'block';
                autofillHub.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } else {
                autofillHub.style.display = 'none';
            }
        });
    }

    // Trigger file chooser on dropzone click
    if (autofillDropzone && autofillFileInput) {
        autofillDropzone.addEventListener('click', function(e) {
            if (e.target !== autofillFileInput) {
                autofillFileInput.click();
            }
        });

        // Drag & Drop
        ['dragenter', 'dragover'].forEach(evt => {
            autofillDropzone.addEventListener(evt, function(e) {
                e.preventDefault();
                e.stopPropagation();
                autofillDropzone.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach(evt => {
            autofillDropzone.addEventListener(evt, function(e) {
                e.preventDefault();
                e.stopPropagation();
                autofillDropzone.classList.remove('dragover');
            });
        });

        autofillDropzone.addEventListener('drop', function(e) {
            const files = e.dataTransfer.files;
            if (files && files.length > 0) {
                processSpreadsheetFile(files[0]);
            }
        });

        autofillFileInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                processSpreadsheetFile(this.files[0]);
            }
        });
    }

    if (btnReupload && autofillFileInput) {
        btnReupload.addEventListener('click', function() {
            autofillFileInput.click();
        });
    }

    if (btnClearAutofill) {
        btnClearAutofill.addEventListener('click', function() {
            if (confirm('Are you sure you want to clear the imported fields and reset the form?')) {
                form.reset();
                resetAutofillState();
                if (window.lucide) lucide.createIcons();
            }
        });
    }

    function resetAutofillState() {
        parsedSpreadsheetData = null;
        currentRecordIndex = 0;
        if (autofillResultsPanel) autofillResultsPanel.style.display = 'none';
        if (autofillDropzone) autofillDropzone.style.display = 'block';
        if (dropzonePrompt) dropzonePrompt.style.display = 'block';
        if (dropzoneLoading) dropzoneLoading.style.display = 'none';
        if (autofillMultiRecordsToolbar) autofillMultiRecordsToolbar.style.display = 'none';
        if (autofillFileInput) autofillFileInput.value = '';

        // Reset tab badges
        ['basic', 'family', 'residency', 'development', 'checklist'].forEach(t => {
            const b = document.getElementById(`badge-tab-${t}`);
            if (b) {
                b.textContent = '0';
                b.style.display = 'none';
            }
        });
    }

    function processSpreadsheetFile(file) {
        if (!file) return;

        // Show spinner
        if (dropzonePrompt) dropzonePrompt.style.display = 'none';
        if (dropzoneLoading) dropzoneLoading.style.display = 'block';
        if (autofillStatusAlert) autofillStatusAlert.style.display = 'none';

        const formData = new FormData();
        formData.append('spreadsheet', file);
        formData.append('_token', '{{ csrf_token() }}');

        fetch('{{ route('admin.students.parse-spreadsheet') }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(response => {
            return response.json().then(data => {
                if (!response.ok) {
                    throw new Error(data.message || 'Server error while parsing spreadsheet.');
                }
                return data;
            });
        })
        .then(data => {
            if (!data.success || !data.records || data.records.length === 0) {
                throw new Error(data.message || 'No valid student records could be read from this file.');
            }

            parsedSpreadsheetData = data;
            currentRecordIndex = 0;

            // Update UI elements
            if (dropzoneLoading) dropzoneLoading.style.display = 'none';
            if (dropzonePrompt) dropzonePrompt.style.display = 'block';
            if (autofillResultsPanel) autofillResultsPanel.style.display = 'block';
            if (autofillFilenameText) autofillFilenameText.textContent = data.filename || file.name;

            // Setup multi-record navigation if > 1 record
            if (data.total_records > 1 && autofillRecordSelect && autofillMultiRecordsToolbar) {
                autofillMultiRecordsToolbar.style.display = 'flex';
                autofillRecordSelect.innerHTML = '';
                data.records.forEach((rec, idx) => {
                    const opt = document.createElement('option');
                    opt.value = idx;
                    opt.textContent = `${idx + 1}. ${rec.summary || rec.display_name || ('Record #' + (idx + 1))}`;
                    autofillRecordSelect.appendChild(opt);
                });
            } else if (autofillMultiRecordsToolbar) {
                autofillMultiRecordsToolbar.style.display = 'none';
            }

            // Populate the first record
            populateRecordIntoForm(0);
        })
        .catch(err => {
            if (dropzoneLoading) dropzoneLoading.style.display = 'none';
            if (dropzonePrompt) dropzonePrompt.style.display = 'block';
            if (autofillStatusAlert) {
                autofillStatusAlert.style.display = 'block';
                autofillStatusAlert.style.background = '#fef2f2';
                autofillStatusAlert.style.border = '1px solid #fecaca';
                autofillStatusAlert.style.color = '#991b1b';
                autofillStatusAlert.innerHTML = `<strong>Import Failed:</strong> ${err.message}`;
            }
        });
    }

    if (autofillRecordSelect) {
        autofillRecordSelect.addEventListener('change', function() {
            populateRecordIntoForm(parseInt(this.value, 10));
        });
    }

    if (btnPrevRecord) {
        btnPrevRecord.addEventListener('click', function() {
            if (!parsedSpreadsheetData || !parsedSpreadsheetData.records) return;
            const newIdx = (currentRecordIndex - 1 + parsedSpreadsheetData.records.length) % parsedSpreadsheetData.records.length;
            populateRecordIntoForm(newIdx);
        });
    }

    if (btnNextRecord) {
        btnNextRecord.addEventListener('click', function() {
            if (!parsedSpreadsheetData || !parsedSpreadsheetData.records) return;
            const newIdx = (currentRecordIndex + 1) % parsedSpreadsheetData.records.length;
            populateRecordIntoForm(newIdx);
        });
    }

    function populateRecordIntoForm(recordIndex) {
        if (!parsedSpreadsheetData || !parsedSpreadsheetData.records || !parsedSpreadsheetData.records[recordIndex]) {
            return;
        }

        currentRecordIndex = recordIndex;
        const record = parsedSpreadsheetData.records[recordIndex];
        const fields = record.fields || {};
        let filledCount = 0;

        // Populate fields supported by uploaded file
        for (const [fieldName, val] of Object.entries(fields)) {
            if (val === null || val === undefined || val === '') continue;

            let element = form.elements[fieldName];
            if (!element) {
                const byName = document.getElementsByName(fieldName);
                if (byName && byName.length > 0) {
                    element = byName[0];
                }
            }
            if (!element) {
                try {
                    element = form.querySelector(`[name="${CSS.escape(fieldName)}"]`);
                } catch (e) {
                    element = null;
                }
            }
            if (!element) {
                element = document.getElementById(fieldName);
            }
            if (!element) continue;

            if (element.tagName === 'SELECT') {
                const valLower = String(val).trim().toLowerCase();
                let matched = false;

                // Match by option value
                for (let i = 0; i < element.options.length; i++) {
                    const opt = element.options[i];
                    if (opt.value.trim().toLowerCase() === valLower) {
                        element.selectedIndex = i;
                        matched = true;
                        break;
                    }
                }

                // If not matched, match by option text
                if (!matched) {
                    for (let i = 0; i < element.options.length; i++) {
                        const opt = element.options[i];
                        if (opt.text.trim().toLowerCase() === valLower || opt.text.trim().toLowerCase().includes(valLower)) {
                            element.selectedIndex = i;
                            matched = true;
                            break;
                        }
                    }
                }

                element.dispatchEvent(new Event('change', { bubbles: true }));
                filledCount++;
            } else if (element.tagName === 'TEXTAREA') {
                element.value = val;
                element.dispatchEvent(new Event('input', { bubbles: true }));
                filledCount++;
            } else if (element.tagName === 'INPUT') {
                element.value = val;
                if (element.type === 'date') {
                    element.dispatchEvent(new Event('change', { bubbles: true }));
                } else {
                    element.dispatchEvent(new Event('input', { bubbles: true }));
                }
                filledCount++;
            }
        }

        // Update tab count badges
        const tabCounts = record.tab_counts || {};
        ['basic', 'family', 'residency', 'development', 'checklist'].forEach(t => {
            const badge = document.getElementById(`badge-tab-${t}`);
            const count = tabCounts[t] || 0;
            if (badge) {
                if (count > 0) {
                    badge.textContent = count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.textContent = '0';
                    badge.style.display = 'none';
                }
            }
        });

        // Update record counter and selector
        if (autofillRecordCounter && parsedSpreadsheetData.records) {
            autofillRecordCounter.textContent = `${recordIndex + 1} / ${parsedSpreadsheetData.records.length}`;
        }
        if (autofillRecordSelect) {
            autofillRecordSelect.value = recordIndex;
        }

        // Update field count badge
        if (autofillFieldsCountBadge) {
            autofillFieldsCountBadge.textContent = `${filledCount} fields populated`;
        }

        // Status alert
        if (autofillStatusAlert) {
            autofillStatusAlert.style.display = 'block';
            autofillStatusAlert.style.background = '#f0fdf4';
            autofillStatusAlert.style.border = '1px solid #bbf7d0';
            autofillStatusAlert.style.color = '#15803d';
            autofillStatusAlert.innerHTML = `
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                    <span>✓ <strong>Success:</strong> Populated <strong>${filledCount}</strong> fields for <strong>${record.display_name || 'student'}</strong> into the Student Registration form.</span>
                </div>
            `;
        }

        // Trigger dynamic document checklist toggle
        if (typeof toggleDocumentChecklist === 'function') {
            toggleDocumentChecklist();
        }

        // Trigger duplicate checks
        if (typeof runDuplicateCheck === 'function') {
            runDuplicateCheck();
        }

        if (window.lucide) lucide.createIcons();
    }

    // Multi-Discount Selection & Live Validation Logic
    const discountInput = document.getElementById('discount_code_input');
    const btnValidateCode = document.getElementById('btn-validate-code');
    const previewBox = document.getElementById('discount-code-preview');
    const btnBrowseDiscounts = document.getElementById('btn-browse-discounts');
    const gradeSelect = document.getElementById('grade_level');
    const selectedDiscountsContainer = document.getElementById('selected_discounts_container');
    const modalSearchInput = document.getElementById('modal-discount-search');
    const btnApplyModalDiscounts = document.getElementById('btn-apply-modal-discounts');
    const modalSelectedCountBadge = document.getElementById('modal-selected-count-badge');

    let selectedDiscountsMap = new Map(); // Key: UPPERCASE code, Value: discount object
    let modalAvailableDiscounts = [];

    function renderDiscountChips() {
        if (!selectedDiscountsContainer) return;
        selectedDiscountsContainer.innerHTML = '';

        if (selectedDiscountsMap.size === 0) {
            selectedDiscountsContainer.style.display = 'none';
            return;
        }

        selectedDiscountsContainer.style.display = 'flex';
        selectedDiscountsMap.forEach((d, code) => {
            const chip = document.createElement('span');
            chip.style.cssText = 'display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; background: #e0e7ff; border: 1.5px solid #c7d2fe; font-size: 0.78rem; font-weight: 700; color: #1e3a8a; box-shadow: 0 1px 3px rgba(7,9,90,0.06);';
            chip.innerHTML = `
                <span style="display: flex; align-items: center; gap: 4px;">
                    <i data-lucide="tag" style="width: 12px; height: 12px; color: #07095a;"></i>
                    <strong style="color: #07095a;">${d.name || code}</strong>
                </span>
                <span style="background: #07095a; color: #ffde1b; padding: 1px 6px; border-radius: 4px; font-size: 0.68rem; font-family: monospace; font-weight: 800;">${code}</span>
                <span style="color: #047857; font-size: 0.74rem;">${d.val_label || ''}</span>
                <button type="button" class="remove-discount-chip-btn" data-code="${code}" style="background: none; border: none; cursor: pointer; font-weight: 900; color: #ef4444; font-size: 1.05rem; line-height: 1; padding: 0 0 0 2px; margin-left: 2px;" title="Remove discount">&times;</button>
            `;
            selectedDiscountsContainer.appendChild(chip);
        });

        selectedDiscountsContainer.querySelectorAll('.remove-discount-chip-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const codeToRemove = this.getAttribute('data-code');
                if (codeToRemove) {
                    selectedDiscountsMap.delete(codeToRemove.toUpperCase());
                    syncInputFromMap();
                    renderDiscountChips();
                    checkDiscountCode();
                }
            });
        });

        if (window.lucide) lucide.createIcons();
    }

    function syncInputFromMap() {
        if (!discountInput) return;
        const codes = Array.from(selectedDiscountsMap.keys());
        discountInput.value = codes.join(', ');
    }

    function updateModalFooterState() {
        const count = selectedDiscountsMap.size;
        if (modalSelectedCountBadge) {
            modalSelectedCountBadge.textContent = count === 1 ? '1 policy selected' : `${count} policies selected`;
        }
        if (btnApplyModalDiscounts) {
            btnApplyModalDiscounts.textContent = count > 0 ? `Apply Selected (${count})` : 'Apply Policies';
        }
    }

    function checkDiscountCode() {
        if (!discountInput) return;
        const raw = discountInput.value.trim();
        if (!raw) {
            selectedDiscountsMap.clear();
            renderDiscountChips();
            previewBox.style.display = 'none';
            previewBox.innerHTML = '';
            return;
        }

        previewBox.style.display = 'block';
        previewBox.style.background = '#f1f5f9';
        previewBox.style.color = '#475569';
        previewBox.style.border = '1px solid #cbd5e1';
        previewBox.innerHTML = '<span style="display:inline-flex; align-items:center; gap:6px;">Validating discount selection...</span>';

        fetch('{{ route("admin.discounts.validate-code") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                code: raw,
                grade_level: gradeSelect ? gradeSelect.value : null
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.valid || data.has_discounts) {
                // Synchronize map with validated discounts
                selectedDiscountsMap.clear();
                if (Array.isArray(data.discounts)) {
                    data.discounts.forEach(d => {
                        selectedDiscountsMap.set(d.code.toUpperCase(), d);
                    });
                }
                renderDiscountChips();

                let html = `<div style="font-weight: 800; margin-bottom: 3px;">✓ ${data.summary || 'Valid Discount Selection'}</div>`;
                if (Array.isArray(data.discounts) && data.discounts.length > 0) {
                    html += '<ul style="margin: 0; padding-left: 18px; font-size: 0.78rem; line-height: 1.4;">';
                    data.discounts.forEach(d => {
                        html += `<li><strong>${d.name}</strong> (${d.code}): ${d.val_label}</li>`;
                    });
                    html += '</ul>';
                }

                if (Array.isArray(data.invalid_codes) && data.invalid_codes.length > 0) {
                    html += `<div style="color: #b91c1c; font-size: 0.76rem; margin-top: 4px;">⚠️ Unknown/Inactive code(s): ${data.invalid_codes.join(', ')}</div>`;
                }

                previewBox.style.background = '#dcfce7';
                previewBox.style.color = '#166534';
                previewBox.style.border = '1.5px solid #86efac';
                previewBox.innerHTML = html;
            } else {
                previewBox.style.background = '#fee2e2';
                previewBox.style.color = '#991b1b';
                previewBox.style.border = '1px solid #fecaca';
                previewBox.innerHTML = `<strong>✕</strong> ${data.message || 'Invalid discount code selection.'}`;
            }
        })
        .catch(err => {
            previewBox.style.background = '#fee2e2';
            previewBox.style.color = '#991b1b';
            previewBox.innerHTML = 'Error validating discount code(s).';
        });
    }

    if (btnValidateCode) {
        btnValidateCode.addEventListener('click', checkDiscountCode);
    }
    if (discountInput) {
        discountInput.addEventListener('blur', function() {
            if (discountInput.value.trim()) checkDiscountCode();
        });
        discountInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                checkDiscountCode();
            }
        });
        if (discountInput.value.trim()) {
            checkDiscountCode();
        }
    }

    if (btnBrowseDiscounts) {
        btnBrowseDiscounts.addEventListener('click', function() {
            const modal = document.getElementById('browseDiscountsModal');
            if (modal) {
                modal.style.display = 'flex';
                updateModalFooterState();
                loadAvailableDiscounts();
            }
        });
    }

    function renderModalDiscounts(filterQuery = '') {
        const listContainer = document.getElementById('modal-discount-list');
        if (!listContainer) return;

        const q = (filterQuery || '').toLowerCase().trim();
        const filtered = modalAvailableDiscounts.filter(d => {
            if (!q) return true;
            return d.name.toLowerCase().includes(q)
                || d.code.toLowerCase().includes(q)
                || (d.applies_to_category && d.applies_to_category.toLowerCase().includes(q));
        });

        if (filtered.length === 0) {
            listContainer.innerHTML = '<div style="text-align: center; padding: 24px; color: #94a3b8; font-size: 0.88rem;">No matching discount policies found.</div>';
            return;
        }

        let html = '<div style="display: flex; flex-direction: column; gap: 10px;">';
        filtered.forEach(d => {
            const codeUpper = d.code.toUpperCase();
            const isSelected = selectedDiscountsMap.has(codeUpper);

            const cardStyle = isSelected
                ? 'border: 2px solid #07095a; background: #f0f7ff; box-shadow: 0 4px 12px rgba(7,9,90,0.08);'
                : 'border: 1.5px solid #e2e8f0; background: #ffffff;';

            const btnText = isSelected ? '✓ SELECTED' : 'SELECT';
            const btnStyle = isSelected
                ? 'background: #07095a; color: #ffde1b; border: none; font-weight: 800; font-size: 0.78rem; padding: 7px 18px; border-radius: 999px; letter-spacing: 0.04em;'
                : 'background: #ffde1b; color: #07095a; border: 1.5px solid #f59e0b; font-weight: 800; font-size: 0.78rem; padding: 7px 18px; border-radius: 999px; letter-spacing: 0.04em;';

            html += `
                <div class="modal-discount-card-item" data-code="${d.code}" style="display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; border-radius: 12px; cursor: pointer; transition: all 0.2s ease; ${cardStyle}">
                    <div style="flex: 1; padding-right: 12px;">
                        <div style="font-weight: 800; color: #07095a; font-size: 0.95rem; line-height: 1.25;">
                            ${d.name}
                        </div>
                        <div style="font-size: 0.78rem; color: #64748b; margin-top: 4px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <span style="font-family: monospace; font-weight: 800; color: #1e3a8a; background: #e0e7ff; padding: 2px 7px; border-radius: 5px; font-size: 0.74rem;">
                                ${d.code}
                            </span>
                            <span>•</span>
                            <span style="font-weight: 600; color: #334155;">${d.val_label}</span>
                        </div>
                    </div>
                    <button type="button" class="btn-toggle-modal-discount" data-code="${d.code}" style="${btnStyle}">
                        ${btnText}
                    </button>
                </div>
            `;
        });
        html += '</div>';
        listContainer.innerHTML = html;

        listContainer.querySelectorAll('.modal-discount-card-item').forEach(card => {
            card.addEventListener('click', function(e) {
                const code = this.getAttribute('data-code');
                const discountObj = modalAvailableDiscounts.find(d => d.code.toUpperCase() === code.toUpperCase());
                if (!discountObj) return;

                const codeUpper = code.toUpperCase();
                if (selectedDiscountsMap.has(codeUpper)) {
                    selectedDiscountsMap.delete(codeUpper);
                } else {
                    selectedDiscountsMap.set(codeUpper, discountObj);
                }

                updateModalFooterState();
                renderModalDiscounts(modalSearchInput ? modalSearchInput.value : '');
            });
        });
    }

    function loadAvailableDiscounts() {
        const listContainer = document.getElementById('modal-discount-list');
        if (!listContainer) return;
        listContainer.innerHTML = '<div style="text-align: center; padding: 24px; color: #64748b; font-size: 0.88rem;">Loading active policies...</div>';

        const grade = gradeSelect ? gradeSelect.value : '';
        fetch(`{{ route("admin.discounts.available-policies") }}?grade_level=${encodeURIComponent(grade)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.discounts && data.discounts.length > 0) {
                modalAvailableDiscounts = data.discounts;
                renderModalDiscounts(modalSearchInput ? modalSearchInput.value : '');
                updateModalFooterState();
            } else {
                listContainer.innerHTML = '<div style="text-align: center; padding: 24px; color: #94a3b8;">No active discount policies found for this grade level.</div>';
            }
        })
        .catch(err => {
            listContainer.innerHTML = '<div style="text-align: center; padding: 24px; color: #dc2626;">Failed to load discounts.</div>';
        });
    }

    if (modalSearchInput) {
        modalSearchInput.addEventListener('input', function() {
            renderModalDiscounts(this.value);
        });
    }

    if (btnApplyModalDiscounts) {
        btnApplyModalDiscounts.addEventListener('click', function() {
            syncInputFromMap();
            renderDiscountChips();
            checkDiscountCode();
            const modal = document.getElementById('browseDiscountsModal');
            if (modal) modal.style.display = 'none';
        });
    }
});
</script>

{{-- Browse Available Discount Policies Modal --}}
<div id="browseDiscountsModal" style="display: none; position: fixed; inset: 0; background: rgba(7, 9, 90, 0.65); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 16px; width: 100%; max-width: 560px; max-height: 85vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.25);">
        <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 9px; background: #e0e7ff; color: #1e3a8a; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="tag" style="width: 18px; height: 18px;"></i>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Available Discount Policies</h3>
                    <p style="margin: 2px 0 0 0; font-size: 0.75rem; color: #64748b;">Select one or more discount policies to apply to this learner.</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('browseDiscountsModal').style.display='none';" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: #94a3b8; line-height: 1;">&times;</button>
        </div>

        {{-- Search filter within modal --}}
        <div style="padding: 10px 20px; background: #ffffff; border-bottom: 1px solid #f1f5f9;">
            <input type="text" id="modal-discount-search" placeholder="Filter policies (e.g. Sibling, OSF, Pastor)..." style="width: 100%; padding: 7px 12px; font-size: 0.82rem; border: 1.5px solid #cbd5e1; border-radius: 7px; outline: none; box-sizing: border-box;">
        </div>

        <div id="modal-discount-list" style="padding: 16px 20px; overflow-y: auto; flex: 1;">
            {{-- Loaded via AJAX --}}
        </div>

        <div style="padding: 12px 20px; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: space-between; align-items: center;">
            <span id="modal-selected-count-badge" style="font-size: 0.82rem; font-weight: 800; color: #07095a;">
                0 policies selected
            </span>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="document.getElementById('browseDiscountsModal').style.display='none';" class="btn btn-outline btn-sm" style="font-weight: 700; border-radius: 8px; padding: 7px 16px;">Close</button>
                <button type="button" id="btn-apply-modal-discounts" class="btn btn-gold btn-sm" style="font-weight: 800; border-radius: 8px; padding: 7px 18px;">
                    Apply Selected Policies
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
