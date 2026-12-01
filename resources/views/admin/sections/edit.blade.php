@extends('layouts.dashboard')

@section('title', 'Edit Section - Admin')
@section('page_title', 'Update Class Section')

@section('content')
<div style="max-width: 680px; margin: 0 auto; display: flex; flex-direction: column; gap: 16px;">
    <div>
        <a href="{{ route('admin.sections.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
            <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Back to Sections
        </a>
    </div>

    <div class="card" style="padding: 32px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid #e2e8f0;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #07095a, #143a91); color: #ffde1b; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);">
                <i data-lucide="edit-3" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="margin: 0; color: #07095a; font-size: 1.35rem; font-weight: 800;">Edit Class Section</h2>
                <p style="margin: 4px 0 0; color: #64748b; font-size: 0.85rem;">Modify configuration for <strong style="color: #07095a;">{{ $section->name }}</strong>.</p>
            </div>
        </div>

        <form action="{{ route('admin.sections.update', $section) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-bottom: 18px;">
                <div>
                    <label style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Section Name <span style="color: #cf0707;">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $section->name) }}" required style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
                    @error('name') <span style="color: #cf0707; font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Max Capacity <span style="color: #cf0707;">*</span></label>
                    <input type="number" name="capacity" value="{{ old('capacity', $section->capacity) }}" min="1" required style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
                </div>
            </div>

            <div style="margin-bottom: 18px;">
                <label style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Grade Level <span style="color: #cf0707;">*</span></label>
                <select name="grade_level" required style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
                    <option value="">Select Grade Level...</option>
                    <option value="Kindergarten" {{ old('grade_level', $section->grade_level) == 'Kindergarten' ? 'selected' : '' }}>Kindergarten</option>
                    @for($i=1; $i<=6; $i++)
                        <option value="Grade {{ $i }}" {{ old('grade_level', $section->grade_level) == "Grade {$i}" ? 'selected' : '' }}>Grade {{ $i }}</option>
                    @endfor
                </select>
                @error('grade_level') <span style="color: #cf0707; font-size: 0.78rem;">{{ $message }}</span> @enderror
            </div>
            
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Advisory Teacher</label>
                <select name="teacher_id" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
                    <option value="">Select Teacher (Optional)...</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" {{ old('teacher_id', $section->teacher_id) == $teacher->id ? 'selected' : '' }}>{{ $teacher->name }}</option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom: 24px;">
                <x-school-year-selector :schoolYears="$schoolYears" :selectedId="$section->school_year_id" />
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; padding-top: 16px; border-top: 1px solid #f1f5f9;">
                <a href="{{ route('admin.sections.index') }}" class="btn btn-outline btn-sm" style="padding: 10px 18px;">Cancel</a>
                <button type="submit" class="btn btn-gold btn-sm" style="padding: 10px 24px; font-weight: 800; box-shadow: 0 4px 14px rgba(255, 222, 27, 0.3);">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
