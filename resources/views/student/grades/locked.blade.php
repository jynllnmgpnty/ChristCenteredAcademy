@extends('layouts.dashboard')

@section('title', 'Grades Locked - SIS')
@section('page_title', 'Academic Record')

@section('content')
<div class="card" style="text-align: center; padding: var(--space-xl) var(--space-lg); max-width: 560px; width: 100%; margin: 0 auto; border-top: 4px solid var(--warning);">
    <div style="font-size: 2.5rem; margin-bottom: var(--space-sm);">🔒</div>
    <h2 style="color: var(--navy-dark); margin-bottom: var(--space-sm); font-size: clamp(1.2rem, 2.5vw, 1.6rem);">Academic Records Locked</h2>
    
    <p style="color: var(--gray-600); margin-bottom: var(--space-md); line-height: 1.5; font-size: 0.9rem;">
        Your account has an <strong>unsettled financial balance</strong>. 
        All outstanding balances must be cleared before academic records can be viewed.
    </p>

    <div style="background: var(--off-white); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-md);">
        <p style="font-weight: 600; margin-bottom: 4px; color: var(--error); font-size: 0.95rem;">Outstanding Balance: ₱ {{ number_format($outstandingBalance ?? 0, 2) }}</p>
        <p style="color: var(--gray-500); font-size: 0.82rem; margin: 0;">Visit the Finance Office or email ccalipainc@gmail.com / call (043) 404-9927.</p>
    </div>

    <div style="display: flex; gap: var(--space-sm); justify-content: center; flex-wrap: wrap;">
        <a href="{{ route('student.dashboard') }}" class="btn btn-navy btn-sm">Back to Dashboard</a>
    </div>
</div>
@endsection
