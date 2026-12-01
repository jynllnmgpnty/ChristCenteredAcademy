@extends('layouts.dashboard')

@section('title', 'Announcements - Parent Portal')
@section('page_title', 'Announcements')

@section('content')
<style>
    .portal-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: white;
        border: 1.5px solid #e2e8f0;
        padding: 8px 18px;
        border-radius: 9999px;
        font-size: 0.85rem;
        font-weight: 800;
        color: #07095a;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.04);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .portal-back-btn:hover {
        background: #07095a;
        color: #ffde1b;
        border-color: #07095a;
        transform: translateX(-4px);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.15);
    }

    .announcement-card {
        background: white;
        border-radius: 16px;
        border: 1.5px solid #e2e8f0;
        border-left: 5px solid #07095a;
        padding: 24px 26px;
        margin-bottom: 20px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
        transition: all 0.2s ease;
    }

    .announcement-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.08);
        border-left-color: #cf0707;
    }

    .announcement-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 4px 12px;
        border-radius: 9999px;
        background: rgba(255, 222, 27, 0.25);
        color: #07095a;
        border: 1px solid rgba(255, 222, 27, 0.6);
    }

    .announcement-title {
        font-size: 1.15rem;
        font-weight: 900;
        font-family: var(--font-heading);
        color: #07095a;
        margin: 12px 0 8px 0;
        letter-spacing: -0.01em;
    }

    .announcement-content {
        font-size: 0.92rem;
        color: #334155;
        line-height: 1.65;
        white-space: pre-line;
    }

    .announcement-meta {
        display: flex;
        align-items: center;
        gap: 18px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        font-size: 0.8rem;
        color: #64748b;
        font-weight: 600;
    }
</style>

{{-- Back Button & Header --}}
<div style="margin-bottom: var(--space-md);">
    <div style="margin-bottom: 14px;">
        <a href="{{ route('parent.dashboard') }}" class="portal-back-btn">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
            <span>Back to Dashboard</span>
        </a>
    </div>

    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 18px 22px; box-shadow: 0 4px 16px rgba(7,9,90,0.04); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; border-left: 5px solid #07095a;">
        <div>
            <h4 style="margin: 0 0 4px 0; font-size: 1.2rem; font-weight: 900; font-family: var(--font-heading); color: #07095a; letter-spacing: -0.01em;">
                School Announcements & Bulletins
            </h4>
            <p style="color: #64748b; margin: 0; font-size: 0.88rem;">Stay informed with the latest official notices, academic updates, and campus advisories.</p>
        </div>
        <div style="display: flex; align-items: center; gap: 8px; background: rgba(7, 9, 90, 0.06); border: 1px solid rgba(7, 9, 90, 0.15); border-radius: 9999px; padding: 6px 16px;">
            <i data-lucide="megaphone" style="width: 15px; height: 15px; color: #cf0707;"></i>
            <span style="font-size: 0.82rem; font-weight: 800; color: #07095a;">{{ $announcements->total() }} Active Bulletin(s)</span>
        </div>
    </div>
</div>

@if($announcements->count() > 0)
    @foreach($announcements as $announcement)
    <div class="announcement-card">
        <div>
            <span class="announcement-badge">
                <i data-lucide="bell" style="width: 12px; height: 12px; color: #cf0707;"></i>
                {{ $announcement->target_audience === 'all' ? 'General Notice' : ucfirst($announcement->target_audience) }}
            </span>
        </div>
        <h4 class="announcement-title">{{ $announcement->title }}</h4>
        <div class="announcement-content">{{ $announcement->content }}</div>
        <div class="announcement-meta">
            <span style="display: flex; align-items: center; gap: 6px;">
                <i data-lucide="calendar" style="width: 14px; height: 14px; color: #07095a;"></i>
                {{ ($announcement->published_at ?? $announcement->created_at)->format('F j, Y') }}
            </span>
            <span style="display: flex; align-items: center; gap: 6px;">
                <i data-lucide="user" style="width: 14px; height: 14px; color: #cf0707;"></i>
                {{ $announcement->author->name ?? 'CCA Administration' }}
            </span>
        </div>
    </div>
    @endforeach

    <div style="margin-top: var(--space-lg);">
        {{ $announcements->links() }}
    </div>
@else
    <div style="text-align: center; padding: 48px 24px; background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; box-shadow: 0 4px 16px rgba(7,9,90,0.04);">
        <i data-lucide="bell-off" style="width: 48px; height: 48px; color: #cf0707; margin-bottom: 14px;"></i>
        <h4 style="margin: 0 0 6px 0; font-size: 1.1rem; font-weight: 800; color: #07095a;">No New Announcements</h4>
        <p style="color: #64748b; font-size: 0.88rem; margin: 0;">There are currently no active public announcements posted for parents.</p>
    </div>
@endif
@endsection
