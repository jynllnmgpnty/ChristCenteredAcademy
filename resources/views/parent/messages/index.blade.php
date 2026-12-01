@php
    use Illuminate\Support\Str;
    $totalUnread = isset($conversations) ? $conversations->sum('unread_count') : 0;
@endphp
@extends('layouts.dashboard')

@section('title', 'Faculty Direct Messages - Parent Portal')
@section('page_title', 'Faculty Direct Messages')

@section('content')
<style>
/* ==========================================================================
   CCA PARENT DIRECT MESSAGES — SCREENSHOT 1 & 2 RESPONSIVE DESIGN SPEC
   ========================================================================== */
:root {
    --navy: #07095a;
    --navy-2: #143a91;
    --navy-text: #07095a;
    --yellow: #f9c523;
    --red: #d9261c;
    --green: #22b573;
    --bg: #f8f4f2;
    --card: #ffffff;
    --line: #e6e8f0;
    --muted: #5f6b85;
    --soft: #f7f8fc;
    --chip: #e6ebfb;
}

/* Base utility icons */
svg.msg-icon {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex-shrink: 0;
}

/* ─── Back to Dashboard Button ─── */
.back-btn {
    align-self: flex-start;
    height: 44px;
    padding: 0 22px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: #ffffff;
    border: 1.5px solid var(--line);
    border-radius: 24px;
    font-weight: 800;
    font-size: 13px;
    letter-spacing: 0.5px;
    color: var(--navy);
    text-decoration: none;
    box-shadow: 0 2px 6px rgba(7, 9, 90, 0.03);
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    margin-bottom: 16px;
}
.back-btn:hover {
    background: var(--navy);
    color: #ffffff;
    border-color: var(--navy);
    transform: translateX(-3px);
}
.back-btn svg {
    stroke: var(--red);
    width: 17px;
    height: 17px;
    stroke-width: 2.3;
}
.back-btn:hover svg {
    stroke: var(--yellow);
}

/* ─── Intro Banner Card ─── */
.intro {
    background: #ffffff;
    border: 1px solid var(--line);
    border-left: 5px solid var(--navy);
    border-radius: 20px;
    padding: 20px 24px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    box-shadow: 0 4px 16px rgba(7, 9, 90, 0.04);
    margin-bottom: 20px;
}
.intro .txt {
    flex: 1 1 320px;
    min-width: 0;
}
.intro h1 {
    margin: 0 0 6px;
    font-size: 24px;
    font-weight: 800;
    color: var(--navy);
    letter-spacing: -0.01em;
}
.intro p {
    margin: 0;
    font-size: 14px;
    color: var(--muted);
    line-height: 1.45;
}
.unread-pill {
    height: 38px;
    padding: 0 18px;
    border-radius: 20px;
    background: var(--red);
    color: #ffffff;
    font-weight: 800;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 2px 8px rgba(217, 38, 28, 0.25);
}
.unread-pill[hidden] {
    display: none;
}

/* ─── Messages Panel (Desktop Default: 2-Column Split) ─── */
.panel {
    display: grid;
    grid-template-columns: 380px minmax(0, 1fr);
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 22px;
    overflow: hidden;
    height: clamp(560px, calc(100vh - 280px), 780px);
    box-shadow: 0 6px 24px rgba(7, 9, 90, 0.06);
    margin-bottom: 24px;
}

/* ─── Contacts Sidebar ─── */
.contacts {
    background: #fbfbfe;
    border-right: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    min-height: 0;
    overflow: hidden;
}
.contacts-head {
    padding: 20px 20px 14px;
    display: flex;
    flex-direction: column;
    gap: 14px;
    background: #ffffff;
    border-bottom: 1px solid var(--line);
    flex-shrink: 0;
}
.contacts-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.contacts-title b {
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 0.8px;
    color: var(--navy);
    display: flex;
    align-items: center;
    gap: 6px;
}
.contacts-title .n {
    padding: 4px 12px;
    border-radius: 14px;
    background: var(--chip);
    color: var(--navy);
    font-size: 12px;
    font-weight: 700;
}

/* Search bar */
.search {
    display: flex;
    align-items: center;
    gap: 10px;
    height: 44px;
    padding: 0 16px;
    border: 1.5px solid #dfe3f1;
    border-radius: 9999px;
    background: #ffffff;
    color: var(--muted);
    transition: all 0.2s ease;
}
.search input {
    flex: 1;
    min-width: 0;
    border: 0;
    outline: 0;
    background: transparent;
    font: inherit;
    font-size: 14px;
    color: var(--navy-text);
}
.search:focus-within {
    border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
}

/* Contact List */
.contact-list {
    flex: 1;
    overflow-y: auto;
    list-style: none;
    margin: 0;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: var(--soft);
}
.contact-list::-webkit-scrollbar { width: 4px; }
.contact-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 2px; }

/* Contact Card Item Container */
.contact-item {
    position: relative;
    list-style: none;
    width: 100%;
}

/* Contact Card (Screenshot 2) */
.contact {
    width: 100%;
    text-align: left;
    border: 1.5px solid var(--line);
    background: #ffffff;
    border-radius: 16px;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    gap: 14px;
    color: inherit;
    text-decoration: none;
    box-shadow: 0 2px 6px rgba(7, 9, 90, 0.02);
    transition: all 0.15s cubic-bezier(0.16, 1, 0.3, 1);
}
.contact:hover {
    border-color: #c9d1f2;
    background: #ffffff;
    box-shadow: 0 4px 12px rgba(7, 9, 90, 0.08);
    transform: translateY(-1px);
}
.contact.active {
    border-color: var(--navy);
    background: #ffffff;
    box-shadow: 0 3px 12px rgba(7, 9, 90, 0.12);
}

.c-top-right {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}

/* Conversation Options 3-Dots Button */
.conv-opt-btn {
    width: 26px;
    height: 26px;
    border: none;
    border-radius: 50%;
    background: transparent;
    color: #94a3b8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    padding: 0;
    flex-shrink: 0;
    opacity: 0.55;
    -webkit-tap-highlight-color: transparent;
}
.contact:hover .conv-opt-btn,
.conv-opt-btn:hover,
.conv-opt-btn.active {
    opacity: 1;
    background: rgba(7, 9, 90, 0.08);
    color: var(--navy);
}
.conv-opt-btn svg {
    pointer-events: none;
}

