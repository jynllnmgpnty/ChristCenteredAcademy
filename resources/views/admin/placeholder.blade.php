@extends('layouts.dashboard')

@section('title', $feature . ' - Admin')
@section('page_title', $feature)

@section('content')
<div style="display: flex; justify-content: center; align-items: center; min-height: 65vh; padding: 20px;">
    <div style="background: #ffffff; border-radius: 24px; border: 1.5px solid #e2e8f0; padding: clamp(32px, 5vw, 48px) clamp(24px, 4vw, 40px); text-align: center; max-width: 540px; width: 100%; box-shadow: 0 10px 30px rgba(7, 9, 90, 0.06); position: relative; overflow: hidden;">
        
        {{-- Gold Glow Accent on Top --}}
        <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #ffde1b, #d4af37, #143a91);"></div>

        {{-- Icon Container --}}
        <div style="width: 84px; height: 84px; background: linear-gradient(135deg, #07095a 0%, #143a91 100%); border-radius: 22px; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px auto; border: 2.5px solid #ffde1b; box-shadow: 0 8px 20px rgba(7, 9, 90, 0.25);">
            <i data-lucide="{{ $icon }}" style="width: 40px; height: 40px; color: #ffde1b;"></i>
        </div>

        <h2 style="font-family: 'Outfit', sans-serif; color: #07095a; margin: 0 0 10px 0; font-size: 1.6rem; font-weight: 900; letter-spacing: -0.02em;">
            {{ $feature }}
        </h2>
        
        <div style="display: inline-flex; align-items: center; gap: 6px; background: rgba(255, 222, 27, 0.18); color: #07095a; padding: 4px 14px; border-radius: 999px; font-size: 0.74rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 18px; border: 1px solid rgba(212, 175, 55, 0.5);">
            <i data-lucide="clock" style="width: 12px; height: 12px; color: #d4af37;"></i> Module in Preparation
        </div>

        <p style="color: #64748b; line-height: 1.6; margin: 0 0 28px 0; font-size: 0.92rem;">
            {{ $description }} <br><span style="font-size: 0.85rem; color: #94a3b8;">Our systems engineering team is provisioning the underlying configuration schema for this operational interface.</span>
        </p>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-navy" style="background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffffff; border: 1.5px solid #ffde1b; border-radius: 12px; padding: 12px 24px; font-weight: 800; font-size: 0.88rem; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; box-shadow: 0 4px 14px rgba(7, 9, 90, 0.25);">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Return to Admin Dashboard
        </a>
    </div>
</div>
@endsection
