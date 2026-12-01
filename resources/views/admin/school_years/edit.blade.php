@extends('layouts.dashboard')

@section('title', 'Edit Academic Year - Admin')
@section('page_title', 'Update Academic Year')

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px; max-width: 680px;">

    <div style="display: flex; align-items: center; gap: 8px;">
        <a href="{{ route('admin.school-years.index') }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
            <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> Back to List
        </a>
    </div>

    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding: 20px 24px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 12px; background: linear-gradient(135deg, rgba(7, 9, 90, 0.02) 0%, rgba(20, 58, 145, 0.04) 100%);">
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(7, 9, 90, 0.08); display: flex; align-items: center; justify-content: center; color: #07095a;">
                <i data-lucide="calendar-cog" style="width: 20px; height: 20px;"></i>
            </div>
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.1rem; font-weight: 800;">Update Academic Year</h3>
                <p style="margin: 2px 0 0 0; color: #64748b; font-size: 0.8rem;">Modify operational dates and status for {{ $schoolYear->name }}</p>
            </div>
        </div>

        <form action="{{ route('admin.school-years.update', $schoolYear) }}" method="POST" style="padding: 24px;">
            @csrf
            @method('PUT')

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 0.85rem; font-weight: 800; color: #1e293b; margin-bottom: 6px;">
                    Academic Year Designation <span style="color: #cf0707;">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name', $schoolYear->name) }}" required placeholder="e.g. 2026-2027" class="admin-search-input" style="height: 42px;">
                <p style="margin: 6px 0 0 0; font-size: 0.76rem; color: #64748b;">Standard school calendar iteration format: YYYY-YYYY</p>
                @error('name') <span style="color: #cf0707; font-size: 0.8rem; font-weight: 700; display: block; margin-top: 4px;">{{ $message }}</span> @enderror
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 20px;">
                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 800; color: #1e293b; margin-bottom: 6px;">
                        Term Start Date <span style="color: #cf0707;">*</span>
                    </label>
                    <input type="date" name="start_date" value="{{ old('start_date', $schoolYear->start_date ? $schoolYear->start_date->format('Y-m-d') : '') }}" required class="admin-search-input" style="height: 42px;">
                    @error('start_date') <span style="color: #cf0707; font-size: 0.8rem; font-weight: 700; display: block; margin-top: 4px;">{{ $message }}</span> @enderror
                </div>
                
                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 800; color: #1e293b; margin-bottom: 6px;">
                        Term End Date <span style="color: #cf0707;">*</span>
                    </label>
                    <input type="date" name="end_date" value="{{ old('end_date', $schoolYear->end_date ? $schoolYear->end_date->format('Y-m-d') : '') }}" required class="admin-search-input" style="height: 42px;">
                    @error('end_date') <span style="color: #cf0707; font-size: 0.8rem; font-weight: 700; display: block; margin-top: 4px;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div style="margin-bottom: 24px; background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-weight: 800; color: #07095a; font-size: 0.9rem;">
                    <input type="checkbox" name="is_current" value="1" {{ old('is_current', $schoolYear->is_current) ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: #07095a; cursor: pointer;">
                    Designate as Current Active Academic Year
                </label>
                <p style="margin: 6px 0 0 28px; font-size: 0.78rem; color: #64748b; line-height: 1.4;">
                    Designating this academic year will automatically shift operational context across all modules and deactivate the previous current year.
                </p>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #f1f5f9; padding-top: 20px;">
                <a href="{{ route('admin.school-years.index') }}" class="btn btn-outline btn-sm" style="padding: 10px 18px; font-weight: 700;">Cancel</a>
                <button type="submit" class="btn btn-navy btn-sm" style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 22px; font-weight: 800;">
                    <i data-lucide="check" style="width: 16px; height: 16px;"></i> Update Academic Year
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
