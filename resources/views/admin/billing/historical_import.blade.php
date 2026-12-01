@extends('layouts.dashboard')

@section('title', 'Historical Accounting Records Import - Admin')
@section('page_title', 'Historical Financial Import')

@section('content')
<div class="portal-page-container">

    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
        <a href="{{ route('admin.billing.index') }}" style="color: #64748b; display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem; text-decoration: none;">
            <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Back to Billing &amp; Balances
        </a>
    </div>

    @if($errors->any())
        <div style="background: #fef2f2; border: 1.5px solid #fca5a5; border-radius: 10px; padding: 14px 18px; margin-bottom: 22px; color: #991b1b; font-size: 0.88rem;">
            <strong>⚠️ Upload Error:</strong> {{ $errors->first() }}
        </div>
    @endif

    <div style="background: white; border: 1.5px solid #e2e8f0; border-radius: 14px; padding: 26px 30px; margin-bottom: 26px; box-shadow: 0 4px 18px rgba(7, 9, 90, 0.04);">
        <h3 style="margin: 0 0 6px; font-size: 1.25rem; font-weight: 800; color: #07095a;">
            Controlled Historical Accounting File Ingestion
        </h3>
        <p style="margin: 0 0 24px; color: #64748b; font-size: 0.875rem; line-height: 1.5;">
            Ingest and reconcile historical accounting ledger sheets (Pupil's Accounting Files).
            All records undergo dry-run mathematical reconciliation, duplicate Official Receipt (OR#) detection, and identity verification before writing to the database.
        </p>

        <form method="POST" action="{{ route('admin.billing.historical-import.process') }}" enctype="multipart/form-data">
            @csrf

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 24px;">
                <div>
                    <label style="display: block; font-weight: 700; font-size: 0.82rem; text-transform: uppercase; color: #07095a; margin-bottom: 8px;">
                        Target Academic Year
                    </label>
                    <select name="school_year_id" required style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; background: #f8fafc;">
                        @foreach($schoolYears as $sy)
                            <option value="{{ $sy->id }}" {{ $sy->is_current ? 'selected' : '' }}>
                                {{ $sy->name }} {{ $sy->is_current ? '(Active Operational Year)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="display: block; font-weight: 700; font-size: 0.82rem; text-transform: uppercase; color: #07095a; margin-bottom: 8px;">
                        Execution Mode
                    </label>
                    <select name="action" required style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; background: #f8fafc;">
                        <option value="preview" selected>🔍 Dry-Run Preview &amp; Reconciliation (Recommended)</option>
                        <option value="commit">⚡ Live Commit (Atomic Database Write)</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: block; font-weight: 700; font-size: 0.82rem; text-transform: uppercase; color: #07095a; margin-bottom: 8px;">
                    Select Digitized Records File (.json or .csv)
                </label>
                <input type="file" name="file" accept=".json,.csv,application/json,text/csv" required
                       style="display: block; width: 100%; padding: 12px; border: 1.5px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; font-size: 0.88rem;">
                <small style="display: block; color: #94a3b8; margin-top: 6px; font-size: 0.78rem;">
                    Maximum file size: 10MB. Supports digitized JSON array format conforming to Pupil's Accounting File specs.
                </small>
            </div>

            <button type="submit" style="background: #07095a; color: #ffde1b; font-weight: 800; padding: 12px 28px; border-radius: 8px; border: none; cursor: pointer; font-size: 0.92rem; display: inline-flex; align-items: center; gap: 8px;">
                <i data-lucide="upload-cloud" style="width: 18px; height: 18px;"></i>
                Process Accounting Records
            </button>
        </form>
    </div>

</div>
@endsection

