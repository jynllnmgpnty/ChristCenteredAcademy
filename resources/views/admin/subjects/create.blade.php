@extends('layouts.dashboard')

@section('title', 'Add Subject - Admin')
@section('page_title', 'Create Academic Subject')

@section('content')
<div style="max-width: 680px; margin: 0 auto; display: flex; flex-direction: column; gap: 16px;">
    <div>
        <a href="{{ route('admin.subjects.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
            <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Back to Subjects
        </a>
    </div>

    <div class="card" style="padding: 32px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid #e2e8f0;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #07095a, #143a91); color: #ffde1b; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);">
                <i data-lucide="book-plus" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="margin: 0; color: #07095a; font-size: 1.35rem; font-weight: 800;">Create Academic Subject</h2>
                <p style="margin: 4px 0 0; color: #64748b; font-size: 0.85rem;">Specify the subject title and grade level allotment.</p>
            </div>
        </div>

        <form action="{{ route('admin.subjects.store') }}" method="POST">
            @csrf
            
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Subject Title <span style="color: #cf0707;">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Mathematics" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
                @error('name') <span style="color: #cf0707; font-size: 0.78rem;">{{ $message }}</span> @enderror
            </div>

            <div style="margin-bottom: 18px;">
                <label style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Schedule Classification <span style="color: #cf0707;">*</span></label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <label style="display: flex; align-items: flex-start; gap: 10px; padding: 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; cursor: pointer; background: #ffffff;">
                        <input type="radio" name="is_subject" value="1" {{ old('is_subject', '1') == '1' ? 'checked' : '' }} style="margin-top: 3px;">
                        <div>
                            <span style="font-weight: 700; color: #07095a; font-size: 0.88rem; display: block;">Academic Subject</span>
                            <span style="font-size: 0.74rem; color: #64748b; line-height: 1.3; display: block; margin-top: 2px;">Appears in assignments module, grading, and SF9 reports.</span>
                        </div>
                    </label>
                    <label style="display: flex; align-items: flex-start; gap: 10px; padding: 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; cursor: pointer; background: #ffffff;">
                        <input type="radio" name="is_subject" value="0" {{ old('is_subject') === '0' ? 'checked' : '' }} style="margin-top: 3px;">
                        <div>
                            <span style="font-weight: 700; color: #b45309; font-size: 0.88rem; display: block;">Non-Academic Routine</span>
                            <span style="font-size: 0.74rem; color: #64748b; line-height: 1.3; display: block; margin-top: 2px;">Arrival, Assembly, Recess, Lunch, Dismissal (hidden from assignments module).</span>
                        </div>
                    </label>
                </div>
            </div>

            <div style="margin-bottom: 18px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;">
                    <label style="font-weight: 700; color: #1e293b; font-size: 0.86rem;">
                        Grade Level(s) <span style="color: #cf0707;">*</span>
                        <span style="font-weight: 600; color: #64748b; font-size: 0.78rem;">(Check multiple grades for multi-grade subjects like Bible Study)</span>
                    </label>
                    <div style="display: flex; gap: 6px;">
                        <button type="button" onclick="document.querySelectorAll('.subj-grade-cb').forEach(cb => cb.checked = true)" style="font-size: 0.72rem; font-weight: 700; padding: 3px 9px; border-radius: 6px; border: 1px solid #cbd5e1; background: #f8fafc; color: #07095a; cursor: pointer;">Select All</button>
                        <button type="button" onclick="document.querySelectorAll('.subj-grade-cb').forEach(cb => cb.checked = false)" style="font-size: 0.72rem; font-weight: 700; padding: 3px 9px; border-radius: 6px; border: 1px solid #cbd5e1; background: #f8fafc; color: #64748b; cursor: pointer;">Clear</button>
                    </div>
                </div>
                @php
                    $allGrades = ['Kindergarten', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'];
                    $oldGrades = (array) old('grade_levels', old('grade_level') ? [old('grade_level')] : []);
                @endphp
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    @foreach($allGrades as $g)
                        <label style="display: inline-flex; align-items: center; gap: 6px; background: #f8fafc; border: 1.5px solid #cbd5e1; padding: 8px 14px; border-radius: 10px; font-size: 0.84rem; font-weight: 700; color: #07095a; cursor: pointer;">
                            <input type="checkbox" name="grade_levels[]" value="{{ $g }}" class="subj-grade-cb" {{ in_array($g, $oldGrades) ? 'checked' : '' }}>
                            <span>{{ $g }}</span>
                        </label>
                    @endforeach
                </div>
                @error('grade_levels') <span style="color: #cf0707; font-size: 0.78rem; display: block; margin-top: 4px;">{{ $message }}</span> @enderror
                @error('grade_level') <span style="color: #cf0707; font-size: 0.78rem; display: block; margin-top: 4px;">{{ $message }}</span> @enderror
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Curriculum Description</label>
                <textarea name="description" rows="3" placeholder="Brief description of subject competencies and scope" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box; resize: vertical;">{{ old('description') }}</textarea>
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; padding-top: 16px; border-top: 1px solid #f1f5f9;">
                <a href="{{ route('admin.subjects.index') }}" class="btn btn-outline btn-sm" style="padding: 10px 18px;">Cancel</a>
                <button type="submit" class="btn btn-gold btn-sm" style="padding: 10px 24px; font-weight: 800; box-shadow: 0 4px 14px rgba(255, 222, 27, 0.3);">
                    Save Subject
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
