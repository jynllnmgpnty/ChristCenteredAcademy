@extends('layouts.dashboard')

@section('title', 'Edit Fee Structure - Admin')
@section('page_title', 'Edit Fee Structure')

@section('content')
<div style="margin-bottom: var(--space-lg);">
    <a href="{{ route('admin.fees.index') }}" style="color: var(--navy-light); text-decoration: none;">← Back to Fees</a>
</div>

<div class="card">
    <form action="{{ route('admin.fees.update', $fee) }}" method="POST">
        @csrf
        @method('PUT')

        <h3 style="margin-bottom: var(--space-md); color: var(--navy-dark); border-bottom: 2px solid var(--gold-light); padding-bottom: var(--space-xs);">Edit Fee Information</h3>
        
        <div class="grid-2">
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Fee Name <span style="color:red;">*</span></label>
                <input type="text" name="name" value="{{ old('name', $fee->name) }}" required placeholder="e.g. Tuition Fee - Grade 1" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                @error('name') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
            </div>
            
            <div style="margin-bottom: var(--space-md);">
                <x-school-year-selector :schoolYears="$schoolYears" :selectedYearId="$fee->school_year_id" />
            </div>
            
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Grade Level <span style="color:red;">*</span></label>
                <select name="grade_level" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                    <option value="">Select Grade...</option>
                    <option value="All" {{ old('grade_level', $fee->grade_level) == 'All' ? 'selected' : '' }}>All Levels</option>
                    <option value="Kindergarten" {{ old('grade_level', $fee->grade_level) == 'Kindergarten' ? 'selected' : '' }}>Kindergarten</option>
                    @for($i=1; $i<=6; $i++)
                        <option value="Grade {{ $i }}" {{ old('grade_level', $fee->grade_level) == "Grade {$i}" ? 'selected' : '' }}>Grade {{ $i }}</option>
                    @endfor
                </select>
                @error('grade_level') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
            </div>
            
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Fee Type <span style="color:red;">*</span></label>
                <input type="text" name="fee_type" list="fee_type_options" value="{{ old('fee_type', $fee->fee_type) }}" required placeholder="e.g. Tuition, OSF, Books, Uniform" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                <datalist id="fee_type_options">
                    <option value="Tuition">
                    <option value="OSF">
                </datalist>
                @error('fee_type') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
            </div>
            
            <div style="margin-bottom: var(--space-md);">
                <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Amount (₱) <span style="color:red;">*</span></label>
                <input type="number" step="0.01" name="amount" value="{{ old('amount', $fee->amount) }}" required min="0" placeholder="0.00" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                @error('amount') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
            </div>
        </div>

        <div style="margin-bottom: var(--space-md);">
            <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Description</label>
            <textarea name="description" rows="3" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">{{ old('description', $fee->description) }}</textarea>
            @error('description') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
        </div>

        <div style="margin-top: var(--space-xl);">
            <button type="submit" class="btn btn-navy">Update Fee Structure</button>
            <a href="{{ route('admin.fees.index') }}" style="margin-left: var(--space-md); text-decoration: none; color: var(--gray-600);">Cancel</a>
        </div>
    </form>
</div>
@endsection
