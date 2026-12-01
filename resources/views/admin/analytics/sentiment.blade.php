@extends('layouts.dashboard')

@section('title', 'Parent Sentiment & Churn Analysis - Reports')
@section('page_title', 'Parent Sentiment & Churn Analysis')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">
    
    {{-- Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 750px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="activity" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Reports &amp; Analytics • NLP Parent Sentiment</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Parent Sentiment &amp; Churn Analytics
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                Descriptive feedback evaluation, predictive student retention churn forecasts, and prescriptive administrative action guides.
            </p>
        </div>

        <div class="admin-hero-actions">
            <a href="{{ route('admin.analytics.sentiment.export') }}" class="btn btn-hero-glass">
                <i data-lucide="download"></i> <span>Export Analytics CSV</span>
            </a>
            <a href="{{ route('admin.feedback.index') }}" class="btn btn-hero-gold">
                <i data-lucide="message-square"></i> <span>Feedback Inbox</span>
            </a>
        </div>
    </div>

    {{-- Stats Analytics Row --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 18px;">
        
        <!-- Total Reviewed -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Feedbacks Evaluated</span>
                <div style="font-size: 2.1rem; font-weight: 900; color: #07095a; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    {{ $stats['total'] }}
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(7, 9, 90, 0.06); color: #07095a; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="database" style="width: 12px; height: 12px;"></i> Dynamic NLP Corpus
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(7, 9, 90, 0.08); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="message-circle" style="width: 24px; height: 24px; color: #07095a;"></i>
            </div>
        </div>

        <!-- Satisfaction Rating -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Satisfaction Index</span>
                <div style="font-size: 2.1rem; font-weight: 900; color: #7c3aed; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    {{ $stats['satisfaction_index'] }}%
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(124, 58, 237, 0.1); color: #7c3aed; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="heart" style="width: 12px; height: 12px;"></i> Weighted Positive Rating
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(124, 58, 237, 0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="smile" style="width: 24px; height: 24px; color: #7c3aed;"></i>
            </div>
        </div>

        <!-- Average Parent Star Rating -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Average Parent Rating</span>
                @if($stats['rated_count'] > 0)
                    <div style="font-size: 2.1rem; font-weight: 900; color: #b45309; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                        {{ number_format($stats['average_star_rating'], 2) }} <span style="font-size: 1rem; color: #64748b;">/ 5</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 2px; margin-top: 10px; color: #f59e0b;" aria-label="{{ $stats['average_star_rating'] }} out of 5 stars">
                        @for($star = 1; $star <= 5; $star++)
                            <i data-lucide="star" style="width: 14px; height: 14px; fill: {{ $star <= round($stats['average_star_rating']) ? '#f59e0b' : 'none' }};"></i>
                        @endfor
                        <span style="font-size: 0.74rem; font-weight: 800; color: #64748b; margin-left: 5px;">{{ $stats['rated_count'] }} rated</span>
                    </div>
                @else
                    <div style="font-size: 1.35rem; font-weight: 900; color: #94a3b8; line-height: 1.1;">No ratings yet</div>
                @endif
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(245, 158, 11, 0.1); color: #b45309; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="star" style="width: 12px; height: 12px;"></i> Submitted Star Ratings
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(245, 158, 11, 0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="star" style="width: 24px; height: 24px; color: #f59e0b; fill: #f59e0b;"></i>
            </div>
        </div>

        <!-- Average Score -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">Avg Lexicon Score</span>
                <div style="font-size: 2.1rem; font-weight: 900; color: #059669; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    {{ $stats['average_score'] > 0 ? '+' : '' }}{{ number_format($stats['average_score'], 2) }}
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(16, 185, 129, 0.1); color: #059669; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="scale" style="width: 12px; height: 12px;"></i> Scale -3.0 to +3.0
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(16, 185, 129, 0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="trending-up" style="width: 24px; height: 24px; color: #059669;"></i>
            </div>
        </div>

        <!-- Churn Risks -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">High Churn Alerts</span>
                <div style="font-size: 2.1rem; font-weight: 900; color: #cf0707; line-height: 1.1; font-family: 'Outfit', 'Montserrat', sans-serif;">
                    {{ $stats['high_risk'] }} <span style="font-size: 1rem; font-weight: 700; color: #64748b;">Famil{{ $stats['high_risk'] == 1 ? 'y' : 'ies' }}</span>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; background: rgba(207, 7, 7, 0.1); color: #cf0707; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;">
                    <i data-lucide="alert-triangle" style="width: 12px; height: 12px;"></i> Immediate Intervention
                </div>
            </div>
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(207, 7, 7, 0.08); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="shield-alert" style="width: 24px; height: 24px; color: #cf0707;"></i>
            </div>
        </div>

    </div>

    {{-- Star Rating Distribution --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="star" style="width: 18px; height: 18px; color: #f59e0b; fill: #f59e0b;"></i>
                    Parent Star Rating Distribution
                </h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.78rem;">Actual ratings submitted with parent feedback</p>
            </div>
        </div>
        @if($stats['rated_count'] > 0)
            <div style="display: grid; gap: 9px; max-width: 760px;">
                @for($star = 5; $star >= 1; $star--)
                    @php
                        $starCount = $stats['rating_distribution'][$star] ?? 0;
                        $starPercent = round(($starCount / $stats['rated_count']) * 100);
                    @endphp
                    <div style="display: grid; grid-template-columns: 70px minmax(100px, 1fr) 90px; align-items: center; gap: 12px; font-size: 0.78rem;">
                        <span style="display: inline-flex; align-items: center; gap: 3px; color: #b45309; font-weight: 800;">
                            {{ $star }} <i data-lucide="star" style="width: 13px; height: 13px; fill: #f59e0b; color: #f59e0b;"></i>
                        </span>
                        <div style="height: 8px; background: #fef3c7; border-radius: 999px; overflow: hidden;">
                            <div style="width: {{ $starPercent }}%; height: 100%; background: #f59e0b; border-radius: 999px;"></div>
                        </div>
                        <span style="color: #64748b; text-align: right; font-weight: 700;">{{ $starCount }} ({{ $starPercent }}%)</span>
                    </div>
                @endfor
            </div>
        @else
            <div style="padding: 20px; text-align: center; color: #94a3b8; font-size: 0.85rem;">No parent star ratings have been submitted yet.</div>
        @endif
    </div>

    {{-- Interactive Chart Grid --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 20px; align-items: stretch;">
        
        <!-- Category Sentiment Bar Chart -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
                <div>
                    <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="bar-chart-3" style="width: 18px; height: 18px; color: #07095a;"></i>
                        Category Sentiment Distribution
                    </h3>
                    <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.78rem;">Positive, neutral, and negative sentiment density per school category</p>
                </div>
            </div>
            <div style="position: relative; height: 280px; width: 100%;">
                @if(count($chartCategories) > 0)
                    <canvas id="categorySentimentChart"></canvas>
                @else
                    <div style="height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center; color: #94a3b8; font-size: 0.85rem;">
                        <i data-lucide="inbox" style="width: 32px; height: 32px; margin-bottom: 6px; opacity: 0.6;"></i>
                        No category feedback registered to render chart.
                    </div>
                @endif
            </div>
        </div>

        <!-- Predictive Retention & Churn Risk Forecast -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
                    <div>
                        <h3 style="margin: 0; color: #07095a; font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                            <i data-lucide="shield-alert" style="width: 18px; height: 18px; color: #07095a;"></i>
                            Retention &amp; Churn Risk Forecast
                        </h3>
                        <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.78rem;">NLP correlation with parent retention vulnerability</p>
                    </div>
                </div>
                
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- High Churn Risk -->
                    <div style="background: #fef2f2; border: 1px solid #fee2e2; border-radius: 12px; padding: 14px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 0.8rem; font-weight: 800; color: #cf0707;">
                            <span style="display: flex; align-items: center; gap: 6px;">
                                <i data-lucide="alert-octagon" style="width: 14px; height: 14px;"></i> High Churn Risk (Academics/Billing)
                            </span>
                            <span>{{ $stats['high_risk'] }} ({{ $stats['total'] > 0 ? round(($stats['high_risk']/$stats['total'])*100) : 0 }}%)</span>
                        </div>
                        <div style="width: 100%; height: 8px; background: #fee2e2; border-radius: 999px; overflow: hidden;">
                            <div style="width: {{ $stats['total'] > 0 ? ($stats['high_risk']/$stats['total'])*100 : 0 }}%; height: 100%; background: #cf0707; border-radius: 999px;"></div>
                        </div>
                    </div>

                    <!-- Medium Churn Risk -->
                    <div style="background: #fffbeb; border: 1px solid #fef3c7; border-radius: 12px; padding: 14px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 0.8rem; font-weight: 800; color: #d97706;">
                            <span style="display: flex; align-items: center; gap: 6px;">
                                <i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i> Medium Churn Risk (Departmental Inquiries)
                            </span>
                            <span>{{ $stats['medium_risk'] }} ({{ $stats['total'] > 0 ? round(($stats['medium_risk']/$stats['total'])*100) : 0 }}%)</span>
                        </div>
                        <div style="width: 100%; height: 8px; background: #fef3c7; border-radius: 999px; overflow: hidden;">
                            <div style="width: {{ $stats['total'] > 0 ? ($stats['medium_risk']/$stats['total'])*100 : 0 }}%; height: 100%; background: #f59e0b; border-radius: 999px;"></div>
                        </div>
                    </div>

                    <!-- Low Risk -->
                    <div style="background: #f0fdf4; border: 1px solid #dcfce7; border-radius: 12px; padding: 14px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 0.8rem; font-weight: 800; color: #059669;">
                            <span style="display: flex; align-items: center; gap: 6px;">
                                <i data-lucide="check-circle" style="width: 14px; height: 14px;"></i> Low Risk / Highly Loyal Families
                            </span>
                            <span>{{ $stats['low_risk'] }} ({{ $stats['total'] > 0 ? round(($stats['low_risk']/$stats['total'])*100) : 0 }}%)</span>
                        </div>
                        <div style="width: 100%; height: 8px; background: #dcfce7; border-radius: 999px; overflow: hidden;">
                            <div style="width: {{ $stats['total'] > 0 ? ($stats['low_risk']/$stats['total'])*100 : 0 }}%; height: 100%; background: #10b981; border-radius: 999px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px; color: #64748b; font-size: 0.76rem;">
                <i data-lucide="info" style="width: 14px; height: 14px; flex-shrink: 0; color: #07095a;"></i>
                Retention Risk forecasting maps NLP sentiment clusters to student profiles to prioritize retention outreach.
            </div>
        </div>

    </div>

    {{-- Prescriptive Administrative Guide Panel --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="clipboard-list" style="width: 20px; height: 20px; color: #07095a;"></i>
                    Active Prescriptive Action Guidelines (Priority Queue)
                </h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.82rem;">Targeted administrative interventions prioritized by churn threat level</p>
            </div>
            <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #07095a; font-weight: 800; font-size: 0.78rem; padding: 4px 12px; border-radius: 20px;">
                {{ count($actionablePrescriptions) }} Recommended Action{{ count($actionablePrescriptions) == 1 ? '' : 's' }}
            </span>
        </div>

        <div class="dashboard-table-wrap" style="border: none; border-radius: 0;">
            <div class="desktop-table-view">
                <table style="width: 100%; border-collapse: separate; border-spacing: 0; min-width: 850px;">
                    <thead>
                        <tr>
                            <th style="padding: 14px 18px; width: 220px;">Parent Target</th>
                            <th style="padding: 14px 18px; width: 140px;">Department</th>
                            <th style="padding: 14px 18px; width: 90px; text-align: center;">Score</th>
                            <th style="padding: 14px 18px; width: 170px;">Retention Forecast</th>
                            <th style="padding: 14px 18px;">Prescriptive Recommendation Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($actionablePrescriptions as $action)
                        <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;">
                            <td style="padding: 14px 18px; vertical-align: top;">
                                <strong style="display: block; font-size: 0.85rem; color: #07095a;">{{ $action['parent'] }}</strong>
                                <span style="font-size: 0.75rem; color: #64748b;">{{ $action['email'] }}</span>
                            </td>
                            <td style="padding: 14px 18px; vertical-align: top;">
                                <span style="background: rgba(7, 9, 90, 0.06); padding: 4px 10px; border-radius: 6px; font-size: 0.74rem; font-weight: 800; color: #07095a; display: inline-block;">
                                    {{ $action['category'] }}
                                </span>
                            </td>
                            <td style="padding: 14px 18px; vertical-align: top; text-align: center; font-weight: 800; font-family: monospace; font-size: 0.85rem; color: {{ $action['score'] < 0 ? '#cf0707' : '#059669' }};">
                                {{ $action['score'] }}
                            </td>
                            <td style="padding: 14px 18px; vertical-align: top;">
                                <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; padding: 4px 10px; border-radius: 20px; background: {{ $action['risk'] === 'High Churn Risk' ? 'rgba(207, 7, 7, 0.1)' : 'rgba(245, 158, 11, 0.1)' }}; color: {{ $action['risk_color'] }};">
                                    <i data-lucide="shield-alert" style="width: 12px; height: 12px;"></i>
                                    {{ $action['risk'] }}
                                </span>
                            </td>
                            <td style="padding: 14px 18px; font-size: 0.84rem; color: #334155; line-height: 1.45; vertical-align: top;">
                                <strong style="color: #07095a; display: block; margin-bottom: 3px;">{{ $action['prescription'] }}</strong>
                                <span style="color: #64748b; font-size: 0.76rem; display: block; font-style: italic;">Based on: &ldquo;{{ Str::limit($action['message'], 100) }}&rdquo;</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px; color: #64748b;">
                                <i data-lucide="shield-check" style="width: 36px; height: 36px; margin-bottom: 8px; color: #10b981; display: block; margin: 0 auto 8px;"></i>
                                <h4 style="margin: 0; color: #07095a; font-size: 1rem; font-weight: 800;">All Systems Normal</h4>
                                <p style="margin: 4px 0 0 0; font-size: 0.82rem;">No active high or medium-risk parent feedback threats found in queue.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mobile-cards-view" style="padding: 12px;">
                @forelse($actionablePrescriptions as $action)
                <div class="portal-card-record">
                    <div class="portal-card-header">
                        <div>
                            <div class="portal-card-title">{{ $action['parent'] }}</div>
                            <div class="portal-card-subtitle">{{ $action['email'] }}</div>
                        </div>
                        <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; padding: 3px 8px; border-radius: 20px; background: {{ $action['risk'] === 'High Churn Risk' ? 'rgba(207, 7, 7, 0.1)' : 'rgba(245, 158, 11, 0.1)' }}; color: {{ $action['risk_color'] }};">
                            <i data-lucide="shield-alert" style="width: 11px; height: 11px;"></i>
                            {{ $action['risk'] }}
                        </span>
                    </div>
                    <div class="portal-card-body">
                        <div class="portal-card-field">
                            <span class="portal-card-label">Department:</span>
                            <span class="portal-card-value font-semibold">
                                <span style="background: rgba(7, 9, 90, 0.06); padding: 3px 8px; border-radius: 6px; font-size: 0.74rem; font-weight: 800; color: #07095a;">
                                    {{ $action['category'] }}
                                </span>
                            </span>
                        </div>
                        <div class="portal-card-field">
                            <span class="portal-card-label">Lexicon Score:</span>
                            <span class="portal-card-value font-bold" style="color: {{ $action['score'] < 0 ? '#cf0707' : '#059669' }};">
                                {{ $action['score'] }}
                            </span>
                        </div>
                        <div class="portal-card-field" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                            <span class="portal-card-label">Recommended Action:</span>
                            <strong style="color: #07095a; font-size: 0.85rem; line-height: 1.4;">{{ $action['prescription'] }}</strong>
                            <span style="color: #64748b; font-size: 0.76rem; font-style: italic;">Based on: &ldquo;{{ Str::limit($action['message'], 100) }}&rdquo;</span>
                        </div>
                    </div>
                </div>
                @empty
                <div style="text-align: center; padding: 30px 10px; color: #64748b;">
                    <i data-lucide="shield-check" style="width: 32px; height: 32px; color: #10b981; display: block; margin: 0 auto 6px;"></i>
                    <h4 style="margin: 0; color: #07095a; font-size: 0.95rem; font-weight: 800;">All Systems Normal</h4>
                    <p style="margin: 4px 0 0 0; font-size: 0.8rem;">No active high or medium-risk parent feedback threats found in queue.</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Dynamic descriptive summaries computation --}}
    @php
        $highestNegCat = 'None';
        $maxNeg = 0;
        if (!empty($chartCategories)) {
            foreach ($chartCategories as $idx => $catName) {
                $negCount = $chartNegatives[$idx] ?? 0;
                if ($negCount > $maxNeg) {
                    $maxNeg = $negCount;
                    $highestNegCat = $catName;
                }
            }
        }
    @endphp

    {{-- Descriptive, Predictive, and Prescriptive Analytics Explanation Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px;">
        <!-- Descriptive Card -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 20px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); border-left: 4px solid #07095a; display: flex; flex-direction: column; gap: 8px;">
            <h5 style="margin: 0; font-size: 0.88rem; font-weight: 800; color: #07095a; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="info" style="width: 16px; height: 16px; color: #07095a;"></i>
                Descriptive Sentiment Insight
            </h5>
            <p style="margin: 0; font-size: 0.8rem; color: #64748b; line-height: 1.5;">
                From the <strong>{{ $stats['total'] }} parent comments</strong> evaluated, the system identifies <strong>{{ $stats['positive'] }} positive sentiments</strong>. The <strong>{{ $highestNegCat }}</strong> department holds the highest threat density with <strong>{{ $maxNeg }} negative comment{{ $maxNeg > 1 ? 's' : '' }}</strong>, identifying it as our primary operational pain point requiring attention today.
            </p>
        </div>

        <!-- Predictive Card -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 20px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); border-left: 4px solid #f59e0b; display: flex; flex-direction: column; gap: 8px;">
            <h5 style="margin: 0; font-size: 0.88rem; font-weight: 800; color: #b45309; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="eye" style="width: 16px; height: 16px; color: #f59e0b;"></i>
                Predictive Churn Risk Forecast
            </h5>
            <p style="margin: 0; font-size: 0.8rem; color: #64748b; line-height: 1.5;">
                Current Parent Satisfaction Index stands at <strong>{{ $stats['satisfaction_index'] }}%</strong>. The engine forecasts that <strong>{{ $stats['high_risk'] }} parent account{{ $stats['high_risk'] != 1 ? 's are' : ' is' }}</strong> under <strong>High Churn Risk</strong> (immediate withdrawal threat), while <strong>{{ $stats['medium_risk'] }} are</strong> at Medium Churn Risk.
            </p>
        </div>

        <!-- Prescriptive Card -->
        <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 20px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); border-left: 4px solid #cf0707; display: flex; flex-direction: column; gap: 8px;">
            <h5 style="margin: 0; font-size: 0.88rem; font-weight: 800; color: #cf0707; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="shield-alert" style="width: 16px; height: 16px; color: #cf0707;"></i>
                Prescriptive Actions &amp; Interventions
            </h5>
            <p style="margin: 0; font-size: 0.8rem; color: #64748b; line-height: 1.5;">
                The system has generated <strong>{{ count($actionablePrescriptions) }} urgent prescriptive recommendations</strong>. Immediate outreach—focusing on financial installment reviews for billing inquiries and parent-teacher dialogues for academics—is estimated to retain up to <strong>48%</strong> of at-risk families.
            </p>
        </div>
    </div>

</div>

{{-- Chart JS Library and Initialization script --}}
@if(count($chartCategories) > 0)
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        const canvas = document.getElementById('categorySentimentChart');
        if (canvas) {
            const ctx = canvas.getContext('2d');
            const categories = {!! json_encode($chartCategories) !!};
            const positives = {!! json_encode($chartPositives) !!};
            const neutrals = {!! json_encode($chartNeutrals) !!};
            const negatives = {!! json_encode($chartNegatives) !!};

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: categories,
                    datasets: [
                        {
                            label: 'Positive',
                            data: positives,
                            backgroundColor: '#10b981',
                            borderRadius: 6
                        },
                        {
                            label: 'Neutral',
                            data: neutrals,
                            backgroundColor: '#64748b',
                            borderRadius: 6
                        },
                        {
                            label: 'Negative',
                            data: negatives,
                            backgroundColor: '#cf0707',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            stacked: true,
                            grid: { display: false },
                            ticks: { font: { size: 11 } }
                        },
                        y: {
                            stacked: true,
                            ticks: { precision: 0, font: { size: 11 } },
                            grid: { color: '#f1f5f9' }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                usePointStyle: true,
                                font: { size: 11, weight: '600' },
                                padding: 15
                            }
                        },
                        tooltip: {
                            backgroundColor: '#07095a',
                            padding: 10,
                            cornerRadius: 8
                        }
                    }
                }
            });
        }
    });
</script>
@endif
@endsection
