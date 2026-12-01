@extends('layouts.dashboard')

@section('title', 'Grades Locked - Parent Portal')
@section('page_title', 'Student Grades')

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
    .child-selector-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 9999px;
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: 800;
        transition: all 0.2s ease;
    }
    .child-selector-pill.active {
        background: #07095a;
        color: #ffffff;
        border: 1.5px solid #07095a;
        box-shadow: 0 3px 10px rgba(7, 9, 90, 0.2);
    }
    .child-selector-pill.inactive {
        background: white;
        border: 1.5px solid #e2e8f0;
        color: #64748b;
    }
    .child-selector-pill.inactive:hover {
        background: #f8fafc;
        border-color: #07095a;
        color: #07095a;
        transform: translateY(-1px);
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

    <div style="background: white; border-radius: 16px; border: 1.5px solid #e2e8f0; padding: 18px 22px; box-shadow: 0 4px 16px rgba(7,9,90,0.04); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; border-left: 5px solid #cf0707;">
        <div>
            <h4 style="margin: 0 0 4px 0; font-size: 1.2rem; font-weight: 900; font-family: var(--font-heading); color: #07095a; letter-spacing: -0.01em;">
                Student Grades Access
            </h4>
            <p style="color: #64748b; margin: 0; font-size: 0.88rem;">Review your student's official academic record.</p>
        </div>

        @if($students->count() > 1)
            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                @foreach($students as $item)
                    <a href="{{ route('parent.grades.index', ['student_id' => $item->id]) }}" 
                       class="child-selector-pill {{ ($student && $student->id === $item->id) ? 'active' : 'inactive' }}">
                        <i data-lucide="user" style="width: 13px; height: 13px;"></i>
                        <span>{{ $item->full_name }}</span>
                    </a>
                @endforeach
            </div>
        @elseif($student)
            <div style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: #07095a; border-radius: 9999px; font-size: 0.82rem; font-weight: 800; color: #ffffff;">
                <i data-lucide="user" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span>{{ $student->full_name }}</span>
            </div>
        @endif
    </div>
</div>

<div style="background: white; border-radius: 20px; border: 1.5px solid #e2e8f0; border-top: 5px solid #cf0707; text-align: center; padding: 42px 28px; max-width: 600px; width: 100%; margin: 24px auto 0; box-shadow: 0 10px 30px rgba(7, 9, 90, 0.06);">
    <div style="width: 68px; height: 68px; border-radius: 50%; background: #fee2e2; color: #cf0707; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
        <i data-lucide="lock" style="width: 32px; height: 32px;"></i>
    </div>
    
    <h2 style="color: #07095a; margin: 0 0 10px 0; font-size: 1.45rem; font-weight: 900; font-family: var(--font-heading);">
        Academic Records Locked
    </h2>
    
    <p style="color: #475569; margin: 0 0 20px 0; line-height: 1.6; font-size: 0.92rem;">
        The academic records for <strong style="color: #07095a;">{{ $student->full_name }}</strong> are temporarily locked due to an <strong style="color: #cf0707;">unsettled financial balance</strong>. Institutional policy requires all term balances to be cleared before quarterly report cards can be released.
    </p>

    <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 14px; padding: 18px; margin-bottom: 24px;">
        <div style="font-size: 0.8rem; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em; color: #64748b; margin-bottom: 4px;">
            Outstanding Financial Balance
        </div>
        <div style="font-weight: 900; color: #cf0707; font-size: 1.6rem; font-family: var(--font-heading);">
            ₱ {{ number_format($outstandingBalance ?? 0, 2) }}
        </div>
        <p style="color: #64748b; font-size: 0.82rem; margin: 6px 0 0 0;">
            Visit the CCA Cashier Office or proceed to Billing Overview to settle your account.
        </p>
    </div>

    <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
        <a href="{{ route('parent.payments.index') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #07095a; color: #ffffff; padding: 10px 22px; border-radius: 9999px; font-size: 0.88rem; font-weight: 800; text-decoration: none; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2); transition: all 0.2s;">
            <i data-lucide="credit-card" style="width: 16px; height: 16px; color: #ffde1b;"></i>
            <span>View Billing & Settlement</span>
        </a>
        <a href="{{ route('parent.dashboard') }}" class="portal-back-btn">
            <span>Back to Dashboard</span>
        </a>
    </div>
</div>
@endsection
