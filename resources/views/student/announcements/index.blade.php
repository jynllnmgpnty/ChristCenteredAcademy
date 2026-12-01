@extends('layouts.dashboard')

@section('title', 'Announcements')
@section('page_title', 'Announcements')

@section('content')
<style>
    .announcement-card {
        background: white;
        border-radius: 16px;
        border: 1.5px solid #e2e8f0;
        border-left: 5px solid #07095a;
        padding: 22px 24px;
        margin-bottom: 16px;
        transition: all 0.25s ease;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.04);
    }

    .announcement-card:hover {
        box-shadow: 0 10px 24px rgba(7, 9, 90, 0.08);
        transform: translateY(-2px);
        border-left-color: #cf0707;
    }

    .announcement-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 4px 12px;
        border-radius: 20px;
        background: rgba(255, 222, 27, 0.25);
        color: #07095a;
        border: 1px solid rgba(255, 222, 27, 0.5);
    }

    .announcement-title {
        font-size: 1.15rem;
        font-weight: 900;
        font-family: var(--font-heading);
        color: #07095a;
        margin: 10px 0 6px 0;
        letter-spacing: -0.01em;
    }

    .announcement-content {
        font-size: 0.9rem;
        color: #475569;
        line-height: 1.65;
        white-space: pre-line;
    }

    .announcement-meta {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 600;
    }
</style>

<div style="margin-bottom: 14px;">
    <a href="{{ route('student.dashboard') }}" class="portal-back-btn">
        <i data-lucide="arrow-left"></i>
        <span>Back to Dashboard</span>
    </a>
</div>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; flex-wrap: wrap; gap: 12px;">
    <div>
        <h3 style="margin: 0 0 4px 0; font-family: var(--font-heading); color: #07095a; font-weight: 900; font-size: 1.35rem;">
            Campus Announcements
        </h3>
        <p style="color: #64748b; margin: 0; font-size: 0.85rem;">Stay informed with official school bulletins, schedules, and event updates.</p>
    </div>
    <div style="display: flex; align-items: center; gap: 8px; background: #ffffff; border: 1.5px solid #07095a; border-radius: 20px; padding: 7px 16px; box-shadow: 0 2px 8px rgba(7,9,90,0.05);">
        <i data-lucide="megaphone" style="width:16px;height:16px;color:#cf0707;"></i>
        <span style="font-size: 0.82rem; font-weight: 800; color: #07095a;">{{ $announcements->total() }} Post(s)</span>
    </div>
</div>

@if($announcements->count() > 0)
    @foreach($announcements as $announcement)
    <div class="announcement-card">
        <div>
            <span class="announcement-badge">
                <i data-lucide="megaphone" style="width:12px;height:12px; color:#cf0707;"></i>
                {{ $announcement->target_audience === 'all' ? 'General' : ucfirst($announcement->target_audience) }}
            </span>
        </div>
        <h4 class="announcement-title">{{ $announcement->title }}</h4>
        <div class="announcement-content">{{ $announcement->content }}</div>
        <div class="announcement-meta">
            <span style="display: flex; align-items: center; gap: 5px;">
                <i data-lucide="calendar" style="width:14px;height:14px; color:#cf0707;"></i>
                {{ ($announcement->published_at ?? $announcement->created_at)->format('F j, Y') }}
            </span>
            <span style="display: flex; align-items: center; gap: 5px;">
                <i data-lucide="user" style="width:14px;height:14px; color:#07095a;"></i>
                {{ $announcement->author->name ?? 'Administration' }}
            </span>
        </div>
    </div>
    @endforeach

    {{-- Pagination --}}
    <div style="margin-top: 24px;">
        {{ $announcements->links() }}
    </div>
@else
    <div style="text-align: center; padding: 48px 24px; background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; box-shadow: 0 4px 14px rgba(7,9,90,0.03);">
        <i data-lucide="bell-off" style="width: 48px; height: 48px; color: #cbd5e1; margin-bottom: 12px;"></i>
        <p style="color: #64748b; margin: 0; font-size: 0.95rem; font-weight: 600;">No announcements at this time. Check back later.</p>
    </div>
@endif

@endsection
