@extends('layouts.dashboard')

@section('title', 'Financial Summaries - Admin')
@section('page_title', 'Financial Summaries & Revenue Projections')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 750px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="banknote" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Reports &amp; Analytics • Ledger &amp; Collections</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Financial Summaries &amp; Revenue Projections
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                High-level institutional income tracking, payment method breakdowns, monthly revenue velocity, and receivables analysis.
            </p>
        </div>

        <div style="position: relative; z-index: 2; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('admin.payments.index') }}" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; padding: 11px 20px; font-weight: 800;">
                <i data-lucide="receipt" style="width: 17px; height: 17px;"></i> View Payment Ledger
            </a>
            <a href="{{ route('admin.billing.index') }}" class="btn btn-outline-gold" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; padding: 11px 18px; font-weight: 800;">
                <i data-lucide="credit-card" style="width: 16px; height: 16px;"></i> Billing Hub
            </a>
        </div>
    </div>

    {{-- Top Stats Row --}}
    @php
        $avgMonthly = count($revenueTrend) > 0 ? (array_sum($revenueTrend) / count($revenueTrend)) : 0;
    @endphp
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
        
        <!-- Total Gross Revenue -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Total Gross Inflow</span>
                <div style="font-size: 2.1rem; font-weight: 900; color: #059669; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    ₱{{ number_format($totalRevenue, 2) }}
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(16, 185, 129, 0.1); color: #059669; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="check-circle" style="width: 12px; height: 12px;"></i> Completed Collections
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(16, 185, 129, 0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="wallet" style="width: 24px; height: 24px; color: #059669;"></i>
            </div>
        </div>

        <!-- Pending Receivables -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Pending Receivables</span>
                <div style="font-size: 2.1rem; font-weight: 900; color: #d97706; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    ₱{{ number_format($pendingCollections, 2) }}
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(245, 158, 11, 0.12); color: #d97706; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="clock" style="width: 12px; height: 12px;"></i> {{ $pendingCount }} Unsettled Accounts
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(245, 158, 11, 0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="alert-circle" style="width: 24px; height: 24px; color: #d97706;"></i>
            </div>
        </div>

        <!-- 6-Month Average Velocity -->
        <div style="background: linear-gradient(135deg, #07095a 0%, #143a91 100%); border-radius: 16px; padding: 22px; box-shadow: 0 8px 24px rgba(7, 9, 90, 0.15); display: flex; justify-content: space-between; align-items: flex-start; color: white;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #ffde1b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Average Monthly Run-Rate</span>
                <div style="font-size: 2.1rem; font-weight: 900; color: #ffffff; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    ₱{{ number_format($avgMonthly, 2) }}
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(255, 222, 27, 0.18); color: #ffde1b; border: 1px solid rgba(255, 222, 27, 0.3); padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="trending-up" style="width: 12px; height: 12px;"></i> 6-Month Inflow Average
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.15); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="bar-chart-2" style="width: 24px; height: 24px; color: #ffde1b;"></i>
            </div>
        </div>

    </div>

    {{-- Charts Row --}}
    <div style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 20px; align-items: stretch;">
        
        <!-- Revenue Velocity Bar Chart -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
                <div>
                    <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="line-chart" style="width: 18px; height: 18px; color: #07095a;"></i>
                        Monthly Revenue Trend (Last 6 Months)
                    </h3>
                    <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.78rem;">Aggregated institutional cash and digital inflows per month</p>
                </div>
                <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #07095a; font-weight: 800; font-size: 0.72rem; padding: 3px 10px; border-radius: 20px;">
                    PHP (₱) Currency
                </span>
            </div>
            <div style="position: relative; height: 260px; width: 100%;">
                <canvas id="revenueTrendChart"></canvas>
            </div>
        </div>

        <!-- Payment Method Breakdown Doughnut -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
                <div>
                    <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="pie-chart" style="width: 18px; height: 18px; color: #07095a;"></i>
                        Payment Method Channels
                    </h3>
                    <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.78rem;">Settlement gateway distribution</p>
                </div>
            </div>
            
            <div style="position: relative; height: 180px; width: 100%; display: flex; justify-content: center; align-items: center;">
                @if(empty($revenueByMethod))
                    <div style="text-align: center; color: #94a3b8; font-size: 0.85rem;">
                        <i data-lucide="inbox" style="width: 32px; height: 32px; margin-bottom: 6px; display: block; margin: 0 auto 6px; opacity: 0.6;"></i>
                        No payment records registered yet.
                    </div>
                @else
                    <canvas id="methodChart"></canvas>
                @endif
            </div>

            @if(!empty($revenueByMethod))
            <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid #f1f5f9; display: flex; flex-direction: column; gap: 8px;">
                @foreach($revenueByMethod as $method => $amount)
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 10px; background: #f8fafc; border-radius: 8px; font-size: 0.8rem;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ stripos($method, 'cash') !== false ? '#059669' : (stripos($method, 'bank') !== false ? '#07095a' : '#d4af37') }};"></span>
                        <span style="font-weight: 700; color: #334155; text-transform: uppercase;">{{ str_replace('_', ' ', $method) }}</span>
                    </div>
                    <span style="font-weight: 800; color: #07095a;">₱{{ number_format($amount, 2) }}</span>
                </div>
                @endforeach
            </div>
            @endif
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
    const successColor = '#059669';
    const grayColor = '#cbd5e1';

    // 1. Revenue Trend Chart
    const trendData = @json($revenueTrend);
    const trendLabels = Object.keys(trendData).map(m => {
        const d = new Date(m + '-01');
        return isNaN(d.getTime()) ? m : d.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
    });

    const trendCanvas = document.getElementById('revenueTrendChart');
    if (trendCanvas) {
        new Chart(trendCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: trendLabels.length ? trendLabels : ['No Data'],
                datasets: [{
                    label: 'Revenue',
                    data: trendLabels.length ? Object.values(trendData) : [0],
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
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return ' Revenue: ₱' + Number(context.raw).toLocaleString('en-US', { minimumFractionDigits: 2 });
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + (value >= 1000 ? (value / 1000) + 'k' : value);
                            },
                            font: { size: 11 }
                        },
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

    // 2. Payment Method Chart
    const methodDataRaw = @json($revenueByMethod);
    const methodCanvas = document.getElementById('methodChart');
    if (methodCanvas && Object.keys(methodDataRaw).length > 0) {
        const methodLabels = Object.keys(methodDataRaw).map(l => l.toUpperCase().replace('_', ' '));
        const methodData = Object.values(methodDataRaw);

        const methodColors = methodLabels.map(l => {
            if (l.includes('CASH')) return successColor;
            if (l.includes('BANK')) return navyColor;
            if (l.includes('GCASH') || l.includes('PAYMAYA') || l.includes('ONLINE')) return goldColor;
            return grayColor;
        });

        new Chart(methodCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: methodLabels,
                datasets: [{
                    data: methodData,
                    backgroundColor: methodColors,
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#07095a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.label + ': ₱' + Number(context.raw).toLocaleString('en-US', { minimumFractionDigits: 2 });
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
@endsection
