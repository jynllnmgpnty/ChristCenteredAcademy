@extends('layouts.dashboard')

@section('title', 'Student Information Sheet - ' . $student->full_name)
@section('page_title', 'Student Information Sheet')

@section('content')
<style>
    .sis-standalone-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 20px;
        margin-bottom: 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        box-shadow: 0 2px 10px rgba(7, 9, 90, 0.04);
    }
    .sis-standalone-left {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }
    .sis-meta-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f1f5f9;
        color: #07095a;
        font-weight: 700;
        font-size: 0.82rem;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
    }

    @media print {
        .sis-standalone-toolbar,
        .admin-sidebar,
        .admin-topbar,
        .admin-header,
        header,
        nav,
        .footer,
        footer,
        .no-print {
            display: none !important;
        }
        body, html {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .main-content, .dashboard-content, .content-wrapper {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
    }
</style>

{{-- Non-printable Navigation & Action Toolbar --}}
<div class="sis-standalone-toolbar no-print">
    <div class="sis-standalone-left">
        <a href="{{ route('admin.students.show', $student) }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> Back to Profile
        </a>
        <span class="sis-meta-badge">
            <i data-lucide="user" style="width: 13px; height: 13px;"></i> {{ $student->full_name }}
        </span>
        <span class="sis-meta-badge">
            <i data-lucide="hash" style="width: 13px; height: 13px;"></i> {{ $student->student_number }}
        </span>
        <span class="sis-meta-badge">
            <i data-lucide="graduation-cap" style="width: 13px; height: 13px;"></i> {{ $student->grade_level }}
        </span>
    </div>

    <div style="display: flex; align-items: center; gap: 10px;">
        <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="edit-3" style="width: 15px; height: 15px;"></i> Edit Details
        </a>
        <button type="button" class="btn btn-navy btn-sm" onclick="window.print()" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
            <i data-lucide="printer" style="width: 15px; height: 15px;"></i> Print Information Sheet (2-Page Form)
        </button>
    </div>
</div>

{{-- Render 2-Page Official Student Information Sheet --}}
@include('admin.students.partials.information-sheet', ['student' => $student])

@endsection