/* Speech-Bubble Popover for Conversation Actions (Matching User Design) */
.conv-popover {
    position: absolute;
    top: 52px;
    right: 14px;
    z-index: 130;
    width: 220px;
    background: linear-gradient(150deg, #07095a 0%, #0e1363 100%);
    border: 1.5px solid rgba(255, 255, 255, 0.22);
    border-radius: 18px;
    padding: 8px 6px;
    box-shadow: 0 16px 40px rgba(7, 9, 90, 0.45), 0 4px 12px rgba(0, 0, 0, 0.25);
    display: flex;
    flex-direction: column;
    gap: 4px;
    animation: popoverDropIn 0.18s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes popoverDropIn {
    from { opacity: 0; transform: translateY(-6px) scale(0.96); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

/* Speech-Bubble Triangular Tail pointing to 3-dots button */
.conv-popover::before {
    content: "";
    position: absolute;
    top: -8px;
    right: 22px;
    width: 0;
    height: 0;
    border-left: 8px solid transparent;
    border-right: 8px solid transparent;
    border-bottom: 8px solid #07095a;
    filter: drop-shadow(0 -2px 2px rgba(7, 9, 90, 0.25));
}

.conv-popover[hidden] {
    display: none !important;
}

.conv-popover-item {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    padding: 8px 12px;
    background: transparent;
    border: none;
    border-radius: 12px;
    color: #ffffff;
    cursor: pointer;
    text-align: left;
    transition: all 0.15s ease;
    -webkit-tap-highlight-color: transparent;
}
.conv-popover-item:hover,
.conv-popover-item:active {
    background: rgba(255, 255, 255, 0.12);
    transform: translateX(2px);
}
.conv-icon-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #ffffff;
    color: #07095a;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
    transition: transform 0.15s ease;
}
.conv-popover-item:hover .conv-icon-circle {
    transform: scale(1.08);
}
.conv-icon-circle.danger {
    background: #ffffff;
    color: #dc2626;
}
.conv-popover-item.danger:hover .conv-icon-circle.danger {
    background: #fee2e2;
    color: #b91c1c;
}

.conv-popover-txt {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
}
.conv-popover-txt b {
    font-size: 13.5px;
    font-weight: 700;
    color: #ffffff;
    line-height: 1.25;
}
.conv-popover-item.danger .conv-popover-txt b {
    color: #fda4af;
}
.conv-popover-item.danger:hover .conv-popover-txt b {
    color: #ffffff;
}
.conv-popover-txt small {
    font-size: 11px;
    color: #cbd5e1;
    line-height: 1.2;
}

/* Tabs: Inbox vs Archived */
.conv-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #eef2fb;
    padding: 4px;
    border-radius: 12px;
    margin-top: 10px;
}
.conv-tab {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 7px 12px;
    background: transparent;
    border: none;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
    cursor: pointer;
    transition: all 0.18s ease;
}
.conv-tab:hover {
    color: var(--navy);
}
.conv-tab.active {
    background: #ffffff;
    color: var(--navy);
    box-shadow: 0 2px 6px rgba(7, 9, 90, 0.08);
}
.conv-tab-badge {
    padding: 1px 7px;
    border-radius: 10px;
    background: #cbd5e1;
    font-size: 10.5px;
    font-weight: 800;
    color: #334155;
    transition: background 0.2s ease, color 0.2s ease;
}
.conv-tab.active .conv-tab-badge {
    background: var(--chip);
    color: var(--navy);
}
.conv-tab-badge.highlight {
    background: var(--yellow) !important;
    color: var(--navy) !important;
}

.avatar {
    flex: 0 0 48px;
    height: 48px;
    border-radius: 50%;
    background: var(--navy);
    color: #ffffff;
    font-weight: 800;
    font-size: 16px;
    display: grid;
    place-items: center;
    position: relative;
    flex-shrink: 0;
    box-shadow: 0 2px 6px rgba(7, 9, 90, 0.15);
}
.avatar img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    display: block;
}
.dot-status {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid #ffffff;
    box-shadow: 0 1px 2px rgba(0,0,0,0.2);
    transition: background 0.3s ease, box-shadow 0.3s ease;
}
.dot-status.online {
    background: #10b981;
    box-shadow: 0 0 0 1.5px rgba(16, 185, 129, 0.35), 0 1px 3px rgba(0,0,0,0.25);
}
.dot-status.offline {
    background: #94a3b8;
    box-shadow: 0 1px 2px rgba(0,0,0,0.15);
}
.dot-online {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #10b981;
    border: 2px solid #ffffff;
    box-shadow: 0 1px 2px rgba(0,0,0,0.2);
}

.c-body {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.c-top {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 8px;
}
.c-top b {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.c-top time {
    font-size: 12px;
    color: #94a3b8;
    font-weight: 600;
    flex-shrink: 0;
}
.chip {
    align-self: flex-start;
    max-width: 100%;
    padding: 3px 10px;
    border-radius: 6px;
    background: var(--chip);
    color: var(--navy);
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.c-prev {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 13px;
    color: var(--muted);
    margin-top: 2px;
}
.c-prev span:first-child {
    flex: 1;
    min-width: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.c-prev span:first-child.unread {
    color: var(--navy);
    font-weight: 800;
}
.dot-count {
    flex-shrink: 0;
    min-width: 20px;
    height: 20px;
    border-radius: 10px;
    background: var(--red);
    color: #ffffff;
    font-size: 11px;
    font-weight: 800;
    display: grid;
    place-items: center;
    padding: 0 5px;
}
.empty-list {
    padding: 32px 18px;
    color: var(--muted);
    font-size: 14px;
    text-align: center;
}

/* ─── Chat Area (Screenshot 1) ─── */
.chat {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    background: #ffffff;
    overflow: hidden;
}

/* Solid Navy Header */
.chat-head {
    background: var(--navy);
    color: #ffffff;
    padding: 14px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 68px;
    position: relative;
    flex-shrink: 0;
}
/* CCA Tri-color Accent Strip */
.chat-head::after {
    content: "";
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #f9c523 33%, #d9261c 33% 66%, #10207f 66%);
}

.chat-back {
    display: none;
    width: 44px;
    height: 44px;
    border: 0;
    background: transparent;
    color: #ffffff;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    margin-left: -6px;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.15s ease;
    flex-shrink: 0;
    z-index: 10;
    -webkit-tap-highlight-color: transparent;
}
.chat-back:hover,
.chat-back:active {
    background: rgba(255, 255, 255, 0.2);
}
.chat-back svg,
.chat-back svg * {
    pointer-events: none;
}

.chat-head .avatar {
    flex: 0 0 42px;
    height: 42px;
    border-radius: 50%;
    background: #ffffff;
    color: var(--navy);
    font-size: 15px;
    font-weight: 800;
    display: grid;
    place-items: center;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
}
.chat-head .meta {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}
.chat-head b {
    font-size: 16px;
    font-weight: 800;
    color: #ffffff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.chat-head .sub {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #dbe0f8;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
    transition: background 0.3s ease, box-shadow 0.3s ease;
}
.dot.online {
    background: #10b981;
    box-shadow: 0 0 8px rgba(16, 185, 129, 0.7);
}
.dot.offline {
    background: #94a3b8;
    box-shadow: none;
}
.status-badge {
    font-weight: 700;
    transition: color 0.3s ease;
}
.status-badge.online {
    color: #4ade80;
}
.status-badge.offline {
    color: #cbd5e1;
}

/* Chat Message Thread */
.thread {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    background: var(--soft);
    padding: 22px 28px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.thread::-webkit-scrollbar { width: 4px; }
.thread::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 2px; }

/* Day Separator */
.day {
    display: flex;
    align-items: center;
    gap: 16px;
    color: #7a849b;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.8px;
    margin: 6px 0;
}
.day::before, .day::after {
    content: "";
    flex: 1;
    height: 1px;
    background: #e1e4ef;
}

/* Message Bubbles */
.msg {
    display: flex;
    flex-direction: column;
    max-width: 78%;
    animation: bubbleIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes bubbleIn {
    from { opacity: 0; transform: translateY(6px); }
    to   { opacity: 1; transform: translateY(0); }
}

.msg.me {
    align-self: flex-end;
    align-items: flex-end;
}
.msg.them {
    align-self: flex-start;
    align-items: flex-start;
}
.msg .col {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}
.msg.me .col {
    align-items: flex-end;
}
.msg.them .col {
    align-items: flex-start;
}

.bubble {
    padding: 12px 18px;
    font-size: 15px;
    font-weight: 600;
    line-height: 1.45;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
    width: fit-content;
    max-width: 100%;
}

/* Sent message: Deep Navy pill (Screenshot 1) */
.msg.me .bubble {
    background: var(--navy);
    color: #ffffff;
    border-radius: 20px 20px 4px 20px;
    box-shadow: 0 2px 8px rgba(7, 9, 90, 0.16);
}

/* Received message: Pure White pill (Screenshot 1) */
.msg.them .bubble {
    background: #ffffff;
    color: #0f172a;
    border: 1px solid var(--line);
    border-radius: 20px 20px 20px 4px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
}

/* Timestamp & Read Receipt */
.stamp {
    font-size: 11px;
    color: #7a849b;
    margin-top: 3px;
    display: flex;
    align-items: center;
    gap: 4px;
}
.stamp b {
    color: #7a849b;
    font-weight: 700;
}
.stamp b.read {
    color: #e0a800 !important;
    font-weight: 800 !important;
}

/* Tombstone (Deleted / Unsent Message) — FB Messenger spec */
.bubble.tombstone {
    background: #ffffff !important;
    border: 1px solid #d1d5db !important;
    color: #4b6584 !important;
    font-style: italic !important;
    font-weight: 500 !important;
    border-radius: 9999px !important;
    padding: 7px 18px !important;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
    display: inline-flex !important;
    align-items: center !important;
    user-select: none;
}
.bubble.tombstone em {
    font-style: italic;
    letter-spacing: 0.1px;
}
.edited-badge {
    font-size: 11px;
    font-style: italic;
    opacity: 0.85;
    margin-right: 2px;
}
.bubble-row {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    position: relative;
    max-width: 100%;
    width: fit-content;
}
.msg.me .bubble-row {
    flex-direction: row;
}
.msg.them .bubble-row {
    flex-direction: row-reverse;
}
.msg-actions,
.msg-reaction-wrapper {
    position: relative;
    opacity: 0.6;
    transition: opacity 0.15s ease;
    flex-shrink: 0;
}
.msg:hover .msg-actions,
.msg:hover .msg-reaction-wrapper,
.msg:focus-within .msg-actions,
.msg:focus-within .msg-reaction-wrapper,
.msg-actions.active,
.msg-reaction-wrapper.active {
    opacity: 1;
}
.msg-action-btn {
    background: transparent;
    border: none;
    cursor: pointer;
    color: #64748b;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
    padding: 0;
    -webkit-tap-highlight-color: transparent;
}
.msg-action-btn:hover,
.msg-actions.active .msg-action-btn,
.msg-reaction-wrapper.active .msg-action-btn {
    background: #e2e8f0;
    color: #1e293b;
}
.msg-action-btn svg,
.msg-action-btn svg * {
    pointer-events: none !important;
}
.action-dropdown {
    position: absolute;
    top: 100%;
    margin-top: 4px;
    z-index: 60;
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(7, 9, 90, 0.15);
    min-width: 175px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.msg.me .action-dropdown {
    right: 0;
}
.msg.them .action-dropdown {
    left: 0;
}
.action-dropdown[hidden] {
    display: none !important;
}
.action-dropdown button {
    background: none;
    border: none;
    text-align: left;
    padding: 7px 12px;
    font-size: 13px;
    font-weight: 600;
    color: var(--navy-text);
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: background 0.12s ease;
    width: 100%;
}
.action-dropdown button:hover {
    background: var(--soft);
}
.action-dropdown button.danger {
    color: var(--red);
}
.action-dropdown button.danger:hover {
    background: rgba(217, 38, 28, 0.08);
}

/* Reaction Styles */
.msg-reactions-bar {
    display: flex;
    align-items: center;
    gap: 4px;
    margin-top: 3px;
    flex-wrap: wrap;
}
.msg.me .msg-reactions-bar {
    justify-content: flex-end;
}
.msg.them .msg-reactions-bar {
    justify-content: flex-start;
}
.reaction-pill {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 1px 7px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    font-size: 11px;
    font-weight: 700;
    color: #334155;
    cursor: pointer;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    transition: all 0.15s ease;
    line-height: 1.4;
}
.reaction-pill span {
    pointer-events: none;
}
.reaction-pill:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
    transform: scale(1.06);
}
.reaction-pill.has-reacted {
    background: #eef2ff;
    border-color: #6366f1;
    color: #4338ca;
}
.msg-reaction-wrapper {
    position: relative;
}
.reaction-picker-bubble {
    position: absolute;
    bottom: calc(100% + 6px);
    background: #ffffff;
    border-radius: 24px;
    padding: 5px 8px;
    display: flex;
    align-items: center;
    justify-content: space-around;
    gap: 4px;
    box-shadow: 0 8px 24px rgba(7, 9, 90, 0.16), 0 2px 6px rgba(0, 0, 0, 0.08);
    border: 1px solid #e2e8f0;
    z-index: 70;
    animation: reactionPickerPop 0.18s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    white-space: nowrap;
    user-select: none;
}
.msg.me .reaction-picker-bubble {
    right: 0;
    left: auto;
}
.msg.them .reaction-picker-bubble {
    left: 0;
    right: auto;
}
.reaction-picker-bubble[hidden] {
    display: none !important;
}
@keyframes reactionPickerPop {
    from { opacity: 0; transform: scale(0.8) translateY(6px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
.reaction-picker-btn {
    background: transparent;
    border: none;
    font-size: 18px;
    cursor: pointer;
    padding: 2px 4px;
    border-radius: 50%;
    transition: transform 0.12s ease;
    line-height: 1;
}
.reaction-picker-btn:hover {
    transform: scale(1.35);
}

.no-chat {
    margin: auto;
    text-align: center;
    color: var(--muted);
    padding: 40px;
}
.no-chat svg {
    color: #cbd5e1;
    margin-bottom: 12px;
}
.no-chat h4 {
    color: var(--navy);
    font-size: 17px;
    font-weight: 800;
    margin: 0 0 6px;
}
.no-chat p {
    font-size: 14px;
    margin: 0;
}

/* ─── Composer (Screenshot 1) ─── */
.composer {
    padding: 14px 20px 14px;
    border-top: 1px solid var(--line);
    background: #ffffff;
    flex-shrink: 0;
}
.composer-row {
    display: flex;
    align-items: center;
    gap: 12px;
}
.composer textarea {
    flex: 1;
    min-width: 0;
    resize: none;
    max-height: 120px;
    height: 48px;
    padding: 13px 20px;
    border: 1.5px solid #dfe3f1;
    border-radius: 25px;
    background: var(--soft);
    font-family: inherit;
    font-size: 14px;
    color: var(--navy-text);
    outline: 0;
    line-height: 1.35;
    transition: all 0.2s ease;
}
.composer textarea:focus {
    border-color: var(--navy);
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.08);
}
.send {
    flex: 0 0 48px;
    height: 48px;
    border: 0;
    border-radius: 50%;
    background: var(--navy);
    color: var(--yellow);
    display: grid;
    place-items: center;
    cursor: pointer;
    box-shadow: 0 3px 10px rgba(7, 9, 90, 0.22);
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.send:hover {
    transform: scale(1.06);
    box-shadow: 0 5px 14px rgba(7, 9, 90, 0.3);
}
.send:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}
.send svg {
    width: 20px;
    height: 20px;
}
.hint {
    text-align: right;
    margin-top: 6px;
    font-size: 11px;
    color: #7a849b;
}

/* ==========================================================================
   MOBILE RESPONSIVE BREAKPOINT (≤ 768px)
   Matches Screenshot 1 (in-chat full view) & Screenshot 2 (contacts cards list)
   ========================================================================== */
@media (max-width: 768px) {
    .msg-actions,
    .msg-reaction-wrapper {
        opacity: 0.85 !important;
    }
    .msg-actions.active,
    .msg-reaction-wrapper.active {
        opacity: 1 !important;
    }

    /* When inside chat on mobile: hide master topbar, footer, floating chatbot, bottom nav */
    body.in-chat .portal-bnav,
    body.in-chat .topbar,
    body.in-chat .dashboard-footer,
    body.in-chat .chatbot-wrapper,
    body.in-chat #chatbot-wrapper {
        display: none !important;
    }

    body.in-chat .back-btn,
    body.in-chat .intro {
        display: none !important;
    }

    body.in-chat .main-content,
    body.in-chat .page-content,
    body.in-chat .dashboard-content-shell {
        padding: 0 !important;
        margin: 0 !important;
    }

    .panel {
        display: block;
        border: 0;
        background: transparent;
        border-radius: 0;
        height: auto;
        overflow: visible;
        box-shadow: none;
        margin-bottom: 0;
    }

    .contacts {
        border: 0;
        background: transparent;
    }

    .contacts-head {
        padding: 0 0 14px;
        background: transparent;
        border-bottom: 0;
    }

    .contact-list {
        background: transparent;
        padding: 0 0 85px; /* Clear fixed bottom nav on mobile */
        overflow: visible;
        gap: 12px;
    }

    /* In-chat view on mobile: 100% full screen modal / native view */
    .panel[data-view="chat"] .contacts {
        display: none !important;
    }

    .panel[data-view="chat"] .chat {
        display: flex !important;
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: var(--soft);
        height: 100dvh;
        width: 100vw;
    }

    .panel[data-view="chat"] .chat-head {
        padding: 12px 14px;
        min-height: 64px;
    }

    .panel[data-view="chat"] .chat-back {
        display: inline-flex !important;
    }

    .panel[data-view="chat"] .thread {
        padding: 16px 14px;
        gap: 14px;
    }

    .panel[data-view="chat"] .msg {
        max-width: 86%;
    }

    .panel[data-view="chat"] .composer {
        padding: 10px 14px calc(12px + env(safe-area-inset-bottom, 0px));
    }

    .panel[data-view="chat"] .hint {
        display: none;
    }

    /* Contacts view on mobile: show list, hide chat */
    .panel[data-view="list"] .chat {
        display: none !important;
    }

    .panel[data-view="list"] .contacts {
        display: flex !important;
    }
}
</style>

{{-- ─── Top Button & Intro Banner (Screenshot 2) ─── --}}
<a class="back-btn" href="{{ route('parent.dashboard') }}">
    <svg class="msg-icon" viewBox="0 0 24 24">
        <path d="M19 12H5M11 6l-6 6 6 6"/>
    </svg>
    <span>BACK TO DASHBOARD</span>
</a>

<section class="intro">
    <div class="txt">
        <h1>Faculty Direct Messages</h1>
        <p>Communicate securely with faculty members and class advisers assigned to your children.</p>
    </div>
    @if($totalUnread > 0)
        <span class="unread-pill" id="unreadPill">
            <svg class="msg-icon" style="width:16px;height:16px;" viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12z"/></svg>
            <span id="unreadText">{{ $totalUnread }} Unread</span>
        </span>
    @else
        <span class="unread-pill" id="unreadPill" style="display:none;">
            <svg class="msg-icon" style="width:16px;height:16px;" viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12z"/></svg>
            <span id="unreadText">0 Unread</span>
        </span>
    @endif
</section>

{{-- ─── Main Messaging Panel ─── --}}
<section class="panel" id="panel" data-view="{{ $selectedTeacher ? 'chat' : 'list' }}">

    {{-- ═══ CONTACTS COLUMN (Screenshot 2) ═══ --}}
    <aside class="contacts" aria-label="Faculty contacts">
        <div class="contacts-head">
            <div class="contacts-title">
                <b>
                    <svg class="msg-icon" style="width:16px;height:16px;" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-7 8-7s8 3 8 7"/></svg>
                    FACULTY CONTACTS
                </b>
                <span class="n" id="teacherCount">{{ count($conversations) }} {{ Str::plural('Teacher', count($conversations)) }}</span>
            </div>
            <label class="search">
                <svg class="msg-icon" style="width:16px;height:16px;" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input id="search" type="search" placeholder="Search faculty or subject..." autocomplete="off">
            </label>
            <div class="conv-tabs" role="tablist">
                <button type="button" class="conv-tab active" data-tab="inbox" role="tab" aria-selected="true">
                    <span>Inbox</span>
                    <span class="conv-tab-badge" id="inboxCount">{{ $conversations->where('is_archived', false)->count() }}</span>
                </button>
                <button type="button" class="conv-tab" data-tab="archived" role="tab" aria-selected="false">
                    <span>Archived</span>
                    <span class="conv-tab-badge {{ $conversations->where('is_archived', true)->count() > 0 ? 'highlight' : '' }}" id="archivedCount">{{ $conversations->where('is_archived', true)->count() }}</span>
                </button>
            </div>
        </div>

        <ul class="contact-list" id="contactList">
            @forelse($conversations as $item)
                @php
                    $teacherUser = $item->teacher;
                    $initials   = strtoupper(substr($teacherUser->first_name ?? $teacherUser->name, 0, 1) . substr($teacherUser->last_name ?? '', 0, 1));
                    $isActive   = $selectedTeacher && $selectedTeacher->id == $teacherUser->id;
                    $preview    = $item->last_message ? $item->last_message->getDisplayTextForUser((int) Auth::id()) : 'No messages yet';
                    $timeAgo    = $item->last_message ? $item->last_message->created_at->diffForHumans(null, true) : '';
                @endphp
                <li class="contact-item" data-partner-id="{{ $teacherUser->id }}" data-archived="{{ $item->is_archived ? 'true' : 'false' }}">
                    <a href="?teacher_id={{ $teacherUser->id }}"
                       class="contact {{ $isActive ? 'active' : '' }}"
                       data-teacher-id="{{ $teacherUser->id }}"
                       data-name="{{ strtolower($teacherUser->name) }} {{ strtolower($item->subject_label ?? '') }}">
                        <span class="avatar">
                            @if($teacherUser->avatar_url)
                                <img src="{{ $teacherUser->avatar_url }}" alt="{{ $teacherUser->name }}">
                            @else
                                {{ $initials }}
                            @endif
                            <span class="dot-status {{ $item->is_online ? 'online' : 'offline' }}"
                                  data-teacher-status-dot="{{ $teacherUser->id }}"
                                  title="{{ $item->is_online ? 'Active' : 'Inactive' }}"></span>
                        </span>
                        <span class="c-body">
                            <span class="c-top">
                                <b>{{ $teacherUser->name }}</b>
                                <span class="c-top-right">
                                    @if($timeAgo)
                                        <time data-teacher-time="{{ $teacherUser->id }}">{{ $timeAgo }}</time>
                                    @endif
                                    <button type="button" class="conv-opt-btn" data-conv-trigger="menu" data-partner-id="{{ $teacherUser->id }}" title="Conversation options" aria-label="Conversation options">
                                        <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor">
                                            <circle cx="2.5" cy="8" r="1.5"/>
                                            <circle cx="8" cy="8" r="1.5"/>
                                            <circle cx="13.5" cy="8" r="1.5"/>
                                        </svg>
                                    </button>
                                </span>
                            </span>
                            @if(!empty($item->subject_label))
                                <span class="chip">{{ $item->subject_label }}</span>
                            @endif
                            <span class="c-prev">
                                <span class="{{ $item->unread_count > 0 ? 'unread' : '' }}" data-teacher-preview="{{ $teacherUser->id }}">{{ $preview }}</span>
                                @if($item->unread_count > 0)
                                    <span class="dot-count" data-teacher-badge="{{ $teacherUser->id }}">{{ $item->unread_count }}</span>
                                @endif
                            </span>
                        </span>
                    </a>

                    {{-- Speech-Bubble Popover Menu (Matching User Design) --}}
                    <div class="conv-popover" id="conv-popover-{{ $teacherUser->id }}" hidden>
                        <button type="button" class="conv-popover-item danger" data-conv-action="delete" data-partner-id="{{ $teacherUser->id }}">
                            <span class="conv-icon-circle danger">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                    <line x1="10" y1="11" x2="10" y2="17"></line>
                                    <line x1="14" y1="11" x2="14" y2="17"></line>
                                </svg>
                            </span>
                            <span class="conv-popover-txt">
                                <b>Delete chat</b>
                                <small>Clear messages for you</small>
                            </span>
                        </button>
                        <button type="button" class="conv-popover-item" data-conv-action="{{ $item->is_archived ? 'unarchive' : 'archive' }}" data-partner-id="{{ $teacherUser->id }}">
                            <span class="conv-icon-circle">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="21 8 21 21 3 21 3 8"></polyline>
                                    <rect x="1" y="3" width="22" height="5"></rect>
                                    <line x1="10" y1="12" x2="14" y2="12"></line>
                                </svg>
                            </span>
                            <span class="conv-popover-txt">
                                <b data-conv-label="true">{{ $item->is_archived ? 'Unarchive chat' : 'Archive chat' }}</b>
                                <small data-conv-sub="true">{{ $item->is_archived ? 'Move back to Inbox' : 'Hide from main inbox' }}</small>
                            </span>
                        </button>
                    </div>
                </li>
            @empty
                <li class="empty-list">No faculty members are currently assigned to your child's grade level.</li>
            @endforelse
            <li class="empty-list" id="emptyArchived" style="display:none;">No archived conversations.</li>
            <li class="empty-list" id="emptyInbox" style="display:none;">No conversations in your inbox.</li>
        </ul>
    </aside>

    {{-- ═══ CHAT COLUMN (Screenshot 1) ═══ --}}
    <section class="chat" aria-label="Conversation">
        @if($selectedTeacher)
            {{-- Solid Navy Header with Back Arrow and Tri-Color Strip --}}
            <div class="chat-head">
                <a href="{{ route('parent.messages.index') }}" class="chat-back" id="chatBack" aria-label="Back to faculty contacts">
                    <svg class="msg-icon" style="width:24px;height:24px;" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                </a>
                <span class="avatar" id="chatAvatar" style="position: relative;">
                    @if($selectedTeacher->avatar_url)
                        <img src="{{ $selectedTeacher->avatar_url }}" alt="{{ $selectedTeacher->name }}">
                    @else
                        {{ strtoupper(substr($selectedTeacher->first_name ?? $selectedTeacher->name, 0, 1) . substr($selectedTeacher->last_name ?? '', 0, 1)) }}
                    @endif
                    <span class="dot-status {{ $selectedTeacherIsOnline ? 'online' : 'offline' }}" id="chatAvatarStatusDot"></span>
                </span>
                <div class="meta">
                    <b id="chatName">{{ $selectedTeacher->name }}</b>
                    <span class="sub">
                        <i class="dot {{ $selectedTeacherIsOnline ? 'online' : 'offline' }}" id="chatStatusDot"></i>
                        <span id="chatSub">
                            <span id="chatSubInfo">{{ $conversations->firstWhere('teacher.id', $selectedTeacher->id)?->subject_label ?? 'Faculty Member' }}</span>
                            &middot;
                            <span id="chatStatusText" class="status-badge {{ $selectedTeacherIsOnline ? 'online' : 'offline' }}">{{ $selectedTeacherIsOnline ? 'Active' : 'Inactive' }}</span>
                        </span>
                    </span>
                </div>
            </div>

            {{-- Thread Stream --}}
            <div class="thread" id="thread"
                 data-poll-url="{{ route('parent.messages.poll') }}"
                 data-teacher-id="{{ $selectedTeacher->id }}"
                 data-my-id="{{ Auth::id() }}"
                 data-last-id="{{ $chatMessages->last()?->id ?? 0 }}"
                 data-initial-sync="{{ now()->toISOString() }}"
                 aria-live="polite">
                @php $lastDate = null; @endphp
                @forelse($chatMessages as $msg)
                    @php
                        $msgDate = $msg->created_at->format('Y-m-d');
                        $isSent  = (int) $msg->sender_id === (int) Auth::id();
                        $dateLabel = $msg->created_at->isToday() ? 'TODAY' : ($msg->created_at->isYesterday() ? 'YESTERDAY' : strtoupper($msg->created_at->format('M d, Y')));
                        $isDeletedForMe = $msg->hiddenForUsers->contains('id', Auth::id());
                        $isTombstone = $isDeletedForMe || $msg->is_unsent;
                        $displayText = $msg->getDisplayTextForUser((int) Auth::id());
                        $canEdit = $isSent && !$isTombstone && $msg->canBeEditedBy((int) Auth::id());
                        $canUnsend = $isSent && !$isTombstone && $msg->canBeUnsentBy((int) Auth::id());
                    @endphp

                    @if($msgDate !== $lastDate)
                        <div class="day">{{ $dateLabel }}</div>
                        @php $lastDate = $msgDate; @endphp
                    @endif

                    <div class="msg {{ $isSent ? 'me' : 'them' }} {{ $isTombstone ? 'is-tombstone' : '' }} {{ $msg->is_unsent ? 'is-unsent' : '' }}" id="msg-{{ $msg->id }}" data-message-id="{{ $msg->id }}">
                        <div class="col">
                            <div class="bubble-row">
                                @if(!$isDeletedForMe && !$msg->is_unsent)
                                    <div class="msg-reaction-wrapper">
                                        <button type="button" class="msg-action-btn msg-react-btn" data-trigger="react-picker" data-id="{{ $msg->id }}" title="React with emoji" aria-label="React">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
                                        </button>
                                        <div class="reaction-picker-bubble" hidden id="reaction-picker-{{ $msg->id }}">
                                            @foreach(\App\Models\MessageReaction::VALID_REACTIONS as $rKey => $rEmoji)
                                                <button type="button" class="reaction-picker-btn" data-react="{{ $rKey }}" data-msg-id="{{ $msg->id }}" title="{{ ucfirst($rKey) }}">{{ $rEmoji }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                @if(!$isDeletedForMe)
                                    <div class="msg-actions">
                                        <button type="button" class="msg-action-btn" data-trigger="menu" title="Options" aria-label="Options">
                                            <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor">
                                                <circle cx="8" cy="2.5" r="1.5"/>
                                                <circle cx="8" cy="8" r="1.5"/>
                                                <circle cx="8" cy="13.5" r="1.5"/>
                                            </svg>
                                        </button>
                                        <div class="action-dropdown" hidden>
                                            @if($canEdit)
                                                <button type="button" data-action="edit" data-id="{{ $msg->id }}">Edit</button>
                                            @endif
                                            @if($canUnsend)
                                                <button type="button" data-action="unsend" data-id="{{ $msg->id }}" class="danger">Unsend for Everyone</button>
                                            @endif
                                            <button type="button" data-action="delete-for-me" data-id="{{ $msg->id }}">Delete for Me</button>
                                        </div>
                                    </div>
                                @endif
                                <span class="bubble {{ $isTombstone ? 'tombstone' : '' }}">@if($isTombstone)<em>{{ $displayText }}</em>@else{{ $displayText }}@endif</span>
                            </div>
                            @php
                                $msgReactions = $msg->getReactionsSummary(Auth::id());
                            @endphp
                            <div class="msg-reactions-bar" id="reactions-bar-{{ $msg->id }}" style="{{ empty($msgReactions) ? 'display:none;' : '' }}">
                                @foreach($msgReactions as $r)
                                    <button type="button" class="reaction-pill {{ $r['has_reacted'] ? 'has-reacted' : '' }}" data-react="{{ $r['reaction'] }}" data-msg-id="{{ $msg->id }}">
                                        <span>{{ $r['emoji'] }}</span>
                                        <span class="reaction-count">{{ $r['count'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                            <span class="stamp">
                                @if($msg->is_edited && !$isTombstone)
                                    <span class="edited-badge">(edited)</span>
                                @endif
                                <span>{{ $msg->created_at->format('h:i A') }}</span>
                                @if($isSent && !$isTombstone)
                                    &middot; <b class="read-receipt {{ $msg->is_read ? 'read' : '' }}" data-read-indicator="true">{{ $msg->is_read ? 'Read' : 'Sent' }}</b>
                                @endif
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="no-chat">
                        <svg class="msg-icon" style="width:48px;height:48px;" viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12z"/></svg>
                        <h4>Start the conversation</h4>
                        <p>Say hello to {{ $selectedTeacher->name }} below.</p>
                    </div>
                @endforelse
            </div>

            @php
                $nowPht = \Carbon\Carbon::now('Asia/Manila');
                $isQuietHours = $nowPht->hour >= 18 || $nowPht->hour < 7;
            @endphp

            @if($isQuietHours)
                <div class="quiet-hours-banner" id="quietHoursBanner" style="background: linear-gradient(135deg, #1e293b, #0f172a); color: #f8fafc; padding: 12px 18px; border-radius: 14px; margin: 10px 16px; display: flex; align-items: center; gap: 12px; border: 1px solid rgba(255, 222, 27, 0.35); font-size: 0.84rem; box-shadow: 0 4px 14px rgba(0,0,0,0.18);">
                    <span style="font-size: 1.4rem; line-height: 1;">🌙</span>
                    <div style="flex: 1;">
                        <div style="color: #ffde1b; font-weight: 800; font-size: 0.88rem; display: flex; align-items: center; gap: 6px;">
                            <span>Faculty Quiet Hours Active (6:00 PM – 7:00 AM)</span>
                            <span style="font-size: 0.65rem; background: rgba(255, 222, 27, 0.2); color: #ffde1b; padding: 1px 6px; border-radius: 999px; border: 1px solid rgba(255, 222, 27, 0.4);">OFF-DUTY</span>
                        </div>
                        <div style="font-size: 0.76rem; color: #cbd5e1; margin-top: 3px; line-height: 1.35;">
                            CCA teachers are off-duty. In accordance with faculty wellness policies, direct messaging to teachers is paused after 6:00 PM. You can message this teacher tomorrow starting at 7:00 AM.
                        </div>
                    </div>
                </div>
            @endif

            {{-- Composer Bar --}}
            <form class="composer {{ $isQuietHours ? 'composer-disabled' : '' }}" id="msg-form" action="{{ route('parent.messages.store') }}" method="POST"
                  data-send-url="{{ route('parent.messages.store') }}" autocomplete="off">
                @csrf
                <input type="hidden" name="receiver_id" value="{{ $selectedTeacher->id }}">
                <div class="composer-row">
                    <textarea id="msg-textarea" name="message_text" rows="1" enterkeyhint="send" placeholder="{{ $isQuietHours ? 'Messaging to teachers is paused after 6:00 PM (Quiet Hours)...' : 'Type a message to ' . $selectedTeacher->name . '...' }}" maxlength="1000" {{ $isQuietHours ? 'disabled' : 'required' }}></textarea>
                    <button class="send" id="msg-send-btn" type="submit" aria-label="Send message" {{ $isQuietHours ? 'disabled style=opacity:0.45;cursor:not-allowed;' : '' }}>
                        <svg class="msg-icon" viewBox="0 0 24 24"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/></svg>
                    </button>
                </div>
                <div class="hint">{{ $isQuietHours ? 'Faculty Quiet Hours are active. Direct messaging opens again at 7:00 AM.' : 'Press Enter to send · Shift+Enter for new line' }}</div>
            </form>
        @else
            <div class="no-chat" style="margin: auto;">
                <svg class="msg-icon" style="width:56px;height:56px;" viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12z"/></svg>
                <h4>Select a Teacher</h4>
                <p>Choose an instructor from the roster on the left to start direct messaging.</p>
            </div>
        @endif
    </section>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const isMobile = () => window.matchMedia('(max-width: 768px)').matches;
    const panel    = document.getElementById('panel');
    const thread   = document.getElementById('thread');
    const textarea = document.getElementById('msg-textarea');
    const form     = document.getElementById('msg-form');
    const sendBtn  = document.getElementById('msg-send-btn');
    const search    = document.getElementById('search');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
                   || document.querySelector('input[name="_token"]')?.value || '';
    let   lastId    = parseInt(thread?.dataset?.lastId, 10) || 0;
    let   lastSync  = thread?.dataset?.initialSync || new Date().toISOString();

    // ── Apply in-chat class on mobile when conversation is active ──
    if (panel && panel.dataset.view === 'chat' && isMobile()) {
        document.body.classList.add('in-chat');
    }

    // ── Instant Mobile Chat Exit Handler ──
    const chatBack = document.getElementById('chatBack');
    function exitChat(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (panel) {
            panel.dataset.view = 'list';
        }
        document.body.classList.remove('in-chat');

        // Cleanly update URL without reloading so user is on /parent/messages
        try {
            const url = new URL(window.location.href);
            url.searchParams.delete('teacher_id');
            url.searchParams.delete('parent_id');
            window.history.pushState({ view: 'list' }, '', url.pathname);
        } catch (err) {}
        return false;
    }

    if (chatBack) {
        chatBack.addEventListener('click', exitChat);
        chatBack.addEventListener('touchend', exitChat);
    }

    // Handle browser back button (popstate)
    window.addEventListener('popstate', function () {
        const urlParams = new URLSearchParams(window.location.search);
        if (!urlParams.has('teacher_id') && !urlParams.has('parent_id')) {
            if (panel) panel.dataset.view = 'list';
            document.body.classList.remove('in-chat');
        } else if (panel && isMobile()) {
            panel.dataset.view = 'chat';
            document.body.classList.add('in-chat');
        }
    });

    // ── Auto-scroll thread to bottom ──
    if (thread) {
        thread.scrollTop = thread.scrollHeight;
    }

    // ════════════════════════════════════════════════════════════
    //  Conversation Tabs, Filtering & Speech Bubble Popovers
    // ════════════════════════════════════════════════════════════
    let activeTab = 'inbox'; // 'inbox' or 'archived'
    const tabButtons = document.querySelectorAll('.conv-tab');
    const contactItems = document.querySelectorAll('#contactList .contact-item');
    const emptyInbox = document.getElementById('emptyInbox');
    const emptyArchived = document.getElementById('emptyArchived');

    function filterConversations() {
        const q = search ? search.value.toLowerCase().trim() : '';
        let visibleCount = 0;

        contactItems.forEach(li => {
            const isArchived = li.dataset.archived === 'true';
            const matchesTab = (activeTab === 'archived') ? isArchived : !isArchived;

            if (!matchesTab) {
                li.style.display = 'none';
                return;
            }

            const link = li.querySelector('.contact');
            const name = link ? (link.dataset.name || '') : '';
            const matchesSearch = !q || name.includes(q);

            if (matchesSearch) {
                li.style.display = '';
                visibleCount++;
            } else {
                li.style.display = 'none';
            }
        });

        if (emptyInbox) {
            emptyInbox.style.display = (activeTab === 'inbox' && visibleCount === 0) ? '' : 'none';
        }
        if (emptyArchived) {
            emptyArchived.style.display = (activeTab === 'archived' && visibleCount === 0) ? '' : 'none';
        }
    }

    function updateTabBadges() {
        let inboxN = 0;
        let archivedN = 0;
        contactItems.forEach(li => {
            if (li.dataset.archived === 'true') archivedN++;
            else inboxN++;
        });
        const inboxBadge = document.getElementById('inboxCount');
        const archivedBadge = document.getElementById('archivedCount');
        if (inboxBadge) inboxBadge.textContent = inboxN;
        if (archivedBadge) {
            archivedBadge.textContent = archivedN;
            if (archivedN > 0) archivedBadge.classList.add('highlight');
            else archivedBadge.classList.remove('highlight');
        }
    }

    tabButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            tabButtons.forEach(b => {
                b.classList.remove('active');
                b.setAttribute('aria-selected', 'false');
            });
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');
            activeTab = this.dataset.tab;
            closeAllConvPopovers();
            filterConversations();
        });
    });

    if (search) {
        search.addEventListener('input', filterConversations);
    }

    function closeAllConvPopovers() {
        document.querySelectorAll('.conv-popover').forEach(p => p.setAttribute('hidden', ''));
        document.querySelectorAll('.conv-opt-btn').forEach(b => b.classList.remove('active'));
    }

    // Toggle speech bubble popover for conversation
    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-conv-trigger="menu"]');
        if (trigger) {
            e.preventDefault();
            e.stopPropagation();
            const partnerId = trigger.dataset.partnerId;
            const popover = document.getElementById(`conv-popover-${partnerId}`);
            if (popover) {
                const isHidden = popover.hasAttribute('hidden');
                closeAllConvPopovers();
                if (isHidden) {
                    popover.removeAttribute('hidden');
                    trigger.classList.add('active');
                }
            }
            return;
        }

        // Close on outside click
        if (!e.target.closest('.conv-popover')) {
            closeAllConvPopovers();
        }
    });

    // Handle Conversation Popover Actions: Archive, Unarchive, Delete
    document.addEventListener('click', function (e) {
        const convActionBtn = e.target.closest('[data-conv-action]');
        if (!convActionBtn) return;

        e.preventDefault();
        e.stopPropagation();

        const action = convActionBtn.dataset.convAction;
        const partnerId = convActionBtn.dataset.partnerId;
        const cardItem = document.querySelector(`.contact-item[data-partner-id="${partnerId}"]`);
        closeAllConvPopovers();

        if (action === 'archive') {
            fetch(`/messages/conversations/${partnerId}/archive`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    if (cardItem) {
                        cardItem.dataset.archived = 'true';
                        convActionBtn.dataset.convAction = 'unarchive';
                        const lbl = cardItem.querySelector('[data-conv-label="true"]');
                        const sub = cardItem.querySelector('[data-conv-sub="true"]');
                        if (lbl) lbl.textContent = 'Unarchive chat';
                        if (sub) sub.textContent = 'Move back to Inbox';
                    }
                    updateTabBadges();
                    filterConversations();
                }
            })
            .catch(() => {});
        } else if (action === 'unarchive') {
            fetch(`/messages/conversations/${partnerId}/unarchive`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    if (cardItem) {
                        cardItem.dataset.archived = 'false';
                        convActionBtn.dataset.convAction = 'archive';
                        const lbl = cardItem.querySelector('[data-conv-label="true"]');
                        const sub = cardItem.querySelector('[data-conv-sub="true"]');
                        if (lbl) lbl.textContent = 'Archive chat';
                        if (sub) sub.textContent = 'Hide from main inbox';
                    }
                    updateTabBadges();
                    filterConversations();
                }
            })
            .catch(() => {});
        } else if (action === 'delete') {
            if (!confirm('Are you sure you want to delete this chat? This will clear all messages and tombstones for you.')) {
                return;
            }
            fetch(`/messages/conversations/${partnerId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    if (cardItem) {
                        const preview = cardItem.querySelector('[data-teacher-preview]');
                        if (preview) {
                            preview.textContent = 'No messages yet';
                            preview.classList.remove('unread');
                        }
                        const timeEl = cardItem.querySelector('time');
                        if (timeEl) timeEl.textContent = '';
                        const badge = cardItem.querySelector('[data-teacher-badge]');
                        if (badge) badge.remove();
                    }
                    if (thread && thread.dataset.teacherId == partnerId) {
                        lastSync = data.cleared_at || new Date().toISOString();
                        lastId = 0;
                        thread.dataset.lastId = '0';
                        thread.dataset.initialSync = lastSync;

                        thread.innerHTML = `
                            <div class="no-chat">
                                <svg class="msg-icon" style="width:48px;height:48px;" viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12z"/></svg>
                                <h4>Start the conversation</h4>
                                <p>You have cleared this chat history. Send a message below to start fresh.</p>
                            </div>
                        `;
                    }
                }
            })
            .catch(() => {});
        }
    });

    // Initialize tabs & badges
    updateTabBadges();
    filterConversations();

    // ── Auto-resize Textarea & Enter-to-Send ──
    if (textarea && form) {
        function autosize() {
            textarea.style.height = 'auto';
            textarea.style.height = Math.min(textarea.scrollHeight, 120) + 'px';
            if (sendBtn) sendBtn.disabled = !textarea.value.trim();
        }

        function triggerSend() {
            if (!textarea.value.trim()) return;
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else if (sendBtn) {
                sendBtn.click();
            } else {
                form.dispatchEvent(new Event('submit', { cancelable: true }));
            }
        }

        textarea.addEventListener('input', function (e) {
            // Intercept mobile virtual keyboard send / line break
            if (e.inputType === 'insertLineBreak' && !e.shiftKey) {
                const val = textarea.value;
                if (val.trim()) {
                    textarea.value = val.replace(/[\r\n]+$/, '');
                    triggerSend();
                    return;
                }
            }
            autosize();
        });

        textarea.addEventListener('keydown', function (e) {
            const isEnter = (e.key === 'Enter' || e.keyCode === 13 || e.which === 13);
            if (isEnter && !e.shiftKey) {
                e.preventDefault();
                e.stopPropagation();
                triggerSend();
            }
        });
    }

    // ══════════════════════════════════════════════
    //  AJAX Real-Time Messaging & 2.5s Polling Loop
    // ══════════════════════════════════════════════
    if (!thread) return; // no active conversation

    const pollUrl         = thread.dataset.pollUrl;
    const teacherId       = thread.dataset.teacherId;
    const myId            = parseInt(thread.dataset.myId, 10);
    lastId          = parseInt(thread.dataset.lastId, 10) || 0;
    lastSync        = thread.dataset.initialSync || new Date().toISOString();
    const sendUrl         = form?.dataset.sendUrl || '';
    const baseTitle       = document.title;

    function escapeHtml(str) {
        return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function isNearBottom() {
        return (thread.scrollHeight - thread.scrollTop - thread.clientHeight) < 90;
    }

    // Subtle audio chime on new incoming message
    function playMessageChime() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const now = ctx.currentTime;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();

            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, now); // D5
            osc.frequency.exponentialRampToValueAtTime(880, now + 0.12); // A5
            gain.gain.setValueAtTime(0.08, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.28);

            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now);
            osc.stop(now + 0.3);
        } catch (e) {}
    }

    function appendBubble(msg) {
        const isSent = parseInt(msg.sender_id, 10) === myId;
        const isDeletedForMe = Boolean(msg.is_deleted_for_me);
        const isTombstone = Boolean(msg.is_tombstone || msg.is_unsent || isDeletedForMe);
        const displayText = msg.display_text || (isTombstone 
            ? (isDeletedForMe ? 'You deleted a message' : (isSent ? 'You deleted a message' : ((msg.sender_name || 'User') + ' deleted this message')))
            : (msg.content || msg.message_text));

        const row = document.createElement('div');
        row.className = `msg ${isSent ? 'me' : 'them'} ${isTombstone ? 'is-tombstone' : ''} ${msg.is_unsent ? 'is-unsent' : ''}`;
        if (msg.id) {
            row.id = `msg-${msg.id}`;
            row.dataset.messageId = msg.id;
        }

        const col = document.createElement('div');
        col.className = 'col';

        const bubbleRow = document.createElement('div');
        bubbleRow.className = 'bubble-row';

        // Options dropdown button for participants
        if (msg.id && !isDeletedForMe) {
            if (!isUnsent) {
                const reactWrapper = document.createElement('div');
                reactWrapper.className = 'msg-reaction-wrapper';
                reactWrapper.innerHTML = `
                    <button type="button" class="msg-action-btn msg-react-btn" data-trigger="react-picker" data-id="${msg.id}" title="React with emoji" aria-label="React">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
                    </button>
                    <div class="reaction-picker-bubble" hidden id="reaction-picker-${msg.id}">
                        <button type="button" class="reaction-picker-btn" data-react="like" data-msg-id="${msg.id}" title="Like">👍</button>
                        <button type="button" class="reaction-picker-btn" data-react="heart" data-msg-id="${msg.id}" title="Heart">❤️</button>
                        <button type="button" class="reaction-picker-btn" data-react="laugh" data-msg-id="${msg.id}" title="Laugh">😂</button>
                        <button type="button" class="reaction-picker-btn" data-react="wow" data-msg-id="${msg.id}" title="Wow">😮</button>
                        <button type="button" class="reaction-picker-btn" data-react="sad" data-msg-id="${msg.id}" title="Sad">😢</button>
                        <button type="button" class="reaction-picker-btn" data-react="pray" data-msg-id="${msg.id}" title="Pray">🙏</button>
                    </div>
                `;
                bubbleRow.appendChild(reactWrapper);
            }

            const actions = document.createElement('div');
            actions.className = 'msg-actions';
            
            let menuButtons = '';
            if (isSent && !isTombstone) {
                if (msg.can_edit) {
                    menuButtons += `<button type="button" data-action="edit" data-id="${msg.id}">Edit</button>`;
                }
                if (msg.can_unsend) {
                    menuButtons += `<button type="button" data-action="unsend" data-id="${msg.id}" class="danger">Unsend for Everyone</button>`;
                }
            }
            menuButtons += `<button type="button" data-action="delete-for-me" data-id="${msg.id}">Delete for Me</button>`;

            actions.innerHTML = `
                <button type="button" class="msg-action-btn" data-trigger="menu" title="Options" aria-label="Options">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor">
                        <circle cx="8" cy="2.5" r="1.5"/>
                        <circle cx="8" cy="8" r="1.5"/>
                        <circle cx="8" cy="13.5" r="1.5"/>
                    </svg>
                </button>
                <div class="action-dropdown" hidden>${menuButtons}</div>
            `;
            bubbleRow.appendChild(actions);
        }

        const bubble = document.createElement('span');
        bubble.className = 'bubble' + (isTombstone ? ' tombstone' : '');
        if (isTombstone) {
            bubble.innerHTML = `<em>${escapeHtml(displayText)}</em>`;
        } else {
            bubble.textContent = displayText;
        }
        bubbleRow.appendChild(bubble);

        const stamp = document.createElement('span');
        stamp.className = 'stamp';
        const editedHtml = (msg.is_edited && !isTombstone) ? '<span class="edited-badge">(edited)</span>' : '';
        const receiptHtml = (isSent && !isTombstone) 
            ? ` &middot; <b class="read-receipt ${msg.is_read ? 'read' : ''}" data-read-indicator="true">${msg.is_read ? 'Read' : 'Sent'}</b>` 
            : '';
        stamp.innerHTML = `${editedHtml}<span>${msg.time || msg.time_label || 'Just now'}</span>${receiptHtml}`;

        const reactionsBar = document.createElement('div');
        reactionsBar.className = 'msg-reactions-bar';
        reactionsBar.id = `reactions-bar-${msg.id}`;
        renderReactionsInto(reactionsBar, msg.reactions || [], msg.id);

        col.appendChild(bubbleRow);
        col.appendChild(reactionsBar);
        col.appendChild(stamp);
        row.appendChild(col);

        const empty = thread.querySelector('.no-chat');
        if (empty) empty.remove();
        thread.appendChild(row);
        return row;
    }

    function reconcileMessage(msg) {
        let row = document.getElementById(`msg-${msg.id}`) || thread.querySelector(`[data-message-id="${msg.id}"]`);
        
        if (row) {
            // Existing node: patch state
            const bubble = row.querySelector('.bubble');
            const stamp = row.querySelector('.stamp');
            const actions = row.querySelector('.msg-actions');
            const isSent = parseInt(msg.sender_id, 10) === myId;
            const isDeletedForMe = Boolean(msg.is_deleted_for_me);
            const isTombstone = Boolean(msg.is_tombstone || msg.is_unsent || isDeletedForMe);
            const displayText = msg.display_text || (isTombstone 
                ? (isDeletedForMe ? 'You deleted a message' : (isSent ? 'You deleted a message' : ((msg.sender_name || 'User') + ' deleted this message')))
                : (msg.content || msg.message_text));

            if (isTombstone) {
                row.classList.add('is-tombstone');
                if (msg.is_unsent) row.classList.add('is-unsent');
                if (bubble) {
                    bubble.className = 'bubble tombstone';
                    bubble.innerHTML = `<em>${escapeHtml(displayText)}</em>`;
                }
                stamp?.querySelector('.edited-badge')?.remove();
                stamp?.querySelector('[data-read-indicator="true"]')?.remove();

                if (actions) {
                    if (isDeletedForMe) {
                        actions.remove();
                    } else {
                        const dropdown = actions.querySelector('.action-dropdown');
                        if (dropdown) {
                            dropdown.innerHTML = `<button type="button" data-action="delete-for-me" data-id="${msg.id}">Delete for Me</button>`;
                        }
                    }
                }
            } else if (msg.is_edited) {
                if (bubble) {
                    bubble.textContent = displayText;
                }
                if (stamp && !stamp.querySelector('.edited-badge')) {
                    const badge = document.createElement('span');
                    badge.className = 'edited-badge';
                    badge.textContent = '(edited)';
                    stamp.prepend(badge);
                }
            }

            // Read receipt
            const indicator = row.querySelector('[data-read-indicator="true"]');
            if (indicator && msg.is_read && !isTombstone) {
                indicator.classList.add('read');
                indicator.textContent = 'Read';
            }

            // Expiration of edit button
            if (actions && actions.querySelector('[data-action="edit"]')) {
                const editBtn = actions.querySelector('[data-action="edit"]');
                if (!msg.can_edit && editBtn) {
                    editBtn.remove();
                }
            }

            // Sync reactions
            if (msg.reactions) {
                let rBar = row.querySelector('.msg-reactions-bar');
                if (!rBar) {
                    rBar = document.createElement('div');
                    rBar.className = 'msg-reactions-bar';
                    rBar.id = `reactions-bar-${msg.id}`;
                    row.querySelector('.col')?.insertBefore(rBar, stamp);
                }
                renderReactionsInto(rBar, msg.reactions, msg.id);
            }
        } else {
            // New node: append
            appendBubble(msg);
        }
    }

    function renderReactionsInto(container, reactions, msgId) {
        if (!container) return;
        if (!reactions || reactions.length === 0) {
            container.style.display = 'none';
            container.innerHTML = '';
            return;
        }
        container.style.display = 'flex';
        container.innerHTML = reactions.map(r => `
            <button type="button" class="reaction-pill ${r.has_reacted ? 'has-reacted' : ''}" data-react="${r.reaction}" data-msg-id="${msgId}" title="${r.reaction}">
                <span>${r.emoji}</span>
                <span class="reaction-count">${r.count}</span>
            </button>
        `).join('');
    }

    async function toggleReaction(msgId, reactionKey) {
        try {
            const res = await fetch(`/messages/${msgId}/react`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ reaction: reactionKey })
            });
            const data = await res.json();
            if (data.success) {
                let rBar = document.getElementById(`reactions-bar-${msgId}`);
                if (!rBar) {
                    const row = document.getElementById(`msg-${msgId}`);
                    rBar = document.createElement('div');
                    rBar.className = 'msg-reactions-bar';
                    rBar.id = `reactions-bar-${msgId}`;
                    const stamp = row?.querySelector('.stamp');
                    row?.querySelector('.col')?.insertBefore(rBar, stamp);
                }
                if (rBar) {
                    renderReactionsInto(rBar, data.reactions, msgId);
                }
            }
        } catch (e) {
            console.error('Reaction error', e);
        }
    }

    function positionReactionPicker(picker, triggerBtn) {
        if (!picker || !triggerBtn) return;
        const threadEl = document.getElementById('msg-chat-body') || document.querySelector('.chat-thread');
        const triggerRect = triggerBtn.getBoundingClientRect();
        const wrapper = picker.parentElement;
        const wrapperRect = wrapper ? wrapper.getBoundingClientRect() : triggerRect;
        const threadRect = threadEl ? threadEl.getBoundingClientRect() : { top: 0, bottom: window.innerHeight, left: 0, right: window.innerWidth };

        // 1. Vertical positioning: prefer above, flip below if tight space above trigger
        const pickerHeight = picker.offsetHeight || 44;
        const spaceAbove = triggerRect.top - threadRect.top;
        if (spaceAbove < pickerHeight + 14) {
            picker.style.bottom = 'auto';
            picker.style.top = 'calc(100% + 6px)';
        } else {
            picker.style.top = 'auto';
            picker.style.bottom = 'calc(100% + 6px)';
        }

        // 2. Horizontal positioning: clamp within thread boundaries so it NEVER cuts off
        const pickerWidth = picker.offsetWidth || 230;
        const minScreenX = threadRect.left + 8;
        const maxScreenX = Math.max(minScreenX, threadRect.right - 8 - pickerWidth);

        // Center the picker horizontally over the trigger button by default
        const idealScreenX = (triggerRect.left + triggerRect.width / 2) - (pickerWidth / 2);
        const clampedScreenX = Math.max(minScreenX, Math.min(idealScreenX, maxScreenX));

        // Convert the clamped screen X to a relative offset within the wrapper
        const relativeLeft = Math.round(clampedScreenX - wrapperRect.left);
        picker.style.left = relativeLeft + 'px';
        picker.style.right = 'auto';
    }

    // Global listener for options dropdowns and message actions
    document.addEventListener('click', function (e) {
        // 1. Toggle dropdown menu
        const menuBtn = e.target.closest('[data-trigger="menu"]');
        if (menuBtn) {
            e.stopPropagation();
            const parentActions = menuBtn.closest('.msg-actions');
            const dropdown = parentActions ? parentActions.querySelector('.action-dropdown') : null;
            if (dropdown) {
                const isCurrentlyHidden = dropdown.hasAttribute('hidden');
                // Close all other dropdowns
                document.querySelectorAll('.action-dropdown').forEach(d => {
                    d.setAttribute('hidden', '');
                    d.closest('.msg-actions')?.classList.remove('active');
                });
                document.querySelectorAll('.reaction-picker-bubble').forEach(p => {
                    p.setAttribute('hidden', '');
                    p.closest('.msg-reaction-wrapper')?.classList.remove('active');
                });
                if (isCurrentlyHidden) {
                    dropdown.removeAttribute('hidden');
                    parentActions.classList.add('active');

                    // Auto-adjust positioning: only flip up if space below is limited AND enough space above
                    if (thread) {
                        const rect = dropdown.getBoundingClientRect();
                        const threadRect = thread.getBoundingClientRect();
                        const spaceBelow = threadRect.bottom - rect.top;
                        const spaceAbove = rect.bottom - threadRect.top;
                        if (spaceBelow < rect.height + 20 && spaceAbove > rect.height + 40) {
                            dropdown.style.top = 'auto';
                            dropdown.style.bottom = '100%';
                            dropdown.style.marginBottom = '6px';
                            dropdown.style.marginTop = '0';
                        } else {
                            dropdown.style.top = '100%';
                            dropdown.style.bottom = 'auto';
                            dropdown.style.marginTop = '6px';
                            dropdown.style.marginBottom = '0';
                        }
                    }
                }
            }
            return;
        }

        // 2. Reaction picker toggle
        const reactTrigger = e.target.closest ? e.target.closest('[data-trigger="react-picker"]') : null;
        if (reactTrigger) {
            e.preventDefault();
            e.stopPropagation();
            const msgId = reactTrigger.dataset.id || reactTrigger.getAttribute('data-id');
            const wrapper = reactTrigger.closest('.msg-reaction-wrapper');
            const picker = (wrapper ? wrapper.querySelector('.reaction-picker-bubble') : null)
                        || (msgId ? document.getElementById('reaction-picker-' + msgId) : null);
            if (picker) {
                const isHidden = picker.hasAttribute('hidden');
                document.querySelectorAll('.reaction-picker-bubble').forEach(p => {
                    p.setAttribute('hidden', '');
                    p.closest('.msg-reaction-wrapper')?.classList.remove('active');
                });
                document.querySelectorAll('.action-dropdown').forEach(d => {
                    d.setAttribute('hidden', '');
                    d.closest('.msg-actions')?.classList.remove('active');
                });
                if (isHidden) {
                    picker.removeAttribute('hidden');
                    wrapper?.classList.add('active');
                    positionReactionPicker(picker, reactTrigger);
                }
            }
            return;
        }

        // 3. Reaction button clicked
        const reactBtn = e.target.closest ? e.target.closest('[data-react]') : null;
        if (reactBtn) {
            e.stopPropagation();
            const reactionKey = reactBtn.dataset.react || reactBtn.getAttribute('data-react');
            const msgId = reactBtn.dataset.msgId || reactBtn.getAttribute('data-msg-id');
            document.querySelectorAll('.reaction-picker-bubble').forEach(p => {
                p.setAttribute('hidden', '');
                p.closest('.msg-reaction-wrapper')?.classList.remove('active');
            });
            if (msgId && reactionKey) {
                toggleReaction(msgId, reactionKey);
            }
            return;
        }

        // 4. Action clicks
        const msgActionBtn = e.target.closest ? e.target.closest('[data-action]') : null;
        if (msgActionBtn) {
            e.stopPropagation();
            const action = msgActionBtn.dataset.action || msgActionBtn.getAttribute('data-action');
            const msgId = msgActionBtn.dataset.id || msgActionBtn.getAttribute('data-id');
            // Close dropdowns & pickers
            document.querySelectorAll('.action-dropdown').forEach(d => {
                d.setAttribute('hidden', '');
                d.closest('.msg-actions')?.classList.remove('active');
            });
            document.querySelectorAll('.reaction-picker-bubble').forEach(p => {
                p.setAttribute('hidden', '');
                p.closest('.msg-reaction-wrapper')?.classList.remove('active');
            });

            if (action === 'edit') {
                triggerEdit(msgId);
            } else if (action === 'unsend') {
                triggerUnsend(msgId);
            } else if (action === 'delete-for-me') {
                triggerDeleteForMe(msgId);
            }
            return;
        }

        // Clicking outside closes all dropdowns and pickers
        document.querySelectorAll('.action-dropdown').forEach(d => {
            d.setAttribute('hidden', '');
            d.closest('.msg-actions')?.classList.remove('active');
        });
        document.querySelectorAll('.reaction-picker-bubble').forEach(p => {
            p.setAttribute('hidden', '');
            p.closest('.msg-reaction-wrapper')?.classList.remove('active');
        });
    });

    function triggerEdit(messageId) {
        const row = document.getElementById(`msg-${messageId}`) || thread.querySelector(`[data-message-id="${messageId}"]`);
        const bubble = row?.querySelector('.bubble');
        if (!bubble) return;

        const currentText = bubble.textContent.trim();
        const newText = prompt('Edit your message (valid within 15 minutes):', currentText);

        if (!newText || newText.trim() === '' || newText.trim() === currentText) return;

        fetch(`/messages/${messageId}`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ content: newText.trim() })
        })
        .then(r => r.json().then(data => ({ ok: r.ok, data })))
        .then(res => {
            if (!res.ok) {
                alert(res.data.message || 'Failed to edit message.');
                return;
            }
            bubble.textContent = res.data.data.content;
            const stamp = row.querySelector('.stamp');
            if (stamp && !stamp.querySelector('.edited-badge')) {
                const badge = document.createElement('span');
                badge.className = 'edited-badge';
                badge.textContent = '(edited)';
                stamp.prepend(badge);
            }
            poll();
        })
        .catch(() => alert('Network error while editing message.'));
    }

    function triggerUnsend(messageId) {
        if (!confirm('Unsend this message for everyone? This cannot be undone.')) return;

        fetch(`/messages/${messageId}/unsend`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => r.json().then(data => ({ ok: r.ok, data })))
        .then(res => {
            if (!res.ok) {
                alert(res.data.message || 'Failed to unsend message.');
                return;
            }
            const row = document.getElementById(`msg-${messageId}`) || thread.querySelector(`[data-message-id="${messageId}"]`);
            if (row) {
                row.classList.add('is-tombstone');
                row.classList.add('is-unsent');
                const bubble = row.querySelector('.bubble');
                if (bubble) {
                    bubble.className = 'bubble tombstone';
                    bubble.innerHTML = '<em>You deleted a message</em>';
                }
                row.querySelector('.msg-actions')?.remove();
                row.querySelector('.edited-badge')?.remove();
                row.querySelector('[data-read-indicator="true"]')?.remove();
            }
            poll();
        })
        .catch(() => alert('Network error while unsending message.'));
    }

    function triggerDeleteForMe(messageId) {
        if (!confirm('Delete this message for yourself? It will remain visible to other participants.')) return;

        fetch(`/messages/${messageId}/for-me`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => r.json().then(data => ({ ok: r.ok, data })))
        .then(res => {
            if (!res.ok) {
                alert(res.data.message || 'Failed to delete message.');
                return;
            }
            const row = document.getElementById(`msg-${messageId}`) || thread.querySelector(`[data-message-id="${messageId}"]`);
            if (row) {
                row.classList.add('is-tombstone');
                row.classList.add('is-deleted-for-me');
                const bubble = row.querySelector('.bubble');
                if (bubble) {
                    bubble.className = 'bubble tombstone';
                    bubble.innerHTML = '<em>You deleted a message</em>';
                }
                row.querySelector('.msg-actions')?.remove();
                row.querySelector('.edited-badge')?.remove();
                row.querySelector('[data-read-indicator="true"]')?.remove();
            }
            poll();
        })
        .catch(() => alert('Network error while deleting message.'));
    }

    function applyReadReceipts(readIds) {
        if (!Array.isArray(readIds) || readIds.length === 0) return;
        readIds.forEach(id => {
            const row = thread.querySelector(`[data-message-id="${id}"]`);
            if (row) {
                const indicator = row.querySelector('[data-read-indicator="true"]');
                if (indicator && !indicator.classList.contains('read')) {
                    indicator.classList.add('read');
                    indicator.textContent = 'Read';
                }
            }
        });
    }

    function updateUnreadBadges(count) {
        const pill = document.getElementById('unreadPill');
        const text = document.getElementById('unreadText');
        if (pill && text) {
            text.textContent = count + ' Unread';
            pill.style.display = count > 0 ? 'inline-flex' : 'none';
        }

        const sideBadge = document.getElementById('sidebarMsgBadgeParent');
        if (sideBadge) {
            sideBadge.style.display = count > 0 ? '' : 'none';
            sideBadge.textContent = count > 99 ? '99+' : count;
        }

        const bnavBadge = document.getElementById('portalBnavMsgBadge');
        if (bnavBadge) {
            bnavBadge.style.display = count > 0 ? '' : 'none';
            bnavBadge.textContent = count > 99 ? '99+' : count;
        }
    }

    // ── AJAX Send (Instant Optimistic Bubble) ──
    if (form && sendUrl) {
        form.addEventListener('submit', function handleSendMessage(e) {
            e.preventDefault();
            const text = textarea.value.trim();
            if (!text) return;

            // Clear textarea immediately
            textarea.value = '';
            textarea.style.height = '48px';
            if (sendBtn) sendBtn.disabled = true;

            // Optimistic bubble
            const tempBubble = appendBubble({
                id: null,
                sender_id: myId,
                message_text: text,
                time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
                is_read: false
            });
            thread.scrollTop = thread.scrollHeight;

            // Update sidebar preview
            const previewEl = document.querySelector(`[data-teacher-preview="${teacherId}"]`);
            if (previewEl) {
                previewEl.textContent = text.length > 40 ? text.substring(0, 40) + '…' : text;
                previewEl.classList.remove('unread');
            }

            const data = new FormData(form);
            data.set('message_text', text);

            fetch(sendUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: data,
            })
            .then(res => {
                if (!res.ok) return res.json().then(err => { throw err; });
                return res.json();
            })
            .then(json => {
                if (json.id) {
                    tempBubble.id = `msg-${json.id}`;
                    tempBubble.dataset.messageId = json.id;
                    lastId = Math.max(lastId, json.id);
                    if (json.time) {
                        const timeSpan = tempBubble.querySelector('.stamp span');
                        if (timeSpan) timeSpan.textContent = json.time;
                    }

                    // Attach options menu and reaction picker to newly sent bubble
                    const bubbleRow = tempBubble.querySelector('.bubble-row');
                    if (bubbleRow && !bubbleRow.querySelector('.msg-reaction-wrapper')) {
                        const reactWrapper = document.createElement('div');
                        reactWrapper.className = 'msg-reaction-wrapper';
                        reactWrapper.innerHTML = `
                            <button type="button" class="msg-action-btn msg-react-btn" data-trigger="react-picker" data-id="${json.id}" title="React with emoji" aria-label="React">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="15.01" y2="9"/></svg>
                            </button>
                            <div class="reaction-picker-bubble" hidden id="reaction-picker-${json.id}">
                                <button type="button" class="reaction-picker-btn" data-react="like" data-msg-id="${json.id}" title="Like">👍</button>
                                <button type="button" class="reaction-picker-btn" data-react="heart" data-msg-id="${json.id}" title="Heart">❤️</button>
                                <button type="button" class="reaction-picker-btn" data-react="laugh" data-msg-id="${json.id}" title="Laugh">😂</button>
                                <button type="button" class="reaction-picker-btn" data-react="wow" data-msg-id="${json.id}" title="Wow">😮</button>
                                <button type="button" class="reaction-picker-btn" data-react="sad" data-msg-id="${json.id}" title="Sad">😢</button>
                                <button type="button" class="reaction-picker-btn" data-react="pray" data-msg-id="${json.id}" title="Pray">🙏</button>
                            </div>
                        `;
                        bubbleRow.prepend(reactWrapper);
                    }
                    if (bubbleRow && !bubbleRow.querySelector('.msg-actions')) {
                        const actions = document.createElement('div');
                        actions.className = 'msg-actions';
                        actions.innerHTML = `
                            <button type="button" class="msg-action-btn" data-trigger="menu" title="Options" aria-label="Options">
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor">
                                    <circle cx="8" cy="2.5" r="1.5"/>
                                    <circle cx="8" cy="8" r="1.5"/>
                                    <circle cx="8" cy="13.5" r="1.5"/>
                                </svg>
                            </button>
                            <div class="action-dropdown" hidden>
                                <button type="button" data-action="edit" data-id="${json.id}">Edit</button>
                                <button type="button" data-action="unsend" data-id="${json.id}" class="danger">Unsend for Everyone</button>
                                <button type="button" data-action="delete-for-me" data-id="${json.id}">Delete for Me</button>
                            </div>
                        `;
                        bubbleRow.prepend(actions);
                    }
                }
            })
            .catch(() => {
                textarea.value = text;
                form.removeEventListener('submit', handleSendMessage);
                form.submit();
            })
            .finally(() => {
                if (sendBtn) sendBtn.disabled = false;
            });
        });
    }

    // ── 2.5s Polling Loop ──
    let pollInterval = 2500;
    let pollTimer = null;

    function poll() {
        if (!pollUrl || !teacherId) return;
        const url = `${pollUrl}?teacher_id=${teacherId}&last_sync=${encodeURIComponent(lastSync)}&last_id=${lastId}`;

        fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (data.timestamp) {
                lastSync = data.timestamp;
            }

            let receivedNewIncoming = false;

            if (data.messages && data.messages.length > 0) {
                const nearBottom = isNearBottom();
                data.messages.forEach(msg => {
                    const isNew = !document.getElementById(`msg-${msg.id}`) && !thread.querySelector(`[data-message-id="${msg.id}"]`);
                    reconcileMessage(msg);
                    if (isNew && msg.sender_id !== myId) {
                        receivedNewIncoming = true;
                    }
                    if (msg.id) lastId = Math.max(lastId, msg.id);
                });

                if (nearBottom) thread.scrollTop = thread.scrollHeight;

                const lastMsg = data.messages[data.messages.length - 1];
                const previewEl = document.querySelector(`[data-teacher-preview="${teacherId}"]`);
                if (previewEl && lastMsg) {
                    const previewText = lastMsg.display_text || (lastMsg.is_unsent ? 'Message unsent' : (lastMsg.content || lastMsg.message_text || ''));
                    previewEl.textContent = previewText.length > 40 
                        ? previewText.substring(0, 40) + '…' 
                        : previewText;
                }
            }

            if (data.read_ids) {
                applyReadReceipts(data.read_ids);
            }

            if (receivedNewIncoming) {
                playMessageChime();
                if (document.hidden) {
                    document.title = '(1) New Message — Parent Portal';
                }
            }

            if (typeof data.unread_count !== 'undefined') {
                updateUnreadBadges(data.unread_count);
            }

            if (typeof data.is_online !== 'undefined') {
                const isOnline = !!data.is_online;
                const statusLabel = data.status_label || (isOnline ? 'Active' : 'Inactive');

                const statusDot = document.getElementById('chatStatusDot');
                if (statusDot) {
                    statusDot.className = 'dot ' + (isOnline ? 'online' : 'offline');
                }
                const avatarDot = document.getElementById('chatAvatarStatusDot');
                if (avatarDot) {
                    avatarDot.className = 'dot-status ' + (isOnline ? 'online' : 'offline');
                }
                const statusText = document.getElementById('chatStatusText');
                if (statusText) {
                    statusText.textContent = statusLabel;
                    statusText.className = 'status-badge ' + (isOnline ? 'online' : 'offline');
                }

                const contactDot = document.querySelector(`[data-teacher-status-dot="${teacherId}"]`);
                if (contactDot) {
                    contactDot.className = 'dot-status ' + (isOnline ? 'online' : 'offline');
                    contactDot.title = statusLabel;
                }
            }
        })
        .catch(() => {});
    }

    function startPolling() {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(poll, pollInterval);
    }

    startPolling();

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            document.title = baseTitle;
            pollInterval = 2500;
            startPolling();
            poll();
        } else {
            pollInterval = 8000;
            startPolling();
        }
    });

    // Window resize handler for mobile chat toggling
    window.addEventListener('resize', function () {
        if (!isMobile()) {
            document.body.classList.remove('in-chat');
        } else if (panel && panel.dataset.view === 'chat') {
            document.body.classList.add('in-chat');
        }
    });
});
</script>
@endsection
