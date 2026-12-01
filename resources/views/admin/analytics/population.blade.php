@extends('layouts.dashboard')

@section('title', 'Population & Attrition Analysis - Admin')
@section('page_title', 'Population & Attrition Analysis')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 750px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="users" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Reports &amp; Analytics • Student Demographics</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Population &amp; Attrition Analysis
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                Holistic view of student enrollment velocity, cohort grade distributions, and retention indices.
            </p>
        </div>

        <div style="position: relative; z-index: 2; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('admin.students.index') }}" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; padding: 11px 20px; font-weight: 800;">
                <i data-lucide="user-check" style="width: 17px; height: 17px;"></i> View Enrolled Students
            </a>
            <a href="{{ route('admin.analytics.room-expansion') }}" class="btn btn-outline-gold" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; padding: 11px 18px; font-weight: 800;">
                <i data-lucide="building-2" style="width: 16px; height: 16px;"></i> Space Optimization
            </a>
        </div>
    </div>

    {{-- Top Stats Grid --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
        
        <!-- Active Enrolled -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Total Active Population</span>
                <div style="font-size: 2.2rem; font-weight: 900; color: #07095a; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    {{ number_format($totalActive) }}
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(16, 185, 129, 0.1); color: #059669; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="trending-up" style="width: 12px; height: 12px;"></i> Currently Enrolled
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, rgba(7, 9, 90, 0.08), rgba(20, 58, 145, 0.14)); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="users" style="width: 24px; height: 24px; color: #07095a;"></i>
            </div>
        </div>

        <!-- Attrition / Dropped -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Total Dropped / Attrition</span>
                <div style="font-size: 2.2rem; font-weight: 900; color: #cf0707; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    {{ number_format($totalDropped) }}
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(207, 7, 7, 0.1); color: #cf0707; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="user-x" style="width: 12px; height: 12px;"></i> Inactive Accounts
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(207, 7, 7, 0.08); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="user-minus" style="width: 24px; height: 24px; color: #cf0707;"></i>
            </div>
        </div>

        <!-- Transferred Out -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Total Transferred Out</span>
                <div style="font-size: 2.2rem; font-weight: 900; color: #2563eb; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    {{ number_format($totalTransferred ?? 0) }}
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(37, 99, 235, 0.1); color: #2563eb; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="arrow-right-left" style="width: 12px; height: 12px;"></i> Transferred to Other Schools
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(37, 99, 235, 0.08); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="arrow-right-left" style="width: 24px; height: 24px; color: #2563eb;"></i>
            </div>
        </div>

        <!-- Retention Rate -->
        <div style="background: linear-gradient(135deg, #07095a 0%, #143a91 100%); border-radius: 16px; padding: 22px; box-shadow: 0 8px 24px rgba(7, 9, 90, 0.15); display: flex; justify-content: space-between; align-items: flex-start; color: white;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #ffde1b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Institutional Retention</span>
                <div style="font-size: 2.2rem; font-weight: 900; color: #ffffff; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    {{ $retentionRate }}%
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(255, 222, 27, 0.18); color: #ffde1b; border: 1px solid rgba(255, 222, 27, 0.3); padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="shield-check" style="width: 12px; height: 12px;"></i> Active Retention Ratio
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.15); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="percent" style="width: 24px; height: 24px; color: #ffde1b;"></i>
            </div>
        </div>

    </div>

    {{-- Charts Row 1 --}}
    <div style="display: grid; grid-template-columns: 1fr; gap: 20px;">
        
        <!-- Line Chart: Enrollment Trend -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
                <div>
                    <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="trending-up" style="width: 18px; height: 18px; color: #07095a;"></i>
                        Enrollment Velocity (Last 6 Months)
                    </h3>
                    <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.78rem;">Chronological progression of newly activated student enrollments</p>
                </div>
                <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #07095a; font-weight: 800; font-size: 0.72rem; padding: 3px 10px; border-radius: 20px;">
                    Monthly Cohorts
                </span>
            </div>
            <div style="position: relative; height: 240px; width: 100%;">
                <canvas id="trendChart"></canvas>
            </div>
        </div>

    </div>

    {{-- Charts Row 2: Population by Grade Level --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="layers" style="width: 18px; height: 18px; color: #07095a;"></i>
                    Active Population by Grade Level
                </h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.78rem;">Distribution of active pupils enrolled per educational stage &amp; year level</p>
            </div>
            <span style="background: rgba(7, 9, 90, 0.06); color: #07095a; font-weight: 800; font-size: 0.74rem; padding: 4px 12px; border-radius: 20px;">
                {{ count($gradeDistribution) }} Levels Represented
            </span>
        </div>
        <div style="position: relative; height: 260px; width: 100%;">
            <canvas id="gradeChart"></canvas>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    const navyColor = '#07095a';
    const navyHover = '#143a91';
    const goldColor = '#d4af37';
    const grayColor = '#cbd5e1';

    // 1. Trend Chart
    const trendData = @json($enrollmentTrend);
    const trendLabels = Object.keys(trendData).map(m => {
        const d = new Date(m + '-01');
        return isNaN(d.getTime()) ? m : d.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
    });

    const trendCanvas = document.getElementById('trendChart');
    if (trendCanvas) {
        const ctxTrend = trendCanvas.getContext('2d');
        const gradientFill = ctxTrend.createLinearGradient(0, 0, 0, 240);
        gradientFill.addColorStop(0, 'rgba(7, 9, 90, 0.22)');
        gradientFill.addColorStop(1, 'rgba(7, 9, 90, 0.01)');

        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: trendLabels.length ? trendLabels : ['No Data'],
                datasets: [{
                    label: 'New Enrollments',
                    data: trendLabels.length ? Object.values(trendData) : [0],
                    borderColor: navyColor,
                    borderWidth: 2.5,
                    backgroundColor: gradientFill,
                    tension: 0.35,
                    fill: true,
                    pointBackgroundColor: goldColor,
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#07095a',
                        titleFont: { weight: 'bold' },
                        padding: 10,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, font: { size: 11 } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { size: 11 } },
                        grid: { display: false }
                    }
                }
            }
        });
    }


    // 3. Grade Level Chart
    const gradeData = @json($gradeDistribution);
    const gradeCanvas = document.getElementById('gradeChart');
    if (gradeCanvas) {
        const rawLabels = Object.keys(gradeData);
        const values = Object.values(gradeData);

        new Chart(gradeCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: rawLabels.length ? rawLabels : ['No Grade Data'],
                datasets: [{
                    label: 'Active Students',
                    data: rawLabels.length ? values : [0],
                    backgroundColor: navyColor,
                    hoverBackgroundColor: navyHover,
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#07095a',
                        padding: 10,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, font: { size: 11 } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { size: 11 } },
                        grid: { display: false }
                    }
                }
            }
        });
    }
});
</script>
@endsection
