@extends('layouts.dashboard')

@section('title', 'Notifications Center - Christ-Centered Academy')
@section('page_title', 'Notifications Center')

@section('content')
<div class="notifications-center-container">
    {{-- Top Action & Summary Bar --}}
    <div class="notif-header-card">
        <div class="notif-header-info">
            <h2>System & Portal Notifications</h2>
            <p>Stay updated on real-time academic releases, billing reminders, document statuses, and institutional announcements.</p>
        </div>
        <div class="notif-header-actions">
            @if($unreadCount > 0)
                <button type="button" class="btn btn-outline-navy btn-sm" id="btnMarkAllRead" onclick="markAllNotificationsRead()">
                    <i data-lucide="check-check" style="width: 15px; height: 15px;"></i> Mark All as Read
                </button>
            @endif
            <button type="button" class="btn btn-outline-gray btn-sm" id="btnClearRead" onclick="clearReadNotifications()">
                <i data-lucide="trash-2" style="width: 15px; height: 15px;"></i> Clear Read
            </button>
        </div>
    </div>

    {{-- Category Statistics Badges --}}
    <div class="notif-stats-grid">
        <a href="{{ route('notifications.index', ['category' => 'all', 'status' => request('status', 'all')]) }}" class="stat-pill {{ ($currentFilter === 'all') ? 'active' : '' }}">
            <div class="stat-pill-icon" style="background: rgba(7, 9, 90, 0.1); color: #07095a;">
                <i data-lucide="bell" style="width: 16px; height: 16px;"></i>
            </div>
            <div class="stat-pill-text">
                <span class="stat-label">All Updates</span>
                <span class="stat-num">{{ $stats['total'] }}</span>
            </div>
        </a>

        <a href="{{ route('notifications.index', ['category' => 'academic', 'status' => request('status', 'all')]) }}" class="stat-pill {{ ($currentFilter === 'academic') ? 'active' : '' }}">
            <div class="stat-pill-icon" style="background: rgba(37, 99, 235, 0.1); color: #2563eb;">
                <i data-lucide="graduation-cap" style="width: 16px; height: 16px;"></i>
            </div>
            <div class="stat-pill-text">
                <span class="stat-label">Academics</span>
                <span class="stat-num">{{ $stats['academic'] }}</span>
            </div>
        </a>

        <a href="{{ route('notifications.index', ['category' => 'billing', 'status' => request('status', 'all')]) }}" class="stat-pill {{ ($currentFilter === 'billing') ? 'active' : '' }}">
            <div class="stat-pill-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                <i data-lucide="credit-card" style="width: 16px; height: 16px;"></i>
            </div>
            <div class="stat-pill-text">
                <span class="stat-label">Billing & Tuition</span>
                <span class="stat-num">{{ $stats['billing'] }}</span>
            </div>
        </a>

        <a href="{{ route('notifications.index', ['category' => 'document', 'status' => request('status', 'all')]) }}" class="stat-pill {{ ($currentFilter === 'document') ? 'active' : '' }}">
            <div class="stat-pill-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                <i data-lucide="file-text" style="width: 16px; height: 16px;"></i>
            </div>
            <div class="stat-pill-text">
                <span class="stat-label">Documents</span>
                <span class="stat-num">{{ $stats['document'] }}</span>
            </div>
        </a>

        <a href="{{ route('notifications.index', ['category' => 'announcement', 'status' => request('status', 'all')]) }}" class="stat-pill {{ ($currentFilter === 'announcement') ? 'active' : '' }}">
            <div class="stat-pill-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                <i data-lucide="megaphone" style="width: 16px; height: 16px;"></i>
            </div>
            <div class="stat-pill-text">
                <span class="stat-label">Announcements</span>
                <span class="stat-num">{{ $stats['announcement'] }}</span>
            </div>
        </a>
    </div>

    {{-- Filter Toolbar: Status tabs --}}
    <div class="notif-toolbar">
        <div class="status-tabs">
            <a href="{{ route('notifications.index', ['category' => $currentFilter, 'status' => 'all']) }}" class="tab-link {{ ($currentStatus === 'all') ? 'active' : '' }}">
                All Items ({{ count($notifications) }})
            </a>
            <a href="{{ route('notifications.index', ['category' => $currentFilter, 'status' => 'unread']) }}" class="tab-link {{ ($currentStatus === 'unread') ? 'active' : '' }}">
                Unread Only
                @if($unreadCount > 0)
                    <span class="badge-count">{{ $unreadCount }}</span>
                @endif
            </a>
            <a href="{{ route('notifications.index', ['category' => $currentFilter, 'status' => 'read']) }}" class="tab-link {{ ($currentStatus === 'read') ? 'active' : '' }}">
                Read History
            </a>
        </div>
    </div>

    {{-- Notifications List Stream --}}
    <div class="notif-stream-container">
        @forelse($notifications as $item)
            @php
                $isRead = !empty($item['is_read']);
                $accentColor = $item['accent_color'] ?? '#07095a';
                $iconName = $item['icon'] ?? 'bell';
            @endphp
            <div class="notif-card {{ $isRead ? 'read' : 'unread' }}" id="notif-card-{{ $item['id'] }}">
                {{-- Accent Left Indicator --}}
                <div class="notif-indicator" style="background: {{ $isRead ? 'transparent' : $accentColor }};"></div>

                {{-- Icon Badge --}}
                <div class="notif-icon-box" style="background: {{ $accentColor }}15; color: {{ $accentColor }}; border: 1px solid {{ $accentColor }}30;">
                    <i data-lucide="{{ $iconName }}" style="width: 20px; height: 20px;"></i>
                </div>

                {{-- Content Body --}}
                <div class="notif-content-wrap">
                    <div class="notif-meta-row">
                        <span class="notif-category-tag" style="background: {{ $accentColor }}15; color: {{ $accentColor }};">
                            {{ ucfirst($item['category'] ?? 'system') }}
                        </span>
                        <span class="notif-dot-sep">&bull;</span>
                        <span class="notif-sender">{{ $item['sender_name'] ?? 'CCA System' }}</span>
                        <span class="notif-dot-sep">&bull;</span>
                        <span class="notif-time" title="{{ $item['created_at'] }}">
                            <i data-lucide="clock" style="width: 12px; height: 12px; display: inline; vertical-align: middle;"></i>
                            {{ $item['time_ago'] ?? 'Recently' }}
                        </span>

                        @if(!$isRead)
                            <span class="unread-badge-pill" id="badge-{{ $item['id'] }}">NEW</span>
                        @endif
                    </div>

                    <h4 class="notif-title">{{ $item['title'] }}</h4>
                    <p class="notif-text">{{ $item['message'] }}</p>

                    <div class="notif-actions-row">
                        @if(!empty($item['action_url']))
                            <a href="{{ $item['action_url'] }}" class="notif-action-btn" onclick="markSingleRead('{{ $item['id'] }}')">
                                <span>View Details</span>
                                <i data-lucide="arrow-right" style="width: 13px; height: 13px;"></i>
                            </a>
                        @endif

                        <button type="button" class="btn-toggle-read" onclick="toggleSingleRead('{{ $item['id'] }}', this)">
                            <i data-lucide="{{ $isRead ? 'mail' : 'mail-open' }}" style="width: 13px; height: 13px;"></i>
                            <span>{{ $isRead ? 'Mark as unread' : 'Mark as read' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="empty-notif-state">
                <div class="empty-icon-wrap">
                    <i data-lucide="bell-off" style="width: 44px; height: 44px; color: var(--gray-400);"></i>
                </div>
                <h3>No Notifications Found</h3>
                <p>You have caught up with all updates in this category. New alerts, grades, and announcements will appear here.</p>
                @if($currentFilter !== 'all' || $currentStatus !== 'all')
                    <a href="{{ route('notifications.index') }}" class="btn btn-navy btn-sm" style="margin-top: 14px;">
                        View All Notifications
                    </a>
                @endif
            </div>
        @endforelse
    </div>
</div>

<style>
    .notifications-center-container {
        max-width: 1000px;
        margin: 0 auto;
    }

    .notif-header-card {
        background: white;
        border-radius: var(--radius-lg, 12px);
        border: 1px solid var(--gray-200);
        padding: 20px 24px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
    }

    .notif-header-info h2 {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--navy-dark, #07095a);
        margin: 0 0 4px 0;
    }

    .notif-header-info p {
        color: var(--gray-500, #64748b);
        font-size: 0.84rem;
        margin: 0;
    }

    .notif-header-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .notif-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }

    .stat-pill {
        background: white;
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-md, 10px);
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        color: inherit;
        transition: all 0.2s ease;
    }

    .stat-pill:hover {
        border-color: var(--gold-primary, #d4af37);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.04);
    }

    .stat-pill.active {
        border-color: var(--navy-dark, #07095a);
        background: #f8fafc;
        box-shadow: 0 2px 6px rgba(7, 9, 90, 0.08);
    }

    .stat-pill-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .stat-pill-text {
        display: flex;
        flex-direction: column;
    }

    .stat-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--gray-500, #64748b);
    }

    .stat-num {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--navy-dark, #07095a);
    }

    .notif-toolbar {
        background: white;
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-md, 10px);
        padding: 6px 12px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .status-tabs {
        display: flex;
        gap: 8px;
    }

    .tab-link {
        padding: 7px 14px;
        border-radius: 6px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--gray-600, #475569);
        text-decoration: none;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .tab-link:hover {
        background: #f1f5f9;
        color: var(--navy-dark, #07095a);
    }

    .tab-link.active {
        background: var(--navy-dark, #07095a);
        color: white;
    }

    .badge-count {
        background: #ef4444;
        color: white;
        font-size: 0.7rem;
        padding: 1px 6px;
        border-radius: 999px;
        font-weight: 700;
    }

    .notif-stream-container {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .notif-card {
        background: white;
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-md, 10px);
        padding: 18px 20px;
        display: flex;
        gap: 16px;
        position: relative;
        overflow: hidden;
        transition: all 0.2s ease;
    }

    .notif-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 14px rgba(0,0,0,0.04);
    }

    .notif-card.unread {
        background: #fcfdfe;
        border-left: 3px solid var(--navy-dark, #07095a);
    }

    .notif-card.read {
        opacity: 0.88;
    }

    .notif-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .notif-content-wrap {
        flex: 1;
        min-width: 0;
    }

    .notif-meta-row {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.74rem;
        color: var(--gray-500, #64748b);
        margin-bottom: 6px;
        flex-wrap: wrap;
    }

    .notif-category-tag {
        font-size: 0.7rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 4px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .notif-dot-sep {
        color: #cbd5e1;
    }

    .notif-sender {
        font-weight: 600;
        color: var(--gray-700, #334155);
    }

    .unread-badge-pill {
        background: #22c55e;
        color: white;
        font-size: 0.65rem;
        font-weight: 800;
        padding: 1px 6px;
        border-radius: 4px;
        letter-spacing: 0.5px;
    }

    .notif-title {
        font-size: 0.96rem;
        font-weight: 700;
        color: var(--navy-dark, #07095a);
        margin: 0 0 6px 0;
    }

    .notif-text {
        font-size: 0.85rem;
        color: var(--gray-600, #475569);
        line-height: 1.5;
        margin: 0 0 12px 0;
    }

    .notif-actions-row {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .notif-action-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--navy-dark, #07095a);
        background: rgba(7, 9, 90, 0.08);
        padding: 5px 12px;
        border-radius: 6px;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .notif-action-btn:hover {
        background: var(--navy-dark, #07095a);
        color: white;
    }

    .btn-toggle-read {
        background: none;
        border: none;
        font-size: 0.76rem;
        color: var(--gray-500, #64748b);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 8px;
        border-radius: 4px;
        transition: background 0.15s ease;
    }

    .btn-toggle-read:hover {
        background: #f1f5f9;
        color: var(--navy-dark, #07095a);
    }

    .empty-notif-state {
        background: white;
        border: 1px dashed var(--gray-300);
        border-radius: var(--radius-lg, 12px);
        padding: 60px 24px;
        text-align: center;
        margin: 20px 0;
    }

    .empty-icon-wrap {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px auto;
    }

    .empty-notif-state h3 {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--navy-dark, #07095a);
        margin-bottom: 6px;
    }

    .empty-notif-state p {
        color: var(--gray-500, #64748b);
        font-size: 0.85rem;
        max-width: 420px;
        margin: 0 auto;
    }

    @media (max-width: 768px) {
        .notif-header-card {
            flex-direction: column;
            align-items: flex-start;
            gap: 14px;
            padding: 16px;
        }

        .notif-header-actions {
            width: 100%;
            display: flex;
            gap: 8px;
        }

        .notif-header-actions .btn {
            flex: 1;
            justify-content: center;
            padding: 8px 12px;
            font-size: 0.8rem;
        }

        .notif-stats-grid {
            display: flex;
            overflow-x: auto;
            gap: 10px;
            padding-bottom: 6px;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }

        .notif-stats-grid::-webkit-scrollbar {
            display: none;
        }

        .stat-pill {
            flex: 0 0 auto;
            min-width: 145px;
            padding: 10px 12px;
        }

        .notif-toolbar {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            padding: 6px 8px;
        }

        .notif-toolbar::-webkit-scrollbar {
            display: none;
        }

        .status-tabs {
            white-space: nowrap;
            flex-wrap: nowrap;
        }

        .tab-link {
            padding: 6px 10px;
            font-size: 0.78rem;
        }

        .notif-card {
            padding: 14px 14px;
            gap: 12px;
        }

        .notif-title {
            font-size: 0.9rem;
        }

        .notif-text {
            font-size: 0.82rem;
            margin-bottom: 10px;
        }

        .notif-actions-row {
            flex-wrap: wrap;
            gap: 8px;
        }

        .notif-action-btn {
            padding: 6px 12px;
            font-size: 0.78rem;
        }
    }

    @media (max-width: 480px) {
        .notif-header-info h2 {
            font-size: 1.15rem;
        }

        .notif-header-info p {
            font-size: 0.8rem;
        }

        .notif-icon-box {
            width: 36px;
            height: 36px;
            border-radius: 8px;
        }

        .notif-icon-box i {
            width: 18px !important;
            height: 18px !important;
        }

        .notif-card {
            padding: 12px;
            gap: 10px;
        }

        .notif-action-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) {
            lucide.createIcons();
        }
    });

    const csrfToken = '{{ csrf_token() }}';

    async function toggleSingleRead(id, btn) {
        try {
            const res = await fetch(`/api/notifications/${id}/toggle-read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                }
            });
            const data = await res.json();
            if (data.success) {
                const card = document.getElementById(`notif-card-${id}`);
                const badge = document.getElementById(`badge-${id}`);
                if (data.is_read) {
                    card.classList.remove('unread');
                    card.classList.add('read');
                    if (badge) badge.style.display = 'none';
                    btn.innerHTML = '<i data-lucide="mail" style="width: 13px; height: 13px;"></i><span>Mark as unread</span>';
                } else {
                    card.classList.remove('read');
                    card.classList.add('unread');
                    if (badge) badge.style.display = 'inline-block';
                    btn.innerHTML = '<i data-lucide="mail-open" style="width: 13px; height: 13px;"></i><span>Mark as read</span>';
                }
                if (window.lucide) lucide.createIcons();
                updateTopbarBellCount(data.unread_count);
            }
        } catch (e) {
            console.error('Failed to toggle read state:', e);
        }
    }

    async function markSingleRead(id) {
        try {
            fetch(`/api/notifications/${id}/mark-read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                }
            });
        } catch (e) {
            console.error(e);
        }
    }

    async function markAllNotificationsRead() {
        if (!confirm('Mark all notifications as read?')) return;
        try {
            const res = await fetch('/api/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                }
            });
            const data = await res.json();
            if (data.success) {
                window.location.reload();
            }
        } catch (e) {
            console.error(e);
        }
    }

    async function clearReadNotifications() {
        if (!confirm('Clear all read notifications? This will delete them from your history.')) return;
        try {
            const res = await fetch('/api/notifications/clear-read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                }
            });
            const data = await res.json();
            if (data.success) {
                window.location.reload();
            }
        } catch (e) {
            console.error(e);
        }
    }

    function updateTopbarBellCount(count) {
        const topbarBadge = document.getElementById('topbar-notif-badge');
        if (topbarBadge) {
            if (count > 0) {
                topbarBadge.textContent = count > 99 ? '99+' : count;
                topbarBadge.style.display = 'inline-flex';
            } else {
                topbarBadge.style.display = 'none';
            }
        }
    }
</script>
@endsection
