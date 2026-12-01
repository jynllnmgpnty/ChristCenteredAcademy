@extends('layouts.dashboard')

@section('title', 'Enrollment Tracking - Admin')
@section('page_title', 'Enrollment Tracking')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 750px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="trending-up" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Admissions Operations • Conversion Funnel</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Enrollment Pipeline Tracking
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                Real-time application funnel monitoring, conversion ratios, pending verification queue, and grade-level intake capacities.
            </p>
        </div>

        <div class="admin-hero-actions">
            <a href="{{ route('admin.students.create') }}" class="btn btn-hero-gold">
                <i data-lucide="user-plus"></i> <span>New Registration</span>
            </a>
        </div>
    </div>

    {{-- Top Funnel Stats Row --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
        <div style="background: #ffffff; border-radius: 16px; padding: 20px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 16px;">
            <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(7, 9, 90, 0.08); display: flex; align-items: center; justify-content: center; color: #07095a; flex-shrink: 0;">
                <i data-lucide="clipboard-list" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div style="font-size: 1.7rem; font-weight: 900; color: #07095a; line-height: 1.1;">{{ $totalRegistered }}</div>
                <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Total Applications</div>
            </div>
        </div>
        
        <div style="background: #ffffff; border-radius: 16px; padding: 20px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 16px;">
            <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(245, 159, 0, 0.12); display: flex; align-items: center; justify-content: center; color: #d97706; flex-shrink: 0;">
                <i data-lucide="clock" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div style="font-size: 1.7rem; font-weight: 900; color: #d97706; line-height: 1.1;">{{ $pending }}</div>
                <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Pending Verification</div>
            </div>
        </div>
        
        <div style="background: #ffffff; border-radius: 16px; padding: 20px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 16px;">
            <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(16, 185, 129, 0.12); display: flex; align-items: center; justify-content: center; color: #059669; flex-shrink: 0;">
                <i data-lucide="check-circle-2" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div style="font-size: 1.7rem; font-weight: 900; color: #059669; line-height: 1.1;">{{ $enrolled }}</div>
                <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Officially Enrolled</div>
            </div>
        </div>
        
        <div style="background: #ffffff; border-radius: 16px; padding: 20px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 16px;">
            <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(20, 58, 145, 0.1); display: flex; align-items: center; justify-content: center; color: #143a91; flex-shrink: 0;">
                <i data-lucide="percent" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div style="font-size: 1.7rem; font-weight: 900; color: #143a91; line-height: 1.1;">{{ $conversionRate }}%</div>
                <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Funnel Conversion</div>
            </div>
        </div>
    </div>

    {{-- Main Grid: Recent Pipeline + Breakdown --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 20px; align-items: start;">
        
        {{-- Recent Pipeline Table Card --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
            <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                <div>
                    <h3 style="margin: 0; color: #07095a; font-size: 1.15rem; font-weight: 800;">Recent Registrations</h3>
                    <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.82rem;">Latest applicants processed in the admissions intake</p>
                </div>
                <a href="{{ route('admin.students.index') }}" style="font-size: 0.8rem; color: #143a91; font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                    View All SIS <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                </a>
            </div>

            <div class="dashboard-table-wrap" style="border: none; border-radius: 0;">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                        <thead>
                            <tr>
                                <th style="padding: 14px 18px;">Student Name</th>
                                <th style="padding: 14px 18px;">Grade Level</th>
                                <th style="padding: 14px 18px;">Date Registered</th>
                                <th style="padding: 14px 18px; text-align: center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentEnrollments as $student)
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;">
                                <td style="padding: 14px 18px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.92rem;">
                                        <a href="{{ route('admin.students.show', $student) }}" style="color: inherit; text-decoration: none;">
                                            {{ $student->full_name }}
                                        </a>
                                    </div>
                                </td>
                                <td style="padding: 14px 18px; vertical-align: middle; font-size: 0.85rem; color: #334155; font-weight: 600;">
                                    {{ $student->grade_level }}
                                </td>
                                <td style="padding: 14px 18px; vertical-align: middle; font-size: 0.85rem; color: #64748b;">
                                    {{ $student->created_at->format('M d, Y') }}
                                </td>
                                <td style="padding: 14px 18px; vertical-align: middle; text-align: center;">
                                    @if($student->enrollment_status == 'enrolled')
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; padding: 4px 12px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase;">
                                            <i data-lucide="check" style="width: 11px; height: 11px;"></i> Enrolled
                                        </span>
                                    @elseif($student->enrollment_status == 'pending')
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #fffbeb; border: 1px solid #fde68a; color: #b45309; padding: 4px 12px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase;">
                                            <i data-lucide="clock" style="width: 11px; height: 11px;"></i> Pending
                                        </span>
                                    @else
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; padding: 4px 12px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase;">
                                            {{ $student->enrollment_status }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 40px 20px; color: #64748b;">No registrations found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mobile-cards-view" style="padding: 12px;">
                    @forelse($recentEnrollments as $student)
                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div>
                                <a href="{{ route('admin.students.show', $student) }}" class="portal-card-title" style="color: #07095a; text-decoration: none;">
                                    {{ $student->full_name }}
                                </a>
                                <div class="portal-card-subtitle">{{ $student->grade_level }}</div>
                            </div>
                            @if($student->enrollment_status == 'enrolled')
                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; padding: 3px 10px; border-radius: 999px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">
                                    <i data-lucide="check" style="width: 11px; height: 11px;"></i> Enrolled
                                </span>
                            @elseif($student->enrollment_status == 'pending')
                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #fffbeb; border: 1px solid #fde68a; color: #b45309; padding: 3px 10px; border-radius: 999px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">
                                    <i data-lucide="clock" style="width: 11px; height: 11px;"></i> Pending
                                </span>
                            @else
                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; padding: 3px 10px; border-radius: 999px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">
                                    {{ $student->enrollment_status }}
                                </span>
                            @endif
                        </div>
                        <div class="portal-card-body">
                            <div class="portal-card-field">
                                <span class="portal-card-label">Registered:</span>
                                <span class="portal-card-value">{{ $student->created_at->format('M d, Y') }}</span>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div style="text-align: center; padding: 30px 10px; color: #64748b;">No registrations found.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Breakdown by Grade Level Card --}}
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
            <div style="padding: 18px 22px; border-bottom: 1px solid #f1f5f9;">
                <h4 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800;">Intake by Grade Level</h4>
            </div>
            <div style="padding: 20px; display: flex; flex-direction: column; gap: 16px;">
                @foreach($gradeLevels as $gl)
                <div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                        <span style="font-weight: 800; font-size: 0.86rem; color: #07095a;">{{ $gl->grade_level }}</span>
                        <span style="font-size: 0.78rem; color: #64748b;"><strong style="color: #07095a;">{{ $gl->total }}</strong> total</span>
                    </div>
                    
                    {{-- Progress Bar --}}
                    <div style="height: 8px; background: #e2e8f0; border-radius: 999px; overflow: hidden; display: flex;">
                        @php 
                            $enrolledPct = $gl->total > 0 ? ($gl->enrolled_count / $gl->total) * 100 : 0;
                            $pendingPct = $gl->total > 0 ? ($gl->pending_count / $gl->total) * 100 : 0;
                        @endphp
                        <div style="height: 100%; width: {{ $enrolledPct }}%; background: #10b981;" title="{{ $gl->enrolled_count }} Enrolled"></div>
                        <div style="height: 100%; width: {{ $pendingPct }}%; background: #f59e0b;" title="{{ $gl->pending_count }} Pending"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-top: 4px; font-size: 0.72rem; font-weight: 700;">
                        <span style="color: #059669;">{{ $gl->enrolled_count }} Enrolled</span>
                        <span style="color: #d97706;">{{ $gl->pending_count }} Pending</span>
                    </div>
                </div>
                @endforeach
                
                @if($gradeLevels->isEmpty())
                    <div style="text-align: center; padding: 24px 0; color: #94a3b8; font-size: 0.85rem;">No grade level data available.</div>
                @endif
            </div>
        </div>

    </div>

</div>
@endsection
