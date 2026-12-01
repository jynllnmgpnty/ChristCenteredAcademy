@extends('layouts.dashboard')

@section('title', 'Content Management (CMS)')
@section('page_title', 'Content Management (CMS)')

@section('content')
<style>
    /* ─── CCA CMS BRANDED THEME STYLES ─── */
    :root {
        --cms-navy: #07095a;
        --cms-navy-dark: #030443;
        --cms-navy-light: #143a91;
        --cms-gold: #ffde1b;
        --cms-gold-hover: #eab308;
        --cms-red: #cf0707;
        --cms-bg: #f8fafc;
        --cms-surface: #ffffff;
        --cms-border: #e2e8f0;
        --cms-text-primary: #0f172a;
        --cms-text-muted: #64748b;
    }

    .cms-container {
        font-family: inherit;
        color: var(--cms-text-primary);
    }

    /* Header Description & Search */
    .cms-header-desc {
        color: var(--cms-text-muted);
        font-size: 0.9rem;
        margin-bottom: 18px;
        line-height: 1.5;
    }

    .cms-top-toolbar {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .cms-search-box {
        position: relative;
        flex: 1;
        min-width: 280px;
    }

    .cms-search-input {
        width: 100%;
        padding: 10px 14px 10px 42px;
        border-radius: 9999px;
        border: 1.5px solid var(--cms-border);
        background: #ffffff;
        font-size: 0.88rem;
        color: var(--cms-navy);
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        box-sizing: border-box;
    }

    .cms-search-input:focus {
        outline: none;
        border-color: var(--cms-navy-light);
        box-shadow: 0 0 0 4px rgba(20, 58, 145, 0.12);
        background: #ffffff;
    }

    .cms-search-icon {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--cms-text-muted);
        pointer-events: none;
        width: 16px;
        height: 16px;
    }

    .cms-btn-flush {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 18px;
        border-radius: 9999px;
        font-size: 0.84rem;
        font-weight: 700;
        border: 1.5px solid var(--cms-red);
        background: #ffffff;
        color: var(--cms-red);
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .cms-btn-flush:hover {
        background: var(--cms-red);
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(207, 7, 7, 0.25);
    }

    /* Tabs Navigation */
    .cms-tabs-bar {
        display: flex;
        gap: 6px;
        background: #ffffff;
        border: 1.5px solid var(--cms-border);
        border-radius: 12px;
        padding: 6px;
        margin-bottom: 24px;
        overflow-x: auto;
        white-space: nowrap;
        -webkit-overflow-scrolling: touch;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }

    .cms-tab-item {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--cms-text-muted);
        text-decoration: none;
        transition: all 0.2s ease;
        border: 1px solid transparent;
        flex-shrink: 0;
    }

    .cms-tab-item:hover {
        color: var(--cms-navy);
        background: #f1f5f9;
    }

    .cms-tab-item.active {
        background: var(--cms-navy);
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.2);
    }

    .cms-tab-badge {
        font-size: 0.72rem;
        font-weight: 800;
        padding: 2px 6px;
        border-radius: 9999px;
        background: #e2e8f0;
        color: var(--cms-navy);
    }

    .cms-tab-item.active .cms-tab-badge {
        background: var(--cms-gold);
        color: var(--cms-navy-dark);
    }

    /* 2-Column Responsive Workspace */
    .cms-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(480px, 1.45fr);
        gap: 24px;
        align-items: start;
        margin-bottom: 40px;
    }

    @media (max-width: 1240px) {
        .cms-workspace {
            grid-template-columns: 1fr;
        }
    }

    /* Cards in Field List */
    .cms-field-card {
        background: #ffffff;
        border: 1.5px solid var(--cms-border);
        border-radius: 14px;
        padding: 18px 20px;
        margin-bottom: 16px;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }

    .cms-field-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.05);
    }

    .cms-field-card.is-modified {
        border-color: #f59e0b;
        background: #fffdfa;
    }

    .cms-field-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 6px;
    }

    .cms-field-title-group {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .cms-field-label {
        font-size: 0.92rem;
        font-weight: 800;
        color: var(--cms-navy);
        line-height: 1.3;
        margin: 0;
    }

    .cms-field-key {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.74rem;
        color: var(--cms-text-muted);
        letter-spacing: 0.02em;
    }

    .cms-char-badge {
        font-size: 0.73rem;
        font-weight: 700;
        font-family: ui-monospace, SFMono-Regular, monospace;
        color: var(--cms-text-muted);
        background: #f1f5f9;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .cms-char-badge.near-limit {
        color: #d97706;
        background: #fef3c7;
        border-color: #fde68a;
    }

    .cms-input-control {
        width: 100%;
        border: 1.5px solid var(--cms-border);
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 0.88rem;
        color: var(--cms-text-primary);
        background: #fbfcfe;
        transition: all 0.2s ease;
        box-sizing: border-box;
        margin-top: 8px;
        margin-bottom: 12px;
        font-family: inherit;
    }

    .cms-input-control:focus {
        outline: none;
        border-color: var(--cms-navy-light);
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(20, 58, 145, 0.1);
    }

    textarea.cms-input-control {
        resize: vertical;
        min-height: 90px;
        line-height: 1.55;
    }

    /* Card Bottom Bar (Actions & Status) */
    .cms-field-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding-top: 6px;
        border-top: 1px solid #f1f5f9;
    }

    .cms-field-actions-left {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .btn-card-save {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 12px;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        background: var(--cms-navy);
        color: #ffffff;
        border: 1px solid var(--cms-navy);
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-card-save:hover {
        background: var(--cms-navy-light);
        border-color: var(--cms-navy-light);
    }

    .btn-card-save:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .btn-card-reset {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 600;
        background: #ffffff;
        color: var(--cms-text-muted);
        border: 1px solid var(--cms-border);
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-card-reset:hover {
        background: #f1f5f9;
        color: var(--cms-navy);
        border-color: #cbd5e1;
    }

    .cms-field-meta-right {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .cms-type-badge {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 2px 7px;
        border-radius: 4px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }

    .cms-status-badge {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .cms-status-badge.status-clean {
        background: #f1f5f9;
        color: #64748b;
    }

    .cms-status-badge.status-dirty {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
    }

    .cms-status-badge.status-dirty .status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #d97706;
        display: inline-block;
        animation: pulseDot 1.5s infinite;
    }

    .cms-status-badge.status-saved {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    @keyframes pulseDot {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(1.3); }
    }

    /* Fix sticky context: Ensure ancestor layout does not cancel position: sticky */
    .page-content {
        overflow-x: clip !important;
        overflow-y: visible !important;
    }

    /* Right Column: Live Sticky Preview Pane */
    .cms-preview-wrapper {
        position: -webkit-sticky !important;
        position: sticky !important;
        top: 84px !important;
        z-index: 25 !important;
        align-self: start !important;
        height: fit-content;
    }

    .cms-preview-card {
        background: #ffffff;
        border: 1.5px solid var(--cms-border);
        border-radius: 18px;
        padding: 16px 18px;
        box-shadow: 0 6px 24px rgba(7, 9, 90, 0.08);
        display: flex;
        flex-direction: column;
        height: calc(100vh - 108px);
        max-height: calc(100vh - 108px);
        transition: all 0.3s ease;
    }

    /* Fullscreen / Expanded Mode (Preserves sidebar navigation) */
    .cms-preview-card.is-fullscreen {
        position: fixed !important;
        top: 68px !important;
        left: 230px !important;
        right: 0 !important;
        bottom: 0 !important;
        width: calc(100vw - 230px) !important;
        height: calc(100vh - 68px) !important;
        max-height: calc(100vh - 68px) !important;
        z-index: 95 !important;
        border-radius: 0 !important;
        padding: 14px 20px !important;
        background: #050730 !important;
        box-shadow: none !important;
        border: none !important;
        transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1), width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    html.sidebar-collapsed .cms-preview-card.is-fullscreen {
        left: 70px !important;
        width: calc(100vw - 70px) !important;
    }
    @media (max-width: 992px) {
        .cms-preview-card.is-fullscreen {
            left: 0 !important;
            width: 100vw !important;
            top: 68px !important;
            height: calc(100vh - 68px) !important;
        }
    }
    .cms-preview-card.is-fullscreen .cms-preview-header {
        border-bottom-color: rgba(255, 255, 255, 0.15);
    }
    .cms-preview-card.is-fullscreen .cms-preview-title {
        color: #ffffff;
    }
    .cms-preview-card.is-fullscreen .stage {
        height: auto !important;
        max-height: none !important;
        flex: 1 !important;
        background: #0b1120 !important;
    }

    /* Preview Top Header */
    .cms-preview-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
        padding-bottom: 12px;
        border-bottom: 1.5px solid #f1f5f9;
        flex-wrap: wrap;
    }

    .cms-preview-title-group {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .cms-preview-title {
        font-size: 0.92rem;
        font-weight: 800;
        color: var(--cms-navy);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* Device Selector Segmented Control */
    .cms-device-switcher {
        display: inline-flex;
        align-items: center;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        gap: 2px;
    }

    .btn-device-tab {
        border: none;
        background: transparent;
        color: #64748b;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 5px 10px;
        border-radius: 7px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.2s ease;
    }

    .btn-device-tab:hover {
        color: var(--cms-navy);
    }

    .btn-device-tab.active {
        background: #ffffff;
        color: var(--cms-navy);
        box-shadow: 0 1px 4px rgba(0,0,0,0.1);
        font-weight: 800;
    }

    /* Preview Header Action Buttons */
    .cms-preview-actions-bar {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .btn-preview-tool {
        background: #ffffff;
        border: 1px solid var(--cms-border);
        color: var(--cms-navy-light);
        font-size: 0.76rem;
        font-weight: 700;
        padding: 5px 9px;
        border-radius: 8px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .btn-preview-tool:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: var(--cms-navy);
    }

    /* Editing Context Target Bar */
    .cms-preview-target-bar {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 6px 12px;
        font-size: 0.76rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
        gap: 8px;
    }

    .target-bar-left {
        display: flex;
        align-items: center;
        gap: 6px;
        color: var(--cms-text-muted);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .target-bar-left strong {
        color: var(--cms-navy);
    }

    .target-bar-size-badge {
        font-family: ui-monospace, monospace;
        font-size: 0.72rem;
        font-weight: 700;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        padding: 2px 8px;
        border-radius: 6px;
        color: #475569;
        white-space: nowrap;
    }

    /* ---- THE IMPORTANT PART (Directly from demo) ---- */
    .stage {
        width: 100%;
        flex: 1;
        min-height: 0;
        overflow: hidden;               /* clips the scaled iframe */
        position: relative;
        background: #cfd5e6;
        border-radius: 10px;
        transition: height .2s ease;
    }
    .holder {
        margin: 0 auto;
        overflow: hidden;
        background: #fff;
        position: relative;
    }
    #cmsPreviewIframe,
    .cms-preview-iframe {
        border: 0 !important;
        display: block !important;
        max-width: none !important;
        min-width: 0 !important;
        transform-origin: top left !important;     /* scale from the top-left corner */
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    /* ---------------------------- */

    /* Sticky Bottom Action Bar */
    .cms-sticky-savebar {
        position: sticky;
        bottom: 0;
        background: #ffffff;
        border-top: 2px solid var(--cms-border);
        padding: 14px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin: 24px calc(-1 * clamp(16px, 2vw, 32px)) calc(-1 * clamp(16px, 2vw, 32px));
        box-shadow: 0 -4px 16px rgba(7, 9, 90, 0.08);
        z-index: 50;
        flex-wrap: wrap;
    }

    .cms-savebar-info {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
        color: var(--cms-text-muted);
    }

    .cms-savebar-info strong {
        color: var(--cms-navy);
    }

    .cms-unsaved-flag {
        display: none;
        background: #f59e0b;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 9999px;
        letter-spacing: 0.02em;
    }

    .cms-savebar-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .btn-preview-public {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 0.84rem;
        font-weight: 700;
        border: 1.5px solid var(--cms-navy-light);
        background: #ffffff;
        color: var(--cms-navy-light);
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .btn-preview-public:hover {
        background: #f0f4fd;
        border-color: var(--cms-navy);
        color: var(--cms-navy);
    }

    .btn-save-all {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 20px;
        border-radius: 8px;
        font-size: 0.86rem;
        font-weight: 800;
        background: var(--cms-navy);
        color: #ffffff;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.25);
    }

    .btn-save-all:hover {
        background: var(--cms-navy-light);
        transform: translateY(-1px);
    }

    /* Floating Toast */
    #cmsToast {
        position: fixed;
        bottom: 84px;
        right: 24px;
        background: var(--cms-navy-dark);
        color: #ffffff;
        padding: 12px 18px;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 700;
        box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 1000;
        opacity: 0;
        pointer-events: none;
        transform: translateY(12px);
        transition: all 0.25s ease;
        border-left: 4px solid var(--cms-gold);
    }

    #cmsToast.show {
        opacity: 1;
        pointer-events: auto;
        transform: translateY(0);
    }

    /* Mobile Responsive Details */
    @media (max-width: 640px) {
        .cms-top-toolbar {
            flex-direction: column;
            align-items: stretch;
        }

        .cms-btn-flush {
            width: 100%;
            justify-content: center;
        }

        .cms-field-card {
            padding: 14px;
        }

        .cms-sticky-savebar {
            flex-direction: column;
            align-items: stretch;
        }

        .cms-savebar-actions {
            flex-direction: column;
            width: 100%;
        }

        .btn-preview-public, .btn-save-all {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="cms-container">
    {{-- Header Intro --}}
    <p class="cms-header-desc">
        Edit the text, banners, and descriptions shown on the public pages of the website. Changes apply as soon as you save.
    </p>

    {{-- Top Toolbar --}}
    <div class="cms-top-toolbar">
        <div class="cms-search-box">
            <i data-lucide="search" class="cms-search-icon"></i>
            <input type="text" id="cmsFieldSearch" class="cms-search-input" placeholder="Search fields by title, label, or key...">
        </div>

        <form method="POST" action="{{ route('admin.cms.clearCache') }}" id="flushCacheForm" style="margin: 0;">
            @csrf
            <button type="submit" class="cms-btn-flush" id="btnFlushCache">
                <i data-lucide="refresh-cw" style="width:14px;height:14px;"></i> Flush CMS cache
            </button>
        </form>
    </div>

    {{-- Page Tabs Bar --}}
    @php
        $tabs = [
            'general'       => ['label' => 'General / Site Info', 'icon' => 'settings'],
            'home'          => ['label' => 'Home Page',           'icon' => 'home'],
            'about'         => ['label' => 'About Page',          'icon' => 'info'],
            'programs'      => ['label' => 'Programs Page',       'icon' => 'book-open'],
            'admissions'    => ['label' => 'Admissions Page',     'icon' => 'user-plus'],
            'contact'       => ['label' => 'Contact Page',        'icon' => 'phone'],
            'announcements' => ['label' => 'Announcements Page',  'icon' => 'megaphone'],
        ];

        $previewRouteMap = [
            'general'       => route('home', ['cms_preview' => 1]),
            'home'          => route('home', ['cms_preview' => 1]),
            'about'         => route('about', ['cms_preview' => 1]),
            'programs'      => route('programs', ['cms_preview' => 1]),
            'admissions'    => route('admissions', ['cms_preview' => 1]),
            'contact'       => route('contact', ['cms_preview' => 1]),
            'announcements' => route('announcements', ['cms_preview' => 1]),
        ];
        $previewUrl = $previewRouteMap[$activePage] ?? route('home', ['cms_preview' => 1]);
        $publicUrl = str_replace('?cms_preview=1', '', $previewUrl);
    @endphp

    <div class="cms-tabs-bar">
        @foreach($tabs as $pageKey => $tab)
        <a href="{{ route('admin.cms.index', ['page' => $pageKey]) }}"
           class="cms-tab-item {{ $activePage === $pageKey ? 'active' : '' }}">
            <i data-lucide="{{ $tab['icon'] }}" style="width:15px;height:15px;"></i>
            <span>{{ $tab['label'] }}</span>
            <span class="cms-tab-badge">{{ $pageCounts[$pageKey] ?? 0 }}</span>
        </a>
        @endforeach
    </div>

    {{-- Main Workspace Form --}}
    <form id="cmsForm" method="POST" action="{{ route('admin.cms.update', ['page' => $activePage]) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="cms-workspace">
            {{-- Left Column: Field Cards --}}
            <div id="fieldsContainer">
                @forelse($items as $item)
                    @php
                        $defaultValue = $defaults[$item->key] ?? $item->value;
                        $isClean = (string)$item->value === (string)$defaultValue;
                        
                        // Target character length for counter
                        $charLimit = 150;
                        if ($item->type === 'textarea') {
                            $charLimit = 400;
                        } elseif (str_contains($item->key, 'badge') || str_contains($item->key, 'tag')) {
                            $charLimit = 60;
                        } elseif (str_contains($item->key, 'title') || str_contains($item->key, 'heading')) {
                            $charLimit = 120;
                        } elseif (str_contains($item->key, 'btn') || str_contains($item->key, 'phone')) {
                            $charLimit = 40;
                        }
                    @endphp

                    <div class="cms-field-card"
                         id="card_{{ $item->id }}"
                         data-field-id="{{ $item->id }}"
                         data-key="{{ $item->key }}"
                         data-label="{{ strtolower($item->label) }}"
                         data-default="{{ $defaultValue }}">

                        <div class="cms-field-top">
                            <div class="cms-field-title-group">
                                <label class="cms-field-label" for="field_{{ $item->id }}">
                                    {{ $item->label }}
                                </label>
                                <span class="cms-field-key">key: {{ $item->key }}</span>
                            </div>

                            @if(in_array($item->type, ['text', 'textarea', 'url']))
                            <span class="cms-char-badge" id="counter_field_{{ $item->id }}">
                                {{ mb_strlen($item->value ?? '') }} / {{ $charLimit }}
                            </span>
                            @endif
                        </div>

                        {{-- Input Control Based on Type --}}
                        @if($item->type === 'textarea')
                            <textarea
                                id="field_{{ $item->id }}"
                                name="content[{{ $item->key }}]"
                                class="cms-input-control cms-field-input"
                                rows="3"
                                data-key="{{ $item->key }}"
                                data-limit="{{ $charLimit }}"
                                data-counter-id="counter_field_{{ $item->id }}"
                                data-initial-value="{{ $item->value }}"
                            >{{ old('content.' . $item->key, $item->value) }}</textarea>
                        @elseif($item->type === 'url')
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input
                                    type="url"
                                    id="field_{{ $item->id }}"
                                    name="content[{{ $item->key }}]"
                                    class="cms-input-control cms-field-input"
                                    data-key="{{ $item->key }}"
                                    data-limit="{{ $charLimit }}"
                                    data-counter-id="counter_field_{{ $item->id }}"
                                    data-initial-value="{{ $item->value }}"
                                    value="{{ old('content.' . $item->key, $item->value) }}"
                                    placeholder="https://"
                                    style="margin-bottom: 0;"
                                >
                                @if($item->value && $item->value !== '#')
                                <a href="{{ $item->value }}" target="_blank" rel="noopener noreferrer" class="btn-card-reset" style="white-space: nowrap; height: 38px; display: inline-flex; align-items: center; gap: 4px;">
                                    <i data-lucide="external-link" style="width:13px;height:13px;"></i> Preview
                                </a>
                                @endif
                            </div>
                            <div style="height: 12px;"></div>
                        @elseif($item->type === 'image')
                            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 8px; margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                                    <div style="width: 140px; height: 80px; border-radius: 8px; border: 1.5px solid #cbd5e1; overflow: hidden; background: #07095a; display: flex; align-items: center; justify-content: center;">
                                        <img id="img_preview_{{ $item->id }}" src="{{ $item->value ? asset($item->value) : asset('images/logo1.png') }}" alt="{{ $item->label }}" style="width: 100%; height: 100%; object-fit: cover;">
                                    </div>
                                    <div style="flex: 1; min-width: 200px;">
                                        <input
                                            type="file"
                                            id="field_{{ $item->id }}"
                                            name="images[{{ $item->key }}]"
                                            class="cms-input-control cms-image-file"
                                            data-key="{{ $item->key }}"
                                            data-preview-id="img_preview_{{ $item->id }}"
                                            accept="image/jpeg,image/png,image/webp,image/jpg"
                                            style="margin: 0 0 6px 0; padding: 6px 10px;"
                                        >
                                        <input type="hidden" name="content[{{ $item->key }}]" value="{{ $item->value }}">
                                        @if($item->value)
                                        <span style="font-size: 0.72rem; color: #64748b; font-family: monospace;">{{ $item->value }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @else
                            <input
                                type="text"
                                id="field_{{ $item->id }}"
                                name="content[{{ $item->key }}]"
                                class="cms-input-control cms-field-input"
                                data-key="{{ $item->key }}"
                                data-limit="{{ $charLimit }}"
                                data-counter-id="counter_field_{{ $item->id }}"
                                data-initial-value="{{ $item->value }}"
                                value="{{ old('content.' . $item->key, $item->value) }}"
                            >
                        @endif

                        {{-- Card Bottom Bar --}}
                        <div class="cms-field-bottom">
                            <div class="cms-field-actions-left">
                                @if($item->type !== 'image')
                                <button type="button" class="btn-card-save" data-id="{{ $item->id }}" data-key="{{ $item->key }}">
                                    <i data-lucide="check" style="width:12px;height:12px;"></i> Save
                                </button>
                                <button type="button" class="btn-card-reset" data-id="{{ $item->id }}" data-key="{{ $item->key }}">
                                    <i data-lucide="rotate-ccw" style="width:12px;height:12px;"></i> Reset to default
                                </button>
                                @endif
                                <span style="font-size: 0.74rem; color: #94a3b8; font-weight: 600;">History (0)</span>
                            </div>

                            <div class="cms-field-meta-right">
                                <span class="cms-type-badge">{{ $item->type }}</span>
                                <span class="cms-status-badge {{ $isClean ? 'status-clean' : 'status-saved' }}" id="status_{{ $item->id }}">
                                    <span class="status-dot"></span>
                                    <span class="status-text">{{ $isClean ? 'Not edited yet' : 'Saved' }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="text-align: center; padding: 48px; background: #ffffff; border-radius: 14px; border: 1.5px solid var(--cms-border);">
                        <i data-lucide="file-x" style="width:40px;height:40px;color:#94a3b8;margin-bottom:12px;"></i>
                        <p style="color:#64748b; font-weight: 600; margin: 0;">No editable content fields found for this page.</p>
                    </div>
                @endforelse
            </div>

            {{-- Right Column: Full Interactive Page Live Preview Workspace --}}
            <div class="cms-preview-wrapper" id="previewWrapper">
                <div class="cms-preview-card" id="previewCard">
                    {{-- Preview Header & Controls --}}
                    <div class="cms-preview-header">
                        <div class="cms-preview-title-group">
                            <span class="cms-preview-title">
                                <i data-lucide="eye" style="width:16px;height:16px;color:var(--cms-gold-hover);"></i>
                                Full Page Preview: <strong>{{ $tabs[$activePage]['label'] ?? ucfirst($activePage) }}</strong>
                            </span>
                        </div>

                        {{-- Device Mode Selector --}}
                        <div class="cms-device-switcher" role="group" aria-label="Device">
                            <button type="button" class="btn-device-tab active" data-w="1280" data-mode="desktop" aria-pressed="true" id="btnDeviceDesktop" title="Desktop View (1280px)">
                                <i data-lucide="monitor" style="width:14px;height:14px;"></i>
                                <span>Desktop</span>
                            </button>
                            <button type="button" class="btn-device-tab" data-w="768" data-mode="tablet" aria-pressed="false" id="btnDeviceTablet" title="Tablet View (768px)">
                                <i data-lucide="tablet" style="width:14px;height:14px;"></i>
                                <span>Tablet</span>
                            </button>
                            <button type="button" class="btn-device-tab" data-w="390" data-mode="mobile" aria-pressed="false" id="btnDeviceMobile" title="Mobile View (390px)">
                                <i data-lucide="smartphone" style="width:14px;height:14px;"></i>
                                <span>Mobile</span>
                            </button>
                        </div>

                        {{-- Utility Actions --}}
                        <div class="cms-preview-actions-bar">
                            <button type="button" class="btn-preview-tool" id="btnReloadPreview" title="Reload iframe to refresh latest content">
                                <i data-lucide="rotate-cw" style="width:13px;height:13px;"></i>
                                <span>Refresh</span>
                            </button>
                            <button type="button" class="btn-preview-tool" id="btnFullscreenPreview" title="Toggle Fullscreen preview">
                                <i data-lucide="maximize-2" id="iconFullscreen" style="width:13px;height:13px;"></i>
                                <span id="textFullscreen">Expand</span>
                            </button>
                            <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer" class="btn-preview-tool" title="Open live public URL in new tab">
                                <span>Visit</span>
                                <i data-lucide="arrow-up-right" style="width:13px;height:13px;"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Editing Context Indicator --}}
                    <div class="cms-preview-target-bar">
                        <div class="target-bar-left">
                            <i data-lucide="crosshair" style="width:14px;height:14px;color:var(--cms-navy-light);"></i>
                            <span>Target: <strong id="previewTargetName">Click or edit any field to auto-focus in preview</strong></span>
                        </div>
                        <span class="target-bar-size-badge" id="previewSizeBadge">Desktop · 100%</span>
                    </div>

                    {{-- Scaled Device Preview Stage & Holder (from demo) --}}
                    <div class="stage" id="stage">
                        <div class="holder" id="holder">
                            <iframe
                                id="cmsPreviewIframe"
                                class="cms-preview-iframe"
                                src="{{ $previewUrl }}"
                                title="Interactive CCA Public Website Preview"
                                loading="lazy"
                            ></iframe>
                        </div>
                    </div>

                    <div class="cms-preview-caption" style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
                        <span><i data-lucide="mouse-pointer" style="width:12px;height:12px;vertical-align:middle;margin-right:2px;"></i> Editing any field auto-scrolls the preview directly to that card.</span>
                        <span style="font-weight:700; color:var(--cms-navy-light);"><i data-lucide="zap" style="width:12px;height:12px;vertical-align:middle;color:var(--cms-gold);"></i> Real-Time Sync</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sticky Bottom Save Bar --}}
        @if($items->count() > 0)
        <div class="cms-sticky-savebar">
            <div class="cms-savebar-info">
                <i data-lucide="info" style="width:16px;height:16px;"></i>
                <span>Editing: <strong>{{ $tabs[$activePage]['label'] ?? ucfirst($activePage) }}</strong></span>
                <span>&bull;</span>
                <span><span id="visibleFieldsCount">{{ $items->count() }}</span> of {{ $items->count() }} fields</span>
                <span id="globalUnsavedBadge" class="cms-unsaved-flag">Unsaved Changes</span>
            </div>

            <div class="cms-savebar-actions">
                <a href="{{ route($activePage === 'general' ? 'home' : ($activePage === 'home' ? 'home' : $activePage)) }}" target="_blank" rel="noopener noreferrer" class="btn-preview-public">
                    <i data-lucide="eye" style="width:14px;height:14px;"></i> Preview Live Page
                </a>
                <button type="submit" class="btn-save-all" id="btnSaveAll">
                    <i data-lucide="save" style="width:15px;height:15px;"></i> Save Changes
                </button>
            </div>
        </div>
        @endif
    </form>
</div>

{{-- Toast Notification Box --}}
<div id="cmsToast" role="alert">
    <i data-lucide="check-circle" style="width:18px;height:18px;color:var(--cms-gold);"></i>
    <span id="cmsToastMsg">Content updated successfully.</span>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('cmsFieldSearch');
    const cards = document.querySelectorAll('.cms-field-card');
    const visibleCountSpan = document.getElementById('visibleFieldsCount');
    const form = document.getElementById('cmsForm');
    const globalUnsavedBadge = document.getElementById('globalUnsavedBadge');
    const toast = document.getElementById('cmsToast');
    const toastMsg = document.getElementById('cmsToastMsg');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    let modifiedFieldKeys = new Set();

    // ── Toast Helper ──
    function showToast(message, isError = false) {
        if (!toast || !toastMsg) return;
        toastMsg.textContent = message;
        if (isError) {
            toast.style.borderLeftColor = 'var(--cms-red)';
        } else {
            toast.style.borderLeftColor = 'var(--cms-gold)';
        }
        toast.classList.add('show');
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3200);
    }

    // ── 1. Search Filter ──
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().trim();
            let count = 0;

            cards.forEach(card => {
                const label = card.getAttribute('data-label') || '';
                const key = card.getAttribute('data-key') || '';
                const input = card.querySelector('.cms-field-input');
                const val = (input ? input.value : '').toLowerCase();

                if (label.includes(query) || key.includes(query) || val.includes(query)) {
                    card.style.display = 'block';
                    count++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (visibleCountSpan) visibleCountSpan.textContent = count;
        });
    }

    // ── 2. Live Device Switcher & Scaled Desktop Preview Engine (from demo) ──
    const stage  = document.getElementById('stage');
    const holder = document.getElementById('holder');
    const frame  = document.getElementById('cmsPreviewIframe');
    const label  = document.getElementById('previewSizeBadge');
    const previewTargetName = document.getElementById('previewTargetName');
    const previewCard = document.getElementById('previewCard');

    const NAMES = { 1280: 'Desktop', 768: 'Tablet', 390: 'Mobile' };
    let virtualWidth = 1280;

    function fit() {
        if (!stage || !holder || !frame) return;

        const cw = stage.clientWidth;
        const ch = stage.clientHeight;
        if (cw <= 0 || ch <= 0) return;

        const vw = virtualWidth;

        const scale = Math.min(1, cw / vw);            // never scale above 100%

        frame.style.setProperty('width', vw + 'px', 'important');                // virtual viewport width
        frame.style.setProperty('max-width', 'none', 'important');
        frame.style.setProperty('min-width', vw + 'px', 'important');
        frame.style.setProperty('height', (ch / scale) + 'px', 'important');      // fills the panel after scaling
        frame.style.setProperty('max-height', 'none', 'important');
        frame.style.setProperty('transform', `scale(${scale})`, 'important');
        frame.style.setProperty('transform-origin', 'top left', 'important');

        holder.style.width  = (vw * scale) + 'px';     // keeps it centered when narrower
        holder.style.height = ch + 'px';

        const name = NAMES[virtualWidth] || 'Desktop';
        if (label) {
            label.textContent = `${name} · ${Math.round(scale * 100)}%`;
        }
    }

    // Device toggle: only the virtual width changes
    document.querySelectorAll('.btn-device-tab').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.btn-device-tab').forEach(b => {
                b.classList.remove('active');
                b.setAttribute('aria-pressed', 'false');
            });
            btn.classList.add('active');
            btn.setAttribute('aria-pressed', 'true');
            virtualWidth = Number(btn.dataset.w) || 1280;
            fit();
        });
    });

    // Recalculate whenever the panel size changes (resize, Expand, sidebar toggle)
    if (window.ResizeObserver && stage) {
        new ResizeObserver(fit).observe(stage);
    } else {
        window.addEventListener('resize', fit);
    }

    // Reload Preview Button
    const btnReloadPreview = document.getElementById('btnReloadPreview');
    btnReloadPreview?.addEventListener('click', () => {
        if (frame && frame.contentWindow) {
            frame.contentWindow.location.reload();
            showToast('Preview refreshed.');
        }
    });

    // Auto-sync first field and recalculate scale when iframe loads
    frame?.addEventListener('load', () => {
        fit();
        const firstField = document.querySelector('.cms-field-input');
        if (firstField) {
            const key = firstField.getAttribute('data-key');
            const card = firstField.closest('.cms-field-card');
            const fieldLabel = card?.querySelector('.cms-field-label')?.textContent.trim() || '';
            setTimeout(() => {
                syncPreviewTarget(key, fieldLabel);
            }, 300);
        }
    });

    // Fullscreen / Expand Preview Toggle
    const btnFullscreenPreview = document.getElementById('btnFullscreenPreview');
    const iconFullscreen = document.getElementById('iconFullscreen');
    const textFullscreen = document.getElementById('textFullscreen');

    btnFullscreenPreview?.addEventListener('click', () => {
        if (!previewCard) return;
        const isFull = previewCard.classList.toggle('is-fullscreen');
        if (textFullscreen) textFullscreen.textContent = isFull ? 'Exit' : 'Expand';
        if (iconFullscreen) {
            iconFullscreen.setAttribute('data-lucide', isFull ? 'minimize-2' : 'maximize-2');
            if (window.lucide) lucide.createIcons();
        }
        setTimeout(fit, 30);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && previewCard?.classList.contains('is-fullscreen')) {
            previewCard.classList.remove('is-fullscreen');
            if (textFullscreen) textFullscreen.textContent = 'Expand';
            if (iconFullscreen) {
                iconFullscreen.setAttribute('data-lucide', 'maximize-2');
                if (window.lucide) lucide.createIcons();
            }
            setTimeout(fit, 30);
        }
    });

    // Initial scale calculation on boot
    setTimeout(fit, 50);

    // Helper: Send scroll & highlight command to preview iframe
    function syncPreviewTarget(key, label) {
        if (previewTargetName) {
            previewTargetName.textContent = label ? `${label} (${key})` : key;
        }
        if (frame && frame.contentWindow) {
            frame.contentWindow.postMessage({
                type: 'CMS_HIGHLIGHT_AND_SCROLL',
                key: key
            }, '*');
        }
    }

    // Helper: Send live text content update to preview iframe
    function syncPreviewContent(key, value) {
        if (frame && frame.contentWindow) {
            frame.contentWindow.postMessage({
                type: 'CMS_UPDATE_CONTENT',
                key: key,
                value: value
            }, '*');
        }
    }

    // Bi-directional Listener: Clicking element in preview focuses the editor field
    window.addEventListener('message', (e) => {
        if (e.data && e.data.type === 'CMS_FOCUS_FIELD') {
            const key = e.data.key;
            const card = document.querySelector(`.cms-field-card[data-key="${key}"]`);
            if (card) {
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                const input = card.querySelector('.cms-field-input') || card.querySelector('.cms-image-file');
                if (input) {
                    input.focus();
                    card.style.transition = 'all 0.3s ease';
                    card.style.borderColor = 'var(--cms-gold)';
                    card.style.boxShadow = '0 0 16px rgba(255, 222, 27, 0.45)';
                    setTimeout(() => {
                        card.style.borderColor = '';
                        card.style.boxShadow = '';
                    }, 2200);
                }
            }
        }
    });

    // ── 3. Live Preview & Real-Time Character Counters ──
    const fieldInputs = document.querySelectorAll('.cms-field-input');
    fieldInputs.forEach(input => {
        const key = input.getAttribute('data-key');
        const limit = parseInt(input.getAttribute('data-limit') || '150');
        const counterId = input.getAttribute('data-counter-id');
        const counterEl = document.getElementById(counterId);
        const card = input.closest('.cms-field-card');
        const label = card?.querySelector('.cms-field-label')?.textContent.trim() || '';
        const initialVal = input.getAttribute('data-initial-value') || '';

        // Auto-scroll preview when admin focuses on or clicks this field
        input.addEventListener('focus', () => {
            syncPreviewTarget(key, label);
        });
        input.addEventListener('click', () => {
            syncPreviewTarget(key, label);
        });

        const handleInput = () => {
            const curVal = input.value;

            // Update Counter
            if (counterEl) {
                counterEl.textContent = `${curVal.length} / ${limit}`;
                if (curVal.length > limit * 0.9) {
                    counterEl.classList.add('near-limit');
                } else {
                    counterEl.classList.remove('near-limit');
                }
            }

            // Real-time live sync to iframe & scroll to section
            syncPreviewTarget(key, label);
            syncPreviewContent(key, curVal);

            // Check if modified compared to initial saved state
            const statusEl = card.querySelector('.cms-status-badge');
            const statusText = statusEl?.querySelector('.status-text');

            if (curVal !== initialVal) {
                card.classList.add('is-modified');
                modifiedFieldKeys.add(key);
                if (statusEl) {
                    statusEl.className = 'cms-status-badge status-dirty';
                    if (statusText) statusText.textContent = 'Unsaved edits';
                }
            } else {
                card.classList.remove('is-modified');
                modifiedFieldKeys.delete(key);
                if (statusEl) {
                    const defaultVal = card.getAttribute('data-default');
                    const isClean = (curVal === defaultVal);
                    statusEl.className = isClean ? 'cms-status-badge status-clean' : 'cms-status-badge status-saved';
                    if (statusText) statusText.textContent = isClean ? 'Not edited yet' : 'Saved';
                }
            }

            // Update Global Save Bar
            if (globalUnsavedBadge) {
                globalUnsavedBadge.style.display = modifiedFieldKeys.size > 0 ? 'inline-block' : 'none';
            }
        };

        input.addEventListener('input', handleInput);
    });

    // ── 4. Image Upload Preview ──
    const imageInputs = document.querySelectorAll('.cms-image-file');
    imageInputs.forEach(input => {
        const key = input.getAttribute('data-key');
        const card = input.closest('.cms-field-card');
        const label = card?.querySelector('.cms-field-label')?.textContent.trim() || '';

        input.addEventListener('focus', () => syncPreviewTarget(key, label));
        input.addEventListener('change', (e) => {
            const file = e.target.files[0];
            const previewId = input.getAttribute('data-preview-id');
            const imgEl = document.getElementById(previewId);

            if (file && imgEl) {
                const reader = new FileReader();
                reader.onload = (evt) => {
                    imgEl.src = evt.target.result;
                    syncPreviewTarget(key, label);
                    syncPreviewContent(key, evt.target.result);
                };
                reader.readAsDataURL(file);

                modifiedFieldKeys.add(key);
                if (globalUnsavedBadge) globalUnsavedBadge.style.display = 'inline-block';

                const statusEl = card?.querySelector('.cms-status-badge');
                if (statusEl) {
                    statusEl.className = 'cms-status-badge status-dirty';
                    const statusText = statusEl.querySelector('.status-text');
                    if (statusText) statusText.textContent = 'Unsaved image';
                }
            }
        });
    });

    // ── 4. Card-level AJAX Save Button ──
    document.querySelectorAll('.btn-card-save').forEach(btn => {
        btn.addEventListener('click', async () => {
            const fieldId = btn.getAttribute('data-id');
            const key = btn.getAttribute('data-key');
            const card = document.getElementById('card_' + fieldId);
            const input = card?.querySelector('.cms-field-input');
            if (!card || !input) return;

            const originalBtnHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `<i data-lucide="loader" style="width:12px;height:12px;animation:spin 1s linear infinite;"></i> Saving...`;

            try {
                const payload = {
                    content: {
                        [key]: input.value
                    }
                };

                const res = await fetch(`{{ route('admin.cms.update', ['page' => $activePage]) }}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-HTTP-Method-Override': 'PUT',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                if (res.ok) {
                    // Update initial value reference
                    input.setAttribute('data-initial-value', input.value);
                    card.classList.remove('is-modified');
                    modifiedFieldKeys.delete(key);

                    // Update card status
                    const statusEl = card.querySelector('.cms-status-badge');
                    if (statusEl) {
                        statusEl.className = 'cms-status-badge status-saved';
                        const statusText = statusEl.querySelector('.status-text');
                        if (statusText) statusText.textContent = 'Saved';
                    }

                    if (globalUnsavedBadge) {
                        globalUnsavedBadge.style.display = modifiedFieldKeys.size > 0 ? 'inline-block' : 'none';
                    }

                    showToast(`"${card.querySelector('.cms-field-label')?.textContent.trim()}" saved.`);
                } else {
                    const err = await res.json();
                    showToast(err.message || 'Error saving field.', true);
                }
            } catch (error) {
                showToast('Failed to save. Please try again.', true);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalBtnHtml;
                if (window.lucide) lucide.createIcons();
            }
        });
    });

    // ── 5. Card-level "Reset to Default" Button ──
    document.querySelectorAll('.btn-card-reset').forEach(btn => {
        btn.addEventListener('click', () => {
            const fieldId = btn.getAttribute('data-id');
            const card = document.getElementById('card_' + fieldId);
            const input = card?.querySelector('.cms-field-input');
            if (!card || !input) return;

            const defaultVal = card.getAttribute('data-default') || '';
            input.value = defaultVal;
            input.dispatchEvent(new Event('input', { bubbles: true }));

            showToast(`Reset to default baseline.`);
        });
    });

    // ── 6. Form Submission Warning & Cleanup ──
    form?.addEventListener('submit', () => {
        modifiedFieldKeys.clear();
    });

    window.addEventListener('beforeunload', (e) => {
        if (modifiedFieldKeys.size > 0) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // Initialize Lucide Icons
    if (window.lucide) {
        lucide.createIcons();
    }
});
</script>
@endsection
