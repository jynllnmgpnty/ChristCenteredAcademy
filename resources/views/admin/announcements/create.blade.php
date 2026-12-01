@extends('layouts.dashboard')

@section('title', 'Post Announcement - Admin')
@section('page_title', 'Post Announcement')

@section('content')
<div style="margin-bottom: var(--space-lg);">
    <a href="{{ route('admin.announcements.index') }}" style="color: var(--navy-light); text-decoration: none;">← Back to Announcements</a>
</div>

<div class="card" style="max-width: 800px;">
    <h3 style="margin-bottom: var(--space-lg);">New Announcement</h3>

    <form method="POST" action="{{ route('admin.announcements.store') }}">
        @csrf

        <div style="margin-bottom: var(--space-md);">
            <label for="title" style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Title</label>
            <input type="text" name="title" id="title" required placeholder="e.g. Enrollment for SY 2026-2027 is now open!" style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
        </div>

        <div style="margin-bottom: var(--space-md);">
            <label for="target_audience" style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Target Audience</label>
            <select name="target_audience" id="target_audience" required style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
                <option value="all">Everyone (Public & Intra-school)</option>
                <option value="students">Students Only</option>
                <option value="teachers">Teachers Only</option>
            </select>
            <p style="font-size: 0.8rem; color: var(--gray-500); margin-top: var(--space-xs);">"Everyone" announcements will appear on the public Homepage.</p>
        </div>

        <div style="margin-bottom: var(--space-xl);">
            <label for="content" style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Content</label>
            <textarea name="content" id="content" rows="6" required placeholder="Type the announcement details here..." style="width: 100%; padding: var(--space-sm); border: 1px solid var(--gray-300); border-radius: var(--radius-sm); font-family: inherit;"></textarea>
        </div>

        <div style="margin-bottom: var(--space-xl);">
            <label style="display: flex; align-items: center; gap: var(--space-xs); font-weight: 600; cursor: pointer;">
                <input type="checkbox" name="is_published" value="1" checked> Publish Immediately
            </label>
            <p style="font-size: 0.8rem; color: var(--gray-500); margin-left: 24px;">If unchecked, it will be saved as a draft.</p>
        </div>

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="btn btn-navy">Save Announcement</button>
        </div>
    </form>
</div>
@endsection
