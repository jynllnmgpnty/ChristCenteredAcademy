@extends('layouts.app')

@section('title', 'Official School Calendar - Christ Centered Academy of Lipa City Inc.')
@section('meta_description', 'View the official academic calendar, school holidays, exam schedules, and events for Christ Centered Academy of Lipa City Inc.')

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Home',
            'item' => route('home'),
        ],
        [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => 'Academic Calendar',
            'item' => route('calendar'),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<style>
    .calendar-page-hero {
        background: linear-gradient(135deg, #143a91 0%, #0d2866 100%);
        padding: 130px 20px 60px;
        color: #ffffff;
        text-align: center;
        position: relative;
        z-index: 1;
    }

    .calendar-page-hero h1 {
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: clamp(2.2rem, 4vw, 3.2rem);
        font-weight: 800;
        margin-bottom: 14px;
        color: #ffffff !important;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }

    .calendar-page-hero p {
        font-size: 1.15rem;
        color: #f1f5f9 !important;
        max-width: 650px;
        margin: 0 auto;
        font-weight: 500;
        line-height: 1.5;
    }

    .calendar-section {
        padding: 60px 0;
        background: #f8fafc;
        min-height: 600px;
    }

    .calendar-wrapper {
        max-width: 1100px;
        margin: 0 auto;
        padding: 0 20px;
    }

    .calendar-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .stat-box {
        background: #ffffff;
        border-radius: 14px;
        padding: 24px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        border: 1px solid #cbd5e1;
        text-align: center;
    }

    .stat-number {
        font-size: 2.2rem;
        font-weight: 800;
        font-family: 'Outfit', sans-serif;
        color: #143a91 !important;
        line-height: 1;
    }

    .stat-label {
        font-size: 0.88rem;
        color: #334155 !important;
        font-weight: 700;
        margin-top: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .calendar-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 32px;
        background: #ffffff;
        padding: 18px 24px;
        border-radius: 14px;
        border: 1px solid #cbd5e1;
        align-items: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    }

    .legend-title {
        font-weight: 800;
        color: #0f172a !important;
        margin-right: 10px;
        font-size: 1rem;
    }

    .event-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 800;
    }

    .badge-holiday { background: #fee2e2; color: #991b1b !important; border: 1px solid #fca5a5; }
    .badge-exam { background: #dbeafe; color: #1e40af !important; border: 1px solid #93c5fd; }
    .badge-inset { background: #fef3c7; color: #92400e !important; border: 1px solid #fde047; }
    .badge-wellness { background: #fdf2f8; color: #9d174d !important; border: 1px solid #fbcfe8; }
    .badge-event { background: #f1f5f9; color: #334155 !important; border: 1px solid #cbd5e1; }

    .month-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #cbd5e1;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        margin-bottom: 32px;
        overflow: hidden;
    }

    .month-header {
        background: #143a91;
        color: #ffffff !important;
        padding: 20px 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .month-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.45rem;
        font-weight: 800;
        color: #ffffff !important;
        margin: 0;
        letter-spacing: 0.02em;
    }

    .events-list {
        padding: 0;
        margin: 0;
        list-style: none;
    }

    .event-item {
        display: flex;
        align-items: center;
        padding: 20px 28px;
        border-bottom: 1px solid #e2e8f0;
        transition: background 0.2s ease;
    }

    .event-item:last-child {
        border-bottom: none;
    }

    .event-item:hover {
        background: #f8fafc;
    }

    .event-date-box {
        min-width: 160px;
        display: flex;
        flex-direction: column;
    }

    .event-date-text {
        font-weight: 800;
        font-size: 1.05rem;
        color: #0f172a !important;
    }

    .event-days-tag {
        font-size: 0.78rem;
        font-weight: 700;
        color: #143a91 !important;
        background: #e0e7ff;
        padding: 2px 8px;
        border-radius: 12px;
        display: inline-block;
        margin-top: 4px;
        width: fit-content;
    }

    .event-details {
        flex: 1;
        padding: 0 20px;
    }

    .event-name {
        font-size: 1.1rem;
        font-weight: 800;
        color: #0f172a !important;
        margin-bottom: 4px;
        line-height: 1.3;
    }

    .event-desc {
        font-size: 0.92rem;
        color: #475569 !important;
        margin: 0;
        line-height: 1.5;
    }

    .event-type-col {
        min-width: 130px;
        text-align: right;
    }

    @media (max-width: 768px) {
        .event-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }

        .event-type-col {
            text-align: left;
            min-width: auto;
        }

        .event-details {
            padding: 0;
        }
    }
</style>

<div class="calendar-page-hero">
    <div class="container">
        <div class="breadcrumb" style="justify-content: center; margin-bottom: 14px; font-size: 0.82rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; display: flex; align-items: center; gap: 8px;">
            <a href="{{ route('home') }}" style="color: #cbd5e1; text-decoration: none; transition: color 0.2s ease;">Home</a>
            <span class="separator" style="color: rgba(255, 255, 255, 0.4); font-weight: 600;">/</span>
            <a href="{{ route('announcements') }}" style="color: #cbd5e1; text-decoration: none; transition: color 0.2s ease;">Announcements</a>
            <span class="separator" style="color: rgba(255, 255, 255, 0.4); font-weight: 600;">/</span>
            <span class="current" style="color: #ffde1b; font-weight: 700;">School Calendar</span>
        </div>
        <h1>School Calendar SY 2026-2027</h1>
        <p style="font-style: italic; opacity: 0.95; font-size: 1rem; margin-bottom: 6px;">
            "And Jesus grew in wisdom and stature, and in favor with God and men." — Luke 2:52
        </p>
        <p style="font-size: 0.95rem; opacity: 0.85;">
            Official academic schedule, term examinations, co-curricular highlights, and DepEd declared holidays.
        </p>
        <div style="margin-top: 18px; display: flex; justify-content: center;">
            <a href="{{ route('announcements') }}" style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 255, 255, 0.12); color: #ffffff; padding: 8px 18px; border-radius: 999px; text-decoration: none; font-size: 0.88rem; font-weight: 700; border: 1px solid rgba(255, 255, 255, 0.25); backdrop-filter: blur(8px); transition: all 0.2s ease;" onmouseover="this.style.background='rgba(255, 222, 27, 0.2)'; this.style.borderColor='#ffde1b';" onmouseout="this.style.background='rgba(255, 255, 255, 0.12)'; this.style.borderColor='rgba(255, 255, 255, 0.25)';">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
                <span>Back to Announcements</span>
            </a>
        </div>
    </div>
</div>

<div class="calendar-section">
    <div class="calendar-wrapper">

        <!-- Stats Overview -->
        <div class="calendar-stats">
            <div class="stat-box" style="border-top: 4px solid #143a91;">
                <div class="stat-number">201</div>
                <div class="stat-label">Total School Days</div>
            </div>
            <div class="stat-box" style="border-top: 4px solid #ef4444;">
                <div class="stat-number">{{ $events->where('type', 'holiday')->count() }}</div>
                <div class="stat-label">Declared Holidays</div>
            </div>
            <div class="stat-box" style="border-top: 4px solid #2563eb;">
                <div class="stat-number">3 Terms</div>
                <div class="stat-label">Periodical Examination Blocks</div>
            </div>
            <div class="stat-box" style="border-top: 4px solid #f59e0b;">
                <div class="stat-number">{{ $events->whereIn('type', ['inset', 'wellness'])->count() }}</div>
                <div class="stat-label">INSET & Wellness Breaks</div>
            </div>
        </div>

        <!-- Legend -->
        <div class="calendar-legend">
            <span class="legend-title">Legend:</span>
            <span class="event-badge badge-holiday"><i data-lucide="x"></i> Declared Holiday / No Classes</span>
            <span class="event-badge badge-exam"><i data-lucide="file-text"></i> Term Examination</span>
            <span class="event-badge badge-inset"><i data-lucide="users"></i> INSET & Co-Curricular</span>
            <span class="event-badge badge-wellness"><i data-lucide="heart-pulse"></i> Wellness Break</span>
            <span class="event-badge badge-event"><i data-lucide="calendar"></i> School Activity</span>
        </div>

        @php
            $monthDaysMap = [
                'June 2026'      => ['days' => 16, 'term' => 'TERM 1'],
                'July 2026'      => ['days' => 23, 'term' => 'TERM 1'],
                'August 2026'    => ['days' => 19, 'term' => 'TERM 1'],
                'September 2026' => ['days' => 22, 'term' => 'TERM 1 & 2'],
                'October 2026'   => ['days' => 22, 'term' => 'TERM 2'],
                'November 2026'  => ['days' => 19, 'term' => 'TERM 2'],
                'December 2026'  => ['days' => 13, 'term' => 'TERM 2'],
                'January 2027'   => ['days' => 20, 'term' => 'TERM 3'],
                'February 2027'  => ['days' => 20, 'term' => 'TERM 3'],
                'March 2027'     => ['days' => 21, 'term' => 'TERM 3'],
                'April 2027'     => ['days' => 6,  'term' => 'TERM 3'],
            ];
        @endphp

        <!-- Monthly Event Breakdowns -->
        @forelse($groupedEvents as $month => $monthEvents)
            @php
                $meta = $monthDaysMap[$month] ?? null;
            @endphp
            <div class="month-card">
                <div class="month-header">
                    <div>
                        <h2 class="month-title">{{ $month }}</h2>
                        @if($meta)
                            <div style="font-size: 0.78rem; color: #ffde1b; font-weight: 700; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.05em;">
                                {{ $meta['term'] }} &bull; {{ $meta['days'] }} School Days
                            </div>
                        @endif
                    </div>
                    <span class="badge bg-white text-dark font-weight-bold" style="padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; color: #143a91 !important; font-weight: 800;">
                        {{ $monthEvents->count() }} Event{{ $monthEvents->count() > 1 ? 's' : '' }}
                    </span>
                </div>
                <ul class="events-list">
                    @foreach($monthEvents as $event)
                        <li class="event-item">
                            <div class="event-date-box">
                                <span class="event-date-text">{{ $event->formatted_date_range }}</span>
                                @if($event->school_days_count > 0)
                                    <span class="event-days-tag">{{ $event->school_days_count }} School Day{{ $event->school_days_count > 1 ? 's' : '' }}</span>
                                @endif
                            </div>

                            <div class="event-details">
                                <div class="event-name">{{ $event->title }}</div>
                                @if($event->description)
                                    <p class="event-desc">{{ $event->description }}</p>
                                @endif
                            </div>

                            <div class="event-type-col">
                                @if($event->type === 'holiday')
                                    <span class="event-badge badge-holiday"><i data-lucide="x"></i> Holiday</span>
                                @elseif($event->type === 'exam')
                                    <span class="event-badge badge-exam"><i data-lucide="file-text"></i> Term Exam</span>
                                @elseif($event->type === 'wellness')
                                    <span class="event-badge badge-wellness"><i data-lucide="heart-pulse"></i> Wellness</span>
                                @elseif($event->type === 'inset')
                                    <span class="event-badge badge-inset"><i data-lucide="users"></i> INSET/Prep</span>
                                @else
                                    <span class="event-badge badge-event"><i data-lucide="calendar"></i> Activity</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <div class="text-center py-5 bg-white rounded-3 border">
                <i data-lucide="calendar-x" style="width: 48px; height: 48px; color: #94a3b8;"></i>
                <h4 class="mt-3 text-muted">No Calendar Events Found</h4>
            </div>
        @endforelse

        <!-- Official Sign-off Card -->
        <div style="background: #ffffff; border-radius: 14px; border: 1px solid #cbd5e1; padding: 22px 28px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-top: 20px;">
            <div>
                <span style="font-size: 0.78rem; text-transform: uppercase; color: #64748b; font-weight: 700; letter-spacing: 0.05em; display: block;">Official Institutional Document</span>
                <span style="font-weight: 800; font-size: 1rem; color: #07095a;">Christ Centered Academy of Lipa City Inc.</span>
                <span style="display: block; font-size: 0.8rem; color: #475569;">Purok 1, Inosluban, Lipa City, Batangas</span>
            </div>
            <div style="text-align: right;">
                <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700; display: block;">Prepared By:</span>
                <strong style="color: #07095a; font-size: 0.95rem;">MA. VENUS P. ALEJANDRO, MCE, DEL, (h.c.)</strong>
                <span style="display: block; font-size: 0.8rem; color: #059669; font-weight: 700;">School Head</span>
            </div>
        </div>

    </div>
</div>
@endsection
