@extends('layouts.dashboard')

@section('title', 'Bulk Import Wizard - SIS')
@section('page_title', 'Bulk Import Wizard')

@section('content')
<style>
    /* ─── CCA System Theme & Bulk Import Wizard ─── */
    .import-module-wrap {
        display: flex;
        flex-direction: column;
        gap: 20px;
        max-width: 960px;
        margin: 0 auto;
        font-family: var(--font-body, 'Open Sans', sans-serif);
    }

    .system-crumbs {
        display: flex;
        align-items: center;
        gap: 8px;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }
    .system-crumbs a {
        color: #64748b;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .system-crumbs a:hover {
        color: #07095a;
    }

    /* System Stepper */
    .system-stepper {
        display: flex;
        gap: 12px;
        list-style: none;
        margin: 0;
        padding: 0;
        flex-wrap: wrap;
    }
    .system-stepper li {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #64748b;
        font-family: var(--font-heading);
        font-size: 0.82rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .system-stepper li span.step-circle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        border: 2px solid #cbd5e1;
        background: #ffffff;
        font-size: 0.82rem;
        font-weight: 800;
        color: #64748b;
        transition: all 0.2s ease;
    }
    .system-stepper li.active {
        color: #07095a;
    }
    .system-stepper li.active span.step-circle {
        background: #07095a;
        border-color: #07095a;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.25);
    }
    .system-stepper li.done span.step-circle {
        background: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }

    /* Card Panels */
    .card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 28px;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.03);
    }
    .card-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 16px;
    }
    .card-title-bar h3 {
        margin: 0;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        font-size: 1.15rem;
        font-weight: 800;
        color: #07095a;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* System Dropzone */
    .system-dropzone {
        border: 2px dashed #cbd5e1;
        border-radius: 16px;
        padding: 44px 24px;
        text-align: center;
        display: flex;
        flex-direction: column;
        gap: 12px;
        align-items: center;
        background: #f8fafc;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .system-dropzone:hover {
        border-color: #07095a;
        background: #eff6ff;
    }
</style>

<div class="import-module-wrap">
    {{-- Breadcrumbs --}}
    <div class="system-crumbs">
        <a href="{{ route('admin.students.index') }}">Students &amp; SIS</a>
        <i data-lucide="chevron-right" style="width: 13px; height: 13px;"></i>
        <span>Bulk Import Wizard</span>
    </div>

    {{-- Shared Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-content">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.74rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Batch Ingestion</span>
            </div>
            <h1 class="admin-hero-title">Bulk Student Ingestion Wizard</h1>
            <p class="admin-hero-subtitle">
                Upload official DepEd CSV or Excel rosters. Auto-detect column headers, validate learner credentials, and provision student accounts.
            </p>
        </div>
        <div class="admin-hero-actions">
            <a href="{{ route('admin.students.import.template') }}" class="btn btn-hero-gold btn-sm">
                <i data-lucide="download"></i> <span>CSV Template</span>
            </a>
        </div>
    </div>

    {{-- Feedback & Status Banners --}}
    @if(session('success'))
    <div style="background: #ecfdf5; border: 1.5px solid #a7f3d0; color: #065f46; border-radius: 12px; padding: 14px 18px; display: flex; align-items: center; gap: 10px; font-size: 0.88rem; font-weight: 700;">
        <i data-lucide="check-circle-2" style="width: 20px; height: 20px; color: #059669; flex-shrink: 0;"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div style="background: #fef2f2; border: 1.5px solid #fecaca; color: #991b1b; border-radius: 12px; padding: 14px 18px; display: flex; align-items: center; gap: 10px; font-size: 0.88rem; font-weight: 700;">
        <i data-lucide="alert-octagon" style="width: 20px; height: 20px; color: #dc2626; flex-shrink: 0;"></i>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    @if(isset($errors) && $errors->any())
    <div style="background: #fff1f2; border: 1.5px solid #fecdd3; color: #9f1239; border-radius: 12px; padding: 14px 18px; font-size: 0.86rem;">
        <div style="display: flex; align-items: center; gap: 8px; font-weight: 800; margin-bottom: 6px;">
            <i data-lucide="alert-triangle" style="width: 18px; height: 18px; color: #e11d48;"></i>
            <span>Upload Rejected by Server Validation:</span>
        </div>
        <ul style="margin: 0; padding-left: 22px; font-weight: 600;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Detailed Row Validation Failures Table --}}
    @if(session('import_failures') && count(session('import_failures')) > 0)
    <div class="card" style="border-left: 4px solid #e11d48;">
        <div class="card-title-bar" style="margin-bottom: 12px;">
            <div>
                <h3 style="color: #9f1239;">
                    <i data-lucide="alert-circle" style="width: 20px; height: 20px; color: #e11d48;"></i>
                    <span>{{ count(session('import_failures')) }} Row(s) Failed Validation</span>
                </h3>
                <p style="margin: 4px 0 0 0; color: #64748b; font-size: 0.82rem;">
                    The following rows encountered data errors and were skipped during import. Please correct them in your spreadsheet and re-upload.
                </p>
            </div>
        </div>

        <div style="overflow-x: auto; max-height: 380px; overflow-y: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.82rem;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1.5px solid #e2e8f0; color: #475569; text-transform: uppercase; font-size: 0.74rem; letter-spacing: 0.04em;">
                        <th style="padding: 10px 12px; text-align: center; width: 80px;">Row #</th>
                        <th style="padding: 10px 12px; text-align: left;">Attribute / Column</th>
                        <th style="padding: 10px 12px; text-align: left;">Error Reason</th>
                        <th style="padding: 10px 12px; text-align: left;">Values in Row</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(session('import_failures') as $failure)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 10px 12px; text-align: center; font-weight: 800; color: #07095a;">
                            {{ $failure->row() }}
                        </td>
                        <td style="padding: 10px 12px; font-weight: 700; color: #b91c1c;">
                            <code>{{ $failure->attribute() }}</code>
                        </td>
                        <td style="padding: 10px 12px; color: #334155;">
                            @foreach($failure->errors() as $err)
                                <div>&bull; {{ $err }}</div>
                            @endforeach
                        </td>
                        <td style="padding: 10px 12px; color: #64748b; font-size: 0.76rem; max-width: 320px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            @php
                                $rowVals = $failure->values();
                                $snVal = $rowVals['student_number'] ?? $rowVals['student_id'] ?? '';
                                $nameVal = trim(($rowVals['first_name'] ?? '') . ' ' . ($rowVals['last_name'] ?? ''));
                            @endphp
                            @if(!empty($nameVal) || !empty($snVal))
                                <strong>{{ $nameVal }}</strong> @if($snVal) (ID: {{ $snVal }}) @endif
                            @else
                                {{ json_encode(array_slice($rowVals, 0, 4)) }}
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- System 4-Step Stepper --}}
    <ol class="system-stepper" aria-label="Import Progress">
        <li class="{{ session('import_failures') ? 'done' : 'active' }}"><span class="step-circle">1</span> Upload File</li>
        <li class="{{ session('import_failures') ? 'done' : '' }}"><span class="step-circle">2</span> Match Columns</li>
        <li class="{{ session('import_failures') ? 'active' : '' }}"><span class="step-circle">3</span> Validate Rows</li>
        <li><span class="step-circle">4</span> Ingest &amp; Dispatch</li>
    </ol>

    {{-- Step 1: Upload Card --}}
    <div class="card">
        <form action="{{ route('admin.students.import.process') }}" method="POST" enctype="multipart/form-data" id="importProcessForm">
            @csrf
            <div class="card-title-bar">
                <div>
                    <h3><i data-lucide="file-up" style="width: 18px; height: 18px; color: #07095a;"></i> Select Roster Spreadsheet</h3>
                    <p style="margin: 2px 0 0 0; color: #64748b; font-size: 0.85rem;">Supported file formats: CSV, XLS, XLSX (Max 10MB)</p>
                </div>
            </div>

            <div class="system-dropzone" onclick="document.getElementById('fileInput').click()">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: #eff6ff; display: grid; place-items: center; color: #07095a;">
                    <i data-lucide="upload-cloud" style="width: 32px; height: 32px;"></i>
                </div>
                <div style="font-family: var(--font-heading); font-size: 1.05rem; font-weight: 800; color: #07095a;">
                    Click to browse or drag and drop your spreadsheet here
                </div>
                <span style="color: #64748b; font-size: 0.84rem;">Ensure mandatory fields (Full Name, LRN, Grade Level, and Parent Contact) are present.</span>
                <input type="file" name="import_file" id="fileInput" accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" required style="display: none;" onchange="handleFileSelected(this)">
                
                <div id="selectedFileName" style="display: none; margin-top: 10px; font-weight: 700; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 6px 14px; border-radius: 999px; font-size: 0.84rem;"></div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                <a href="{{ route('admin.students.index') }}" class="btn btn-outline btn-sm">Cancel</a>
                <button type="submit" class="btn btn-navy btn-sm" id="btnSubmitImport" disabled style="font-weight: 700;">
                    <i data-lucide="arrow-right" style="width: 15px; height: 15px;"></i>
                    <span>Upload &amp; Process Import</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function handleFileSelected(input) {
        if (input.files && input.files[0]) {
            const nameDiv = document.getElementById('selectedFileName');
            nameDiv.textContent = `Selected: ${input.files[0].name} (${Math.round(input.files[0].size / 1024)} KB)`;
            nameDiv.style.display = 'inline-block';
            document.getElementById('btnSubmitImport').disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const dropzone = document.querySelector('.system-dropzone');
        const fileInput = document.getElementById('fileInput');
        const form = document.getElementById('importProcessForm');
        const btnSubmit = document.getElementById('btnSubmitImport');

        if (dropzone && fileInput) {
            ['dragenter', 'dragover'].forEach(name => {
                dropzone.addEventListener(name, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.style.borderColor = '#07095a';
                    dropzone.style.background = '#eff6ff';
                });
            });

            ['dragleave', 'drop'].forEach(name => {
                dropzone.addEventListener(name, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.style.borderColor = '#cbd5e1';
                    dropzone.style.background = '#f8fafc';
                });
            });

            dropzone.addEventListener('drop', (e) => {
                const files = e.dataTransfer.files;
                if (files && files.length > 0) {
                    fileInput.files = files;
                    handleFileSelected(fileInput);
                }
            });
        }

        if (form && btnSubmit) {
            form.addEventListener('submit', function() {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<span>Processing Roster...</span>';
            });
        }
    });
</script>
@endsection
