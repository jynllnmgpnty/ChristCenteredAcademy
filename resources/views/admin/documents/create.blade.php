@extends('layouts.dashboard')

@section('title', 'Create Document Request - Admin')
@section('page_title', 'Create Document Request')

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

    <form action="{{ route('admin.documents.store') }}" method="POST">
        @csrf
        
        <div class="grid-2">
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Select Student <span style="color:red;">*</span></label>
                <select name="student_id" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                    <option value="">Choose Student...</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" {{ old('student_id') == $student->id ? 'selected' : '' }}>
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
                        <option value="{{ $type->id }}" data-fee="{{ $type->fee_amount }}" {{ old('document_type_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->name }} (₱ {{ number_format($type->fee_amount, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Purpose <span style="color:red;">*</span></label>
                <input type="text" name="purpose" value="{{ old('purpose') }}" required placeholder="e.g. Scholarship, Transfer, Employment" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
            </div>

            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Quantity <span style="color:red;">*</span></label>
                <input type="number" name="quantity" id="quantity" value="{{ old('quantity', 1) }}" min="1" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
            </div>
        </div>

        <div class="grid-2">
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Total Fee Amount (₱) <span style="color:red;">*</span></label>
                <input type="number" name="fee_amount" id="fee_amount" value="{{ old('fee_amount', 0) }}" step="0.01" min="0" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
            </div>

            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Status <span style="color:red;">*</span></label>
                <select name="status" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                    <option value="pending" {{ old('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="processing" {{ old('status') == 'processing' ? 'selected' : '' }}>Processing</option>
                    <option value="ready" {{ old('status') == 'ready' ? 'selected' : '' }}>Ready</option>
                    <option value="released" {{ old('status') == 'released' ? 'selected' : '' }}>Released</option>
                    <option value="rejected" {{ old('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
        </div>

        <div style="margin-bottom: var(--space-md);">
            <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Remarks (Optional)</label>
            <textarea name="remarks" rows="3" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">{{ old('remarks') }}</textarea>
        </div>

        <div style="margin-top: var(--space-xl);">
            <button type="submit" class="btn btn-navy">Create Request</button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('document_type_id');
        const qtyInput = document.getElementById('quantity');
        const feeInput = document.getElementById('fee_amount');

        function updateFee() {
            if(!typeSelect.value) return;
            const selectedOption = typeSelect.options[typeSelect.selectedIndex];
            const baseFee = parseFloat(selectedOption.getAttribute('data-fee')) || 0;
            const qty = parseInt(qtyInput.value) || 1;
            feeInput.value = (baseFee * qty).toFixed(2);
        }

        typeSelect.addEventListener('change', updateFee);
        qtyInput.addEventListener('input', updateFee);
    });
</script>
@endsection
