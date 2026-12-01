@extends('layouts.dashboard')

@section('title', 'Chatbot Logs - Admin')
@section('page_title', 'Chatbot Analytics & Logs')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 750px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="bot" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">System Oversight • Conversational AI Analytics</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Chatbot Analytics & Interaction Logs
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                Real-time query resolutions, keyword intent mapping, user support transcripts, and automated helpdesk interaction diagnostics.
            </p>
        </div>

        <div class="admin-hero-actions">
            <a href="{{ route('admin.reports.chatbot.export') }}" class="btn btn-hero-glass">
                <i data-lucide="download"></i> <span>Export to CSV</span>
            </a>
        </div>
    </div>

    {{-- Aggregate KPI Cards --}}
    @php
        $resRate = $stats['total'] > 0 ? round(($stats['resolved'] / $stats['total']) * 100, 1) : 0;
        $totalVotes = ($stats['helpful'] ?? 0) + ($stats['unhelpful'] ?? 0);
        $helpfulRate = $totalVotes > 0 ? round((($stats['helpful'] ?? 0) / $totalVotes) * 100, 1) : 0;
    @endphp
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px;">
        <div style="background: #ffffff; border-radius: 16px; padding: 20px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 16px;">
            <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(7, 9, 90, 0.08); display: flex; align-items: center; justify-content: center; color: #07095a; flex-shrink: 0;">
                <i data-lucide="messages-square" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div style="font-size: 1.7rem; font-weight: 900; color: #07095a; line-height: 1.1;">{{ number_format($stats['total']) }}</div>
                <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Total AI Queries</div>
            </div>
        </div>

        <div style="background: #ffffff; border-radius: 16px; padding: 20px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 16px;">
            <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(16, 185, 129, 0.12); display: flex; align-items: center; justify-content: center; color: #059669; flex-shrink: 0;">
                <i data-lucide="check-check" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div style="font-size: 1.7rem; font-weight: 900; color: #059669; line-height: 1.1;">
                    {{ number_format($stats['resolved']) }}
                    <span style="font-size: 0.8rem; font-weight: 700; color: #059669; margin-left: 4px;">({{ $resRate }}%)</span>
                </div>
                <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Resolved Automatically</div>
            </div>
        </div>

        <div style="background: #ffffff; border-radius: 16px; padding: 20px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 16px;">
            <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(207, 7, 7, 0.1); display: flex; align-items: center; justify-content: center; color: #cf0707; flex-shrink: 0;">
                <i data-lucide="help-circle" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div style="font-size: 1.7rem; font-weight: 900; color: #cf0707; line-height: 1.1;">{{ number_format($stats['unresolved']) }}</div>
                <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Unresolved / Escalated</div>
            </div>
        </div>

        <div style="background: #ffffff; border-radius: 16px; padding: 20px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; align-items: center; gap: 16px;">
            <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(20, 58, 145, 0.1); display: flex; align-items: center; justify-content: center; color: #143a91; flex-shrink: 0;">
                <i data-lucide="thumbs-up" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <div style="font-size: 1.45rem; font-weight: 900; color: #143a91; line-height: 1.15;">
                    {{ $totalVotes > 0 ? $helpfulRate . '%' : '—' }}
                    <span style="font-size: 0.75rem; font-weight: 700; color: #64748b;">({{ number_format($stats['helpful'] ?? 0) }} 👍 / {{ number_format($stats['unhelpful'] ?? 0) }} 👎)</span>
                </div>
                <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">
                    Helpfulness {{ ($stats['avg_response_ms'] ?? 0) > 0 ? '• Avg ' . $stats['avg_response_ms'] . 'ms' : '' }}
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Panel (Standalone GET form + Separate Bulk Delete form to avoid invalid nested forms) --}}
    <div style="background: #ffffff; border-radius: 16px; padding: 18px 22px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(7, 9, 90, 0.03); display: flex; flex-wrap: wrap; gap: 14px; align-items: flex-end; justify-content: space-between;">
        <form action="{{ route('admin.chatbot.index') }}" method="GET" style="display: flex; flex: 1; gap: 14px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
            <div style="flex: 1; min-width: 220px;">
                <label style="display: block; font-size: 0.76rem; font-weight: 800; color: #07095a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.03em;">
                    Search by User Message or Intent
                </label>
                <div style="position: relative;">
                    <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #94a3b8;"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. tuition fees, schedule, enrollment..." style="width: 100%; padding: 10px 12px 10px 38px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='#143a91'" onblur="this.style.borderColor='#cbd5e1'" data-auto-search="true">
                </div>
            </div>

            <div style="width: 195px;">
                <label style="display: block; font-size: 0.76rem; font-weight: 800; color: #07095a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.03em;">
                    Resolution Status
                </label>
                <select name="status" style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; outline: none; background: #ffffff;" onchange="this.form.submit()">
                    <option value="">All Resolution States</option>
                    <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved Queries</option>
                    <option value="unresolved" {{ request('status') === 'unresolved' ? 'selected' : '' }}>Unresolved / Unknown</option>
                </select>
            </div>

            <div style="width: 175px;">
                <label style="display: block; font-size: 0.76rem; font-weight: 800; color: #07095a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.03em;">
                    User Feedback
                </label>
                <select name="feedback" style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; outline: none; background: #ffffff;" onchange="this.form.submit()">
                    <option value="">All Feedback</option>
                    <option value="helpful" {{ request('feedback') === 'helpful' ? 'selected' : '' }}>👍 Helpful</option>
                    <option value="unhelpful" {{ request('feedback') === 'unhelpful' ? 'selected' : '' }}>👎 Unhelpful</option>
                </select>
            </div>

            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <button type="submit" class="btn btn-navy" style="background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffffff; border-radius: 10px; padding: 10px 18px; font-weight: 700; font-size: 0.86rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <i data-lucide="filter" style="width: 15px; height: 15px;"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'status', 'feedback']))
                    <a href="{{ route('admin.chatbot.index') }}" class="btn" style="background: #f1f5f9; color: #475569; border-radius: 10px; padding: 10px 14px; font-weight: 700; font-size: 0.86rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                        <i data-lucide="x" style="width: 15px; height: 15px;"></i> Clear
                    </a>
                @endif
            </div>
        </form>

        <form action="{{ route('admin.chatbot.bulkDestroy') }}" method="POST" id="bulkDeleteForm" onsubmit="return confirm('Permanently delete the selected chatbot log entries?');" style="margin: 0; display: none;">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn" style="background: #cf0707; color: #ffffff; border: 1.5px solid #fca5a5; border-radius: 10px; padding: 10px 16px; font-weight: 700; font-size: 0.84rem; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; box-shadow: 0 4px 12px rgba(207, 7, 7, 0.25); transition: transform 0.15s ease;">
                <i data-lucide="trash-2" style="width: 15px; height: 15px;"></i> Delete Selected <span id="selectedCountBadge" style="background: rgba(255, 255, 255, 0.25); border-radius: 12px; padding: 1px 7px; font-size: 0.76rem; font-weight: 800; margin-left: 2px;"></span>
            </button>
        </form>
    </div>

    {{-- Main Chatbot Logs Table Card --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.15rem; font-weight: 800;">Interaction Logs</h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.82rem;">Captured live chatbot queries and automated bot responses</p>
            </div>
            <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #07095a; font-weight: 800; font-size: 0.78rem; padding: 4px 12px; border-radius: 20px;">
                {{ $logs->total() }} Query Event{{ $logs->total() == 1 ? '' : 's' }}
            </span>
        </div>        @if($logs->count() > 0)
            <div class="dashboard-table-wrap" style="border: none; border-radius: 0;">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                        <thead>
                            <tr>
                                <th style="padding: 14px 16px; width: 44px; text-align: center;">
                                    <input type="checkbox" id="selectAllCheckbox" style="cursor: pointer; width: 16px; height: 16px; accent-color: #07095a;">
                                </th>
                                <th style="padding: 14px 16px; width: 140px;">Timestamp</th>
                                <th style="padding: 14px 16px; width: 140px;">Inquirer</th>
                                <th style="padding: 14px 16px; width: 28%;">User Message</th>
                                <th style="padding: 14px 16px; width: 120px;">Detected Intent</th>
                                <th style="padding: 14px 16px; width: 28%;">AI Response Snippet</th>
                                <th style="padding: 14px 16px; text-align: center; width: 110px;">Status</th>
                                <th style="padding: 14px 16px; text-align: right; width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($logs as $log)
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;">
                                {{-- Checkbox --}}
                                <td style="padding: 14px 16px; text-align: center; vertical-align: middle;">
                                    <input type="checkbox" name="log_ids[]" form="bulkDeleteForm" value="{{ $log->id }}" class="log-checkbox" style="cursor: pointer; width: 16px; height: 16px; accent-color: #07095a;">
                                </td>

                                {{-- Timestamp --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.84rem;">{{ $log->created_at->format('M d, Y') }}</div>
                                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">{{ $log->created_at->format('g:i A') }}</div>
                                </td>

                                {{-- User --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.88rem;">{{ $log->user ? $log->user->name : 'Public Guest' }}</div>
                                    <span style="font-size: 0.72rem; color: #64748b;">{{ $log->user ? ucfirst($log->user->role) : 'Web Inquirer' }}</span>
                                </td>

                                {{-- Message --}}
                                <td style="padding: 14px 16px; vertical-align: middle; font-size: 0.86rem; color: #1e293b; line-height: 1.45;">
                                    <span style="font-style: italic;">"{{ $log->user_message }}"</span>
                                </td>

                                {{-- Intent Badge --}}
                                <td style="padding: 14px 16px; vertical-align: middle;">
                                    <span style="display: inline-block; background: #f1f5f9; border: 1px solid #cbd5e1; color: #07095a; font-size: 0.72rem; font-weight: 800; padding: 3px 8px; border-radius: 6px; text-transform: capitalize;">
                                        {{ $log->intent ?: 'General Query' }}
                                    </span>
                                </td>

                                {{-- Bot Response --}}
                                <td style="padding: 14px 16px; vertical-align: middle; font-size: 0.84rem; color: #475569; line-height: 1.45;">
                                    {{ Str::limit($log->bot_response, 75) }}
                                    @if(strlen($log->bot_response) > 75)
                                        <details style="margin-top: 4px;">
                                            <summary style="cursor: pointer; font-size: 0.74rem; font-weight: 700; color: #143a91;">View Full Response</summary>
                                            <div style="margin-top: 6px; padding: 8px 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.78rem; white-space: pre-wrap; max-height: 180px; overflow-y: auto; color: #1e293b;">{{ $log->bot_response }}</div>
                                        </details>
                                    @endif
                                    @if($log->feedback)
                                        <div style="margin-top: 4px; font-size: 0.72rem; font-weight: 800; color: {{ $log->feedback === 'helpful' ? '#047857' : '#b91c1c' }};">
                                            {{ $log->feedback === 'helpful' ? '👍 Helpful' : '👎 Unhelpful' }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Status --}}
                                <td style="padding: 14px 16px; vertical-align: middle; text-align: center;">
                                    @if($log->is_resolved)
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; font-weight: 800; font-size: 0.72rem; padding: 3px 8px; border-radius: 999px; text-transform: uppercase;">
                                            <i data-lucide="check" style="width: 12px; height: 12px;"></i> Resolved
                                        </span>
                                    @else
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-weight: 800; font-size: 0.72rem; padding: 3px 8px; border-radius: 999px; text-transform: uppercase;">
                                            <i data-lucide="alert-circle" style="width: 12px; height: 12px;"></i> Unresolved
                                        </span>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td style="padding: 14px 16px; vertical-align: middle; text-align: right;">
                                    <form action="{{ route('admin.chatbot.destroy', $log) }}" method="POST" onsubmit="return confirm('Delete this log entry?');" style="margin: 0; display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="background: #fff1f2; border: 1px solid #fecdd3; color: #cf0707; font-weight: 700; padding: 5px 8px; border-radius: 6px; font-size: 0.75rem; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;" title="Delete Log">
                                            <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mobile-cards-view" style="padding: 12px;">
                    @foreach($logs as $log)
                    <div class="portal-card-record">
                        <div class="portal-card-header">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" name="log_ids[]" form="bulkDeleteForm" value="{{ $log->id }}" class="log-checkbox" aria-label="Select log entry" style="cursor: pointer; width: 16px; height: 16px; accent-color: #07095a;">
                                <div>
                                    <div class="portal-card-title">{{ $log->user ? $log->user->name : 'Public Guest' }}</div>
                                    <div class="portal-card-subtitle">{{ $log->created_at->format('M d, Y g:i A') }}</div>
                                </div>
                            </div>
                            @if($log->is_resolved)
                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; font-weight: 800; font-size: 0.7rem; padding: 3px 8px; border-radius: 999px; text-transform: uppercase;">
                                    <i data-lucide="check" style="width: 11px; height: 11px;"></i> Resolved
                                </span>
                            @else
                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-weight: 800; font-size: 0.7rem; padding: 3px 8px; border-radius: 999px; text-transform: uppercase;">
                                    <i data-lucide="alert-circle" style="width: 11px; height: 11px;"></i> Unresolved
                                </span>
                            @endif
                        </div>
                        <div class="portal-card-body">
                            <div class="portal-card-field">
                                <span class="portal-card-label">Intent:</span>
                                <span class="portal-card-value font-semibold">
                                    <span style="display: inline-block; background: #f1f5f9; border: 1px solid #cbd5e1; color: #07095a; font-size: 0.72rem; font-weight: 800; padding: 2px 7px; border-radius: 5px; text-transform: capitalize;">
                                        {{ $log->intent ?: 'General Query' }}
                                    </span>
                                </span>
                            </div>
                            <div class="portal-card-field" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                                <span class="portal-card-label">User Query:</span>
                                <span class="portal-card-value" style="font-style: italic; color: #1e293b;">"{{ $log->user_message }}"</span>
                            </div>
                            <div class="portal-card-field" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                                <span class="portal-card-label">Bot Response:</span>
                                <span class="portal-card-value" style="color: #475569; font-size: 0.84rem;">{{ Str::limit($log->bot_response, 120) }}</span>
                            </div>
                        </div>
                        <div class="portal-card-actions" style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end;">
                            <form action="{{ route('admin.chatbot.destroy', $log) }}" method="POST" onsubmit="return confirm('Delete this log entry?');" style="margin: 0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: #fff1f2; border: 1.5px solid #fecdd3; color: #cf0707; font-weight: 800; padding: 6px 12px; border-radius: 8px; font-size: 0.78rem; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                                    <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i> Delete Log
                                </button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div style="padding: 16px 24px; border-top: 1px solid #f1f5f9; background: #fafbfc;">
                {{ $logs->links() }}
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const selectAll = document.getElementById('selectAllCheckbox');
                    const checkboxes = document.querySelectorAll('.log-checkbox');
                    const bulkForm = document.getElementById('bulkDeleteForm');

                    function toggleBulkDeleteButton() {
                        const checkedBoxes = Array.from(checkboxes).filter(cb => cb.checked);
                        const uniqueCount = new Set(checkedBoxes.map(cb => cb.value)).size;
                        if (bulkForm) {
                            bulkForm.style.display = uniqueCount > 0 ? 'inline-block' : 'none';
                            const badge = document.getElementById('selectedCountBadge');
                            if (badge) {
                                badge.textContent = uniqueCount > 0 ? `(${uniqueCount})` : '';
                            }
                        }
                    }

                    if (selectAll) {
                        selectAll.addEventListener('change', function() {
                            checkboxes.forEach(cb => cb.checked = selectAll.checked);
                            toggleBulkDeleteButton();
                        });
                    }

                    checkboxes.forEach(cb => {
                        cb.addEventListener('change', function() {
                            checkboxes.forEach(other => {
                                if (other !== cb && other.value === cb.value) {
                                    other.checked = cb.checked;
                                }
                            });
                            const allChecked = Array.from(checkboxes).every(c => c.checked);
                            if (selectAll) selectAll.checked = allChecked;
                            toggleBulkDeleteButton();
                        });
                    });
                });
            </script>
        @else
            <div style="text-align: center; padding: 60px 20px;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: rgba(7, 9, 90, 0.05); color: #07095a; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                    <i data-lucide="bot" style="width: 30px; height: 30px;"></i>
                </div>
                <h4 style="margin: 0 0 4px 0; color: #07095a; font-weight: 800; font-size: 1.05rem;">No Chatbot Interaction Logs Found</h4>
                <p style="margin: 0; color: #64748b; font-size: 0.85rem;">No visitor inquiries match the current search or status filter.</p>
            </div>
        @endif
    </div>

</div>
@endsection
