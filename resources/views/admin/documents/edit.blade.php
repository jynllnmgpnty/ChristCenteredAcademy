@extends('layouts.dashboard')

@section('title', 'Edit Document Request - Admin')
@section('page_title', 'Edit Document Request')

@section('content')
<div style="margin-bottom: var(--space-lg);">
    <a href="{{ route('admin.documents.index') }}" style="color: var(--navy-light); text-decoration: none;">← Back to Document Requests</a>
</div>

<div class="card" style="max-width: 800px;">
    @if($errors->any())
        <div style="background: rgba(231, 76, 60, 0.1); border: 1px solid var(--error); padding: var(--space-sm); border-radius: var(--radius-sm); margin-bottom: var(--space-md);">
            <ul style="color: var(--error); margin-left: var(--space-md); font-size: 0.9em;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.documents.update', $document) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="grid-2">
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Select Student <span style="color:red;">*</span></label>
                <select name="student_id" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                    <option value="">Choose Student...</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" {{ old('student_id', $document->student_id) == $student->id ? 'selected' : '' }}>
                            {{ $student->last_name }}, {{ $student->first_name }} ({{ $student->student_number }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Document Type <span style="color:red;">*</span></label>
                <select name="document_type_id" id="document_type_id" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                    <option value="">Choose Document Type...</option>
                    @foreach($documentTypes as $type)
                        <option value="{{ $type->id }}" data-fee="{{ $type->fee_amount }}" {{ old('document_type_id', $document->document_type_id) == $type->id ? 'selected' : '' }}>
                            {{ $type->name }} (₱ {{ number_format($type->fee_amount, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Purpose <span style="color:red;">*</span></label>
                <input type="text" name="purpose" value="{{ old('purpose', $document->purpose) }}" required placeholder="e.g. Scholarship, Transfer, Employment" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
            </div>

            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Quantity <span style="color:red;">*</span></label>
                <input type="number" name="quantity" id="quantity" value="{{ old('quantity', $document->quantity) }}" min="1" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
            </div>
        </div>

        <div class="grid-2">
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Total Fee Amount (₱) <span style="color:red;">*</span></label>
                <input type="number" name="fee_amount" id="fee_amount" value="{{ old('fee_amount', $document->fee_amount) }}" step="0.01" min="0" required {{ $document->is_paid ? 'readonly' : '' }} style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm); {{ $document->is_paid ? 'background: #f1f5f9; color: #475569; cursor: not-allowed;' : '' }}">
                @if($document->is_paid)
                    <small style="display: block; margin-top: 4px; color: #059669; font-weight: 600;">
                        Locked: Already settled via Official Receipt{{ $document->payment?->or_number ? ' #' . $document->payment->or_number : '' }}. Void the receipt first to adjust the fee.
                    </small>
                @endif
            </div>

            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Status <span style="color:red;">*</span></label>
                <select name="status" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                    <option value="pending" {{ old('status', $document->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="processing" {{ old('status', $document->status) == 'processing' ? 'selected' : '' }}>Processing</option>
                    <option value="ready" {{ old('status', $document->status) == 'ready' ? 'selected' : '' }}>Ready</option>
                    <option value="released" {{ old('status', $document->status) == 'released' ? 'selected' : '' }}>Released</option>
                    <option value="rejected" {{ old('status', $document->status) == 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Parent Requested Claim Date</label>
                <input type="date" name="appointment_date" value="{{ old('appointment_date', $document->appointment_date?->format('Y-m-d')) }}" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
            </div>

            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs); color: #047857;">Official Admin Claim Date (Overrides parent selection)</label>
                <input type="date" name="admin_claim_date" value="{{ old('admin_claim_date', $document->admin_claim_date?->format('Y-m-d')) }}" style="width: 100%; padding: var(--space-sm); border: 1.5px solid #059669; border-radius: var(--radius-sm); background: #f0fdf4;">
                <small style="color: #64748b; font-size: 0.8rem; display: block; margin-top: 2px;">Leave blank to use the parent's requested date, or set an official claim date.</small>
            </div>
        </div>

        <div style="margin-bottom: var(--space-md);">
            <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Cashier Settlement Status</label>
            <div style="padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm); background: #f8fafc; font-weight: 700; font-size: 0.9rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                @if($document->is_paid)
                    <span style="color: #059669;">Paid {{ $document->payment ? '(OR #' . $document->payment->or_number . ')' : '' }}</span>
                @else
                    <span style="color: #b91c1c;">Unpaid — Encode under Cashier Other Payments</span>
                    @if($document->student && (float)$document->fee_amount > 0)
                        <a href="{{ route('admin.payments.create', ['student_id' => $document->student_id, 'document_request_id' => $document->id]) }}" class="btn btn-sm" style="background: #fef9c3; color: #071764; border: 1px solid #f4d03f; font-weight: 800; text-decoration: none; padding: 4px 10px; border-radius: 6px;">
                            Encode Payment
                        </a>
                    @endif
                @endif
            </div>
            <small style="color: #64748b; font-size: 0.8rem; display: block; margin-top: 4px;">Official receipt issuance and payment settlement are managed through <strong>Cashier &rarr; Other Payments</strong>.</small>
        </div>

        <div style="margin-bottom: var(--space-md);">
            <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Remarks (Optional)</label>
            <textarea name="remarks" rows="3" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">{{ old('remarks', $document->remarks) }}</textarea>
        </div>

        <div style="margin-top: var(--space-xl);">
            <button type="submit" class="btn btn-navy">Update Request</button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('document_type_id');
        const qtyInput = document.getElementById('quantity');
        const feeInput = document.getElementById('fee_amount');

        // Note: we don't auto-update fee on edit load to preserve existing manually-changed amounts.
        // We only update if the user actively changes the type or quantity.

        function updateFee() {
            if (!typeSelect.value || feeInput.readOnly) return;
            const selectedOption = typeSelect.options[typeSelect.selectedIndex];
            const baseFee = parseFloat(selectedOption.getAttribute('data-fee')) || 0;
            const qty = parseInt(qtyInput.value) || 1;
            feeInput.value = (baseFee * qty).toFixed(2);
        }

        typeSelect.addEventListener('change', updateFee);
        qtyInput.addEventListener('change', updateFee);
    });
</script>
@endsection
