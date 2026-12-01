@extends('layouts.dashboard')

@section('title', 'Document Request Details - Admin')
@section('page_title', 'Document Request Details')

@section('content')
@php
    $doc = $document ?? $request;
    $status = $doc->status;
    $statusStyles = [
        'pending' => ['bg' => '#fffbeb', 'color' => '#b45309', 'border' => '#fde68a', 'icon' => 'clock'],
        'processing' => ['bg' => '#f0f9ff', 'color' => '#0369a1', 'border' => '#bae6fd', 'icon' => 'refresh-cw'],
        'ready' => ['bg' => '#faf5ff', 'color' => '#7e22ce', 'border' => '#e9d5ff', 'icon' => 'package-check'],
        'released' => ['bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0', 'icon' => 'check-circle-2'],
        'rejected' => ['bg' => '#fef2f2', 'color' => '#b91c1c', 'border' => '#fecaca', 'icon' => 'x-circle'],
    ];
    $curr = $statusStyles[$status] ?? ['bg' => '#f1f5f9', 'color' => '#475569', 'border' => '#cbd5e1', 'icon' => 'help-circle'];
@endphp

<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- Breadcrumb Navigation --}}
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
        <a href="{{ route('admin.documents.index') }}" class="btn" style="background: #ffffff; border: 1.5px solid #cbd5e1; color: #07095a; border-radius: 10px; padding: 8px 16px; font-weight: 700; font-size: 0.85rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
            <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> Back to Document Queue
        </a>

        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            @if(!$doc->is_paid && (float) $doc->fee_amount > 0 && $doc->status !== 'rejected' && $doc->student)
                <a href="{{ route('admin.payments.create', ['student_id' => $doc->student_id, 'document_request_id' => $doc->id]) }}" class="btn" style="background: #f4d03f; color: #071764; border-radius: 10px; padding: 8px 18px; font-weight: 800; font-size: 0.85rem; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(244, 208, 63, 0.35);">
                    <i data-lucide="banknote" style="width: 16px; height: 16px;"></i> Encode Other Payment (Cashier)
                </a>
            @endif

            @if($doc->isPrintable())
                <a href="{{ route('admin.reports.documents.print', $doc) }}" target="_blank" class="btn" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; border: 1.5px solid #a7f3d0; border-radius: 10px; padding: 8px 18px; font-weight: 700; font-size: 0.85rem; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);">
                    <i data-lucide="printer" style="width: 16px; height: 16px;"></i> Print Official Certificate
                </a>
            @else
                <span style="display: inline-flex; align-items: center; gap: 6px; background: #fffbeb; border: 1px solid #fde68a; color: #b45309; border-radius: 10px; padding: 8px 14px; font-weight: 700; font-size: 0.8rem;">
                    <i data-lucide="lock" style="width: 14px; height: 14px;"></i> Print Locked Until Cashier Payment &amp; Processing
                </span>
            @endif
        </div>
    </div>

    {{-- Hero Details Header Card --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="file-check" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">
                    Request #{{ $doc->id }} @if($doc->tracking_number) • Tracking: {{ $doc->tracking_number }} @endif
                </span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                {{ $doc->documentType->name }}
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0;">
                Requested on {{ $doc->created_at->format('F d, Y \a\t g:i A') }}
            </p>
        </div>

        <div style="position: relative; z-index: 2;">
            <span style="display: inline-flex; align-items: center; gap: 6px; background: {{ $curr['bg'] }}; border: 1.5px solid {{ $curr['border'] }}; color: {{ $curr['color'] }}; font-weight: 800; font-size: 0.82rem; padding: 6px 16px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.05em;">
                <i data-lucide="{{ $curr['icon'] }}" style="width: 15px; height: 15px;"></i>
                {{ $doc->status }}
            </span>
        </div>
    </div>

    {{-- Two Column Detail Grid --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 24px; align-items: start;">
        
        {{-- Card 1: Student & Document Information --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
            <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
                <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="user-check" style="width: 18px; height: 18px; color: #143a91;"></i> Student & Document Profile
                </h3>
            </div>
            <div style="padding: 24px; display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding-bottom: 12px;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Student Full Name</span>
                    <strong style="color: #07095a; font-size: 0.95rem;">
                        <a href="{{ route('admin.students.show', $doc->student) }}" style="color: inherit; text-decoration: none;">
                            {{ $doc->student->last_name }}, {{ $doc->student->first_name }}
                        </a>
                    </strong>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding-bottom: 12px;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; text-transform: uppercase;">LRN / Student ID</span>
                    <span style="font-family: monospace; font-size: 0.9rem; font-weight: 700; color: #07095a;">{{ $doc->student->student_number }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding-bottom: 12px;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Grade Level</span>
                    <span style="font-weight: 800; color: #07095a;">{{ $doc->student->grade_level ?? 'N/A' }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding-bottom: 12px;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Copies Requested</span>
                    <span style="font-weight: 800; color: #07095a; font-size: 1rem;">{{ $doc->quantity }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding-bottom: 12px;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Declared Purpose</span>
                    <span style="font-weight: 600; color: #334155; text-align: right; max-width: 60%;">{{ $doc->purpose ?: 'General Purpose' }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding-bottom: 12px;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Document Processing Fee</span>
                    <span style="font-weight: 900; color: #07095a; font-size: 1.1rem;">₱ {{ number_format($doc->fee_amount, 2) }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding-bottom: 12px; align-items: center;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Assigned Payment Channel</span>
                    <span style="font-weight: 800; color: #07095a;">
                        {{ match($doc->payment_method) { 'gcash' => 'GCash E-Wallet', 'bank_transfer' => 'Bank Transfer / Deposit', 'cash' => 'Cash / School Cashier', default => 'Not Assigned Yet' } }}
                    </span>
                </div>

                @if($doc->parent_payment_reference)
                <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding-bottom: 12px; align-items: center;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Parent Payment Ref #</span>
                    <span style="font-family: monospace; font-weight: 800; color: #0369a1; background: #f0f9ff; padding: 3px 10px; border-radius: 6px; border: 1px solid #bae6fd;">
                        {{ $doc->parent_payment_reference }}
                    </span>
                </div>
                @endif

                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Payment Status</span>
                    @if($doc->is_paid)
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 0.78rem; font-weight: 800; padding: 4px 12px; border-radius: 999px; text-transform: uppercase;">
                                <i data-lucide="check" style="width: 14px; height: 14px;"></i> Paid
                            </span>
                            @if($doc->payment)
                                <a href="{{ route('admin.payments.show', $doc->payment) }}" style="font-family: monospace; font-size: 0.8rem; font-weight: 800; color: #071764; text-decoration: underline;">
                                    OR #{{ $doc->payment->or_number }}
                                </a>
                            @endif
                        </div>
                    @elseif((float) $doc->fee_amount <= 0)
                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 0.78rem; font-weight: 800; padding: 4px 12px; border-radius: 999px; text-transform: uppercase;">
                            Fee Exempt (₱0.00)
                        </span>
                    @else
                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 0.78rem; font-weight: 800; padding: 4px 12px; border-radius: 999px; text-transform: uppercase;">
                            <i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i> Unpaid (Settle via Cashier)
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Card 2: Fulfillment Status & Workflow Control --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
            <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; background: #fafbfc;">
                <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="sliders" style="width: 18px; height: 18px; color: #143a91;"></i> Fulfillment Workflow
                </h3>
            </div>

            <div style="padding: 24px;">
                {{-- Audit Details --}}
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 18px; margin-bottom: 20px; display: flex; flex-direction: column; gap: 8px; font-size: 0.82rem;">
                    @if($doc->processed_at)
                        <div style="color: #475569;">
                            <strong style="color: #07095a;">Processed by:</strong> {{ $doc->processedBy->name ?? 'Staff Administrator' }} on {{ $doc->processed_at->format('M d, Y h:i A') }}
                        </div>
                    @endif
                    @if($doc->released_at)
                        <div style="color: #475569;">
                            <strong style="color: #07095a;">Released at:</strong> {{ $doc->released_at->format('M d, Y h:i A') }}
                        </div>
                    @endif
                    @if($doc->remarks)
                        <div style="color: #475569;">
                            <strong style="color: #07095a;">Internal Remarks:</strong> {{ $doc->remarks }}
                        </div>
                    @endif
                    @if(!$doc->processed_at && !$doc->released_at && !$doc->remarks)
                        <div style="color: #64748b; font-style: italic;">
                            No processing timestamps recorded yet.
                        </div>
                    @endif
                </div>

                {{-- Status Update Form --}}
                <form action="{{ route('admin.documents.update', $doc) }}" method="POST" style="display: flex; flex-direction: column; gap: 16px;">
                    @csrf
                    @method('PUT')

                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 800; color: #07095a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.03em;">
                            Change Fulfillment Status
                        </label>
                        <select name="status" style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; font-weight: 700; color: #07095a; background: #ffffff;">
                            <option value="pending" {{ $doc->status == 'pending' ? 'selected' : '' }}>Pending Review</option>
                            <option value="processing" {{ $doc->status == 'processing' ? 'selected' : '' }}>Processing Document</option>
                            <option value="ready" {{ $doc->status == 'ready' ? 'selected' : '' }}>Ready for Pickup</option>
                            <option value="released" {{ $doc->status == 'released' ? 'selected' : '' }}>Released to Requester</option>
                            <option value="rejected" {{ $doc->status == 'rejected' ? 'selected' : '' }}>Rejected / Denied</option>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 800; color: #07095a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.03em;">
                            Cashier Payment &amp; Settlement
                        </label>
                        <div style="padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 10px; background: #f8fafc; font-size: 0.88rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                            @if($doc->is_paid)
                                <span style="color: #059669; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                                    <i data-lucide="check-circle" style="width: 14px; height: 14px;"></i> Paid {{ $doc->payment ? '• Official Receipt #' . $doc->payment->or_number : '' }}
                                </span>
                            @elseif((float) $doc->fee_amount <= 0)
                                <span style="color: #059669; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                                    <i data-lucide="check-circle" style="width: 14px; height: 14px;"></i> Fee Exempt (₱0.00)
                                </span>
                            @else
                                <span style="color: #b91c1c; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                                    <i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i> Unpaid (Fee: ₱{{ number_format($doc->fee_amount, 2) }})
                                </span>
                                @if($doc->student)
                                    <a href="{{ route('admin.payments.create', ['student_id' => $doc->student_id, 'document_request_id' => $doc->id]) }}" style="background: #fef9c3; color: #071764; border: 1px solid #f4d03f; padding: 4px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                        <i data-lucide="banknote" style="width: 14px; height: 14px;"></i> Encode Payment
                                    </a>
                                @endif
                            @endif
                        </div>
                        <small style="display: block; margin-top: 4px; font-size: 0.75rem; color: #64748b;">
                            Payments are recorded and receipts issued through <strong>Payment Transactions &rarr; Encode Other Payment</strong>.
                        </small>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 800; color: #07095a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.03em;">
                            Registrar Administrative Remarks
                        </label>
                        <input type="text" name="remarks" value="{{ $doc->remarks }}" placeholder="Optional fulfillment notes..." style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; color: #07095a; box-sizing: border-box;">
                    </div>

                    <button type="submit" class="btn btn-navy" style="background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffffff; border: 1.5px solid #ffde1b; border-radius: 10px; padding: 12px 20px; font-weight: 800; font-size: 0.9rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.25);">
                        <i data-lucide="check" style="width: 16px; height: 16px;"></i> Save Status & Record Fulfillment
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>
@endsection
