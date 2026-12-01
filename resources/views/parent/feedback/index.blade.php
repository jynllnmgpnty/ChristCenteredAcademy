@extends('layouts.dashboard')

@section('title', 'Feedback & Suggestions - Parent Portal')
@section('page_title', 'Feedback & Suggestions')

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

    .feedback-container {
        display: flex;
        flex-direction: column;
        gap: var(--space-md);
    }

    .feedback-header-card {
        background: linear-gradient(135deg, #07095a 0%, #143a91 100%);
        color: white;
        border-radius: 18px;
        padding: 24px 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: var(--space-md);
        box-shadow: 0 6px 20px rgba(7, 9, 90, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.15);
    }

    .feedback-header-card h3 {
        color: white;
        font-size: 1.35rem;
        font-weight: 900;
        font-family: var(--font-heading);
        margin: 0 0 6px 0;
    }

    .feedback-header-card p {
        color: rgba(255, 255, 255, 0.88);
        font-size: 0.88rem;
        margin: 0;
    }

    .btn-gold {
        background: #ffde1b;
        color: #07095a;
        font-weight: 800;
        border: none;
        box-shadow: 0 4px 12px rgba(255, 222, 27, 0.3);
        padding: 10px 22px;
        border-radius: 9999px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.86rem;
        transition: all 0.2s ease;
    }

    .btn-gold:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(255, 222, 27, 0.45);
        background: #fff;
        color: #07095a;
    }

    .feedback-list {
        display: flex;
        flex-direction: column;
        gap: var(--space-md);
    }

    .feedback-item-card {
        background: white;
        border-radius: 16px;
        border: 1.5px solid #e2e8f0;
        border-left: 5px solid #07095a;
        padding: 22px 24px;
        display: flex;
        flex-direction: column;
        gap: 14px;
        transition: transform 0.2s, box-shadow 0.2s;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
    }

    .feedback-item-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(7, 9, 90, 0.08);
    }

    .feedback-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        border-bottom: 1.5px solid #f1f5f9;
        padding-bottom: 12px;
    }

    .feedback-category-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        padding: 4px 12px;
        border-radius: 9999px;
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
        border: 1px solid rgba(7, 9, 90, 0.15);
    }

    .feedback-status-badge {
        font-size: 0.72rem;
        font-weight: 800;
        padding: 4px 12px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .status-pending {
        background: rgba(255, 222, 27, 0.25);
        color: #b45309;
        border: 1px solid #f59e0b;
    }

    .status-reviewed {
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
        border: 1px solid rgba(7, 9, 90, 0.2);
    }

    .status-resolved {
        background: #f8fafc;
        color: #07095a;
        border: 1.5px solid #07095a;
    }

    .feedback-content {
        font-size: 0.92rem;
        line-height: 1.65;
        color: #334155;
    }

    .admin-response-box {
        background: #f8fafc;
        border-left: 4px solid #ffde1b;
        border-radius: 0 12px 12px 0;
        padding: 16px 20px;
        font-size: 0.88rem;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #ffde1b;
    }

    .admin-response-box h5 {
        color: #07095a;
        font-weight: 800;
        margin: 0 0 6px 0;
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.9rem;
    }

    .no-feedback-state {
        background: white;
        border-radius: 16px;
        border: 1.5px solid #e2e8f0;
        padding: 48px 24px;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
        box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
    }
</style>

{{-- Back Button & Container --}}
<div class="feedback-container">
    <div style="margin-bottom: 6px;">
        <a href="{{ route('parent.dashboard') }}" class="portal-back-btn">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
            <span>Back to Dashboard</span>
        </a>
    </div>

    {{-- Header Banner --}}
    <div class="feedback-header-card">
        <div>
            <h3><i data-lucide="message-square-plus" style="display:inline-block; vertical-align:middle; margin-right:8px; color: #ffde1b;"></i> Parent Feedback & Suggestions</h3>
            <p>Your suggestions, observations, and recommendations are vital in our continuous journey toward excellence.</p>
        </div>
        <a href="{{ route('parent.feedback.create') }}" class="btn-gold">
            <i data-lucide="plus-circle" style="width: 18px; height: 18px;"></i>
            Submit New Feedback
        </a>
    </div>

    {{-- Feedback List --}}
    <div class="feedback-list">
        @forelse($feedbacks as $item)
            <div class="feedback-item-card">
                <div class="feedback-meta">
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap: wrap;">
                        <span class="feedback-category-badge">
                            <i data-lucide="hash" style="width:11px; height:11px;"></i>
                            {{ $item->category }}
                        </span>
                        <div style="display:inline-flex; align-items:center; gap:2px; background:#fffbeb; padding:2px 8px; border-radius:9999px; border:1px solid #fef3c7;">
                            @for($s = 1; $s <= 5; $s++)
                                <i data-lucide="star" style="width:12px; height:12px; color: {{ $s <= ($item->rating ?? 5) ? '#f59e0b' : '#cbd5e1' }}; fill: {{ $s <= ($item->rating ?? 5) ? '#ffde1b' : 'none' }};"></i>
                            @endfor
                            <span style="font-size:0.72rem; font-weight:800; color:#b45309; margin-left:3px;">{{ number_format($item->rating ?? 5, 1) }}</span>
                        </div>
                        <strong style="font-size:1.05rem; color:#07095a; font-family:var(--font-heading);">{{ $item->subject }}</strong>
                    </div>
                    <div style="display:flex; align-items:center; gap:12px;">
                        <span style="font-size:0.78rem; color:#64748b; font-weight:600;">
                            <i data-lucide="calendar" style="width:13px; height:13px; display:inline; vertical-align:middle; margin-right:2px; color:#07095a;"></i>
                            {{ $item->created_at->format('M d, Y h:i A') }}
                        </span>
                        <span class="feedback-status-badge status-{{ $item->status }}">
                            @if($item->status == 'pending')
                                <i data-lucide="clock" style="width:12px; height:12px;"></i>
                                PENDING REVIEW
                            @elseif($item->status == 'reviewed')
                                <i data-lucide="eye" style="width:12px; height:12px;"></i>
                                UNDER REVIEW
                            @else
                                <i data-lucide="check-circle" style="width:12px; height:12px;"></i>
                                RESOLVED
                            @endif
                        </span>
                    </div>
                </div>

                <div class="feedback-content">
                    <p style="margin:0;">{{ $item->message }}</p>
                </div>

                {{-- Administrative Response --}}
                @if($item->admin_remarks)
                    <div class="admin-response-box">
                        <h5>
                            <i data-lucide="message-square" style="width:14px; height:14px; color:#07095a;"></i>
                            Administration Response
                        </h5>
                        <p style="margin:0; line-height:1.5; color:#334155;">{{ $item->admin_remarks }}</p>
                    </div>
                @endif
            </div>
        @empty
            <div class="no-feedback-state">
                <div style="width:64px; height:64px; border-radius:50%; background:rgba(7, 9, 90, 0.06); display:flex; align-items:center; justify-content:center; color:#cf0707;">
                    <i data-lucide="message-square" style="width:32px; height:32px;"></i>
                </div>
                <div>
                    <h4 style="color:#07095a; font-weight:900; margin: 0 0 6px 0; font-size:1.15rem; font-family:var(--font-heading);">No Feedback Submitted Yet</h4>
                    <p style="color:#64748b; font-size:0.88rem; margin:0;">Submit feedback or suggest improvements to help us serve your children and the CCA community better.</p>
                </div>
                <a href="{{ route('parent.feedback.create') }}" class="btn-gold" style="background:#07095a; color:#ffde1b; margin-top:8px;">
                    <i data-lucide="plus-circle" style="width: 18px; height: 18px; color:#ffde1b;"></i>
                    Create First Feedback
                </a>
            </div>
        @endforelse
    </div>
</div>
@endsection
