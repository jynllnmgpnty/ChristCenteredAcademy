@extends('layouts.dashboard')

@section('title', 'Reminders & Notifications - Admin')
@section('page_title', 'Multi-Channel Reminders Console')

@section('content')
<div class="dashboard-content-shell" style="font-family: 'Open Sans', sans-serif;">
    <div style="margin-bottom: var(--space-lg);">
        <p style="color: var(--portal-muted); margin: 0; font-size: 0.8rem;">
            Control, configure, and monitor automated and manual communications sent via Email and interactive Portal System Notifications.
        </p>
    </div>

    @if(session('success'))
        <div class="alert-success" style="margin-bottom: var(--space-md); padding: 10px 14px; background: #e6f9ed; border: 1px solid #ccefd8; color: #1e7e34; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('warning'))
        <div class="alert-warning" style="margin-bottom: var(--space-md); padding: 10px 14px; background: #fff8e1; border: 1px solid #f6d88a; color: #8a5a00; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="alert-triangle" style="width: 16px; height: 16px;"></i>
            {{ session('warning') }}
        </div>
    @endif

    {{-- Stats Cards & Manual Broadcast Triggers --}}
    <div class="dashboard-grid-3" style="margin-bottom: var(--space-lg); gap: 18px;">
        <!-- Billing Reminders Card -->
        <div class="card" style="border-top: 4px solid var(--portal-navy); display: flex; flex-direction: column; justify-content: space-between; min-height: 230px; margin-bottom: 0;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: var(--space-sm);">
                    <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: var(--portal-muted); letter-spacing: 0.04em;">Outstanding Tuition Bills</span>
                    <div style="width: 32px; height: 32px; border-radius: 6px; background: rgba(7, 9, 90, 0.06); display: flex; align-items: center; justify-content: center; color: var(--portal-navy);">
                        <i data-lucide="mail-open" style="width:16px;height:16px;"></i>
                    </div>
                </div>
                <div style="font-size: 1.8rem; font-weight: 800; color: #111111; margin: 8px 0 4px; line-height: 1;">
                    ₱{{ number_format($billingTotalOverdue, 2) }}
                </div>
                <p style="font-size: 0.76rem; color: var(--portal-muted); line-height: 1.45; margin-top: 0; margin-bottom: 16px; flex-grow: 1;">
                    Outstanding balance across <strong>{{ $billingOverdueCount }} parent accounts</strong>. Easily dispatch invoice lists and statements.
                </p>
            </div>
            
            <form method="POST" action="{{ route('admin.reminders.dispatch') }}">
                @csrf
                <input type="hidden" name="type" value="billing">
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="submit" name="channel" value="both" class="btn btn-navy btn-sm" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 4px; font-size: 0.75rem; min-height: 32px; padding: 6px 10px;">
                        <i data-lucide="send" style="width:12px;height:12px;"></i> Send All
                    </button>
                    <button type="submit" name="channel" value="email" class="btn btn-outline-navy btn-sm" style="font-size: 0.72rem; min-height: 32px; padding: 6px 10px;">Email</button>
                    <button type="submit" name="channel" value="system" class="btn btn-outline-navy btn-sm" style="font-size: 0.72rem; min-height: 32px; padding: 6px 10px;">Portal</button>
                </div>
            </form>
        </div>

        <!-- Grade Report Cards Card -->
        <div class="card" style="border-top: 4px solid var(--portal-red); display: flex; flex-direction: column; justify-content: space-between; min-height: 230px; margin-bottom: 0;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: var(--space-sm);">
                    <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: var(--portal-muted); letter-spacing: 0.04em;">Report Card Release</span>
                    <div style="width: 32px; height: 32px; border-radius: 6px; background: rgba(207, 7, 7, 0.06); display: flex; align-items: center; justify-content: center; color: var(--portal-red);">
                        <i data-lucide="file-spreadsheet" style="width:16px;height:16px;"></i>
                    </div>
                </div>
                <div style="font-size: 1.8rem; font-weight: 800; color: #111111; margin: 8px 0 4px; line-height: 1;">
                    {{ $gradesPendingCount }} Sections
                </div>
                <p style="font-size: 0.76rem; color: var(--portal-muted); line-height: 1.45; margin-top: 0; margin-bottom: 16px; flex-grow: 1;">
                    Active subjects/advisory sections pending grade finalizations. Broadcast completed notifications to parents.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.reminders.dispatch') }}">
                @csrf
                <input type="hidden" name="type" value="grades">
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="submit" name="channel" value="both" class="btn btn-navy btn-sm" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 4px; font-size: 0.75rem; min-height: 32px; padding: 6px 10px; background: var(--portal-red); border-color: var(--portal-red);">
                        <i data-lucide="bell" style="width:12px;height:12px;"></i> Broadcast
                    </button>
                    <button type="submit" name="channel" value="email" class="btn btn-outline-navy btn-sm" style="font-size: 0.72rem; min-height: 32px; padding: 6px 10px; border-color: var(--portal-red); color: var(--portal-red);">Email</button>
                    <button type="submit" name="channel" value="system" class="btn btn-outline-navy btn-sm" style="font-size: 0.72rem; min-height: 32px; padding: 6px 10px; border-color: var(--portal-red); color: var(--portal-red);">Portal</button>
                </div>
            </form>
        </div>

        <!-- Enrollment Reminders Card -->
        <div class="card" style="border-top: 4px solid #f39c12; display: flex; flex-direction: column; justify-content: space-between; min-height: 230px; margin-bottom: 0;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: var(--space-sm);">
                    <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: var(--portal-muted); letter-spacing: 0.04em;">Enrollment Follow-ups</span>
                    <div style="width: 32px; height: 32px; border-radius: 6px; background: rgba(243, 156, 18, 0.08); display: flex; align-items: center; justify-content: center; color: #d35400;">
                        <i data-lucide="user-check" style="width:16px;height:16px;"></i>
                    </div>
                </div>
                <div style="font-size: 1.8rem; font-weight: 800; color: #111111; margin: 8px 0 4px; line-height: 1;">
                    {{ $pendingEnrollmentCount }} Pending
                </div>
                <p style="font-size: 0.76rem; color: var(--portal-muted); line-height: 1.45; margin-top: 0; margin-bottom: 16px; flex-grow: 1;">
                    Incomplete student applications requiring birth certificate, good moral record, or pending general advisor approvals.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.reminders.dispatch') }}">
                @csrf
                <input type="hidden" name="type" value="enrollment">
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="submit" name="channel" value="both" class="btn btn-navy btn-sm" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 4px; font-size: 0.75rem; min-height: 32px; padding: 6px 10px; background: #e09d09; border-color: #e09d09;">
                        <i data-lucide="mail-warning" style="width:12px;height:12px;"></i> Remind All
                    </button>
                    <button type="submit" name="channel" value="email" class="btn btn-outline-navy btn-sm" style="font-size: 0.72rem; min-height: 32px; padding: 6px 10px; border-color: #e09d09; color: #e09d09;">Email</button>
                    <button type="submit" name="channel" value="system" class="btn btn-outline-navy btn-sm" style="font-size: 0.72rem; min-height: 32px; padding: 6px 10px; border-color: #e09d09; color: #e09d09;">Portal</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Targeted Individual Student Dispatch Card --}}
    <div class="card" style="margin-bottom: var(--space-lg); border-left: 4px solid #07095a; padding: 22px 24px; background: #ffffff; border-radius: 14px; box-shadow: 0 4px 18px rgba(7, 9, 90, 0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(7, 9, 90, 0.08); display: flex; align-items: center; justify-content: center; color: #07095a;">
                        <i data-lucide="user-check" style="width: 18px; height: 18px;"></i>
                    </div>
                    <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: #07095a;">Targeted Student Manual Reminder</h3>
                </div>
                <p style="margin: 4px 0 0 0; font-size: 0.8rem; color: #64748b;">
                    Manually send a customized billing, document, or administrative alert directly to a specific student and their linked parent/guardian.
                </p>
            </div>
            <span style="background: #f1f5f9; color: #07095a; font-weight: 800; font-size: 0.75rem; padding: 4px 12px; border-radius: 20px;">
                Direct Multi-Channel Dispatch
            </span>
        </div>

        <form method="POST" action="{{ route('admin.reminders.dispatchStudent') }}">
            @csrf
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-bottom: 16px;">
                {{-- Student Live Search Box (Replaced Dropdown with AJAX Auto-refresh) --}}
                <div style="position: relative;">
                    <label style="display: block; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #07095a; margin-bottom: 6px; letter-spacing: 0.03em;">
                        Target Student (Live Search) *
                    </label>

                    {{-- Search Input Wrapper --}}
                    <div style="position: relative; display: flex; align-items: center;">
                        <i data-lucide="search" style="position: absolute; left: 14px; width: 16px; height: 16px; color: #94a3b8; pointer-events: none;"></i>
                        <input 
                            type="text" 
                            id="student_live_search_input" 
                            placeholder="Type student name, LRN, ID number, or grade..." 
                            autocomplete="off"
                            style="width: 100%; padding: 10px 40px 10px 40px; border: 1.8px solid #cbd5e1; border-radius: 10px; font-size: 0.86rem; font-family: inherit; background: #ffffff; outline: none; transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); box-sizing: border-box;"
                            onfocus="this.style.borderColor='#07095a'; this.style.boxShadow='0 0 0 3px rgba(7, 9, 90, 0.08)';"
                            onblur="this.style.borderColor='#cbd5e1'; this.style.boxShadow='none';"
                        >
                        {{-- Spinner Loader --}}
                        <div id="student_search_spinner" style="position: absolute; right: 14px; display: none; align-items: center; justify-content: center;">
                            <div style="width: 16px; height: 16px; border: 2.2px solid #e2e8f0; border-top-color: #07095a; border-radius: 50%; animation: spinReminderSearch 0.6s linear infinite;"></div>
                        </div>
                        {{-- Clear Button --}}
                        <button type="button" id="student_search_clear_btn" style="position: absolute; right: 12px; display: none; background: #f1f5f9; border: none; border-radius: 50%; width: 22px; height: 22px; align-items: center; justify-content: center; cursor: pointer; color: #64748b; font-size: 14px; font-weight: bold; line-height: 1; padding: 0;" title="Clear search">
                            &times;
                        </button>
                    </div>

                    {{-- Hidden Form Input --}}
                    <input type="hidden" name="student_id" id="selected_student_id" value="{{ old('student_id') }}">

                    {{-- Floating Live Search Results Dropdown --}}
                    <div id="student_search_dropdown" style="display: none; position: absolute; top: calc(100% + 6px); left: 0; right: 0; z-index: 1050; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 12px; box-shadow: 0 16px 36px rgba(7, 9, 90, 0.16); max-height: 320px; overflow-y: auto; overflow-x: hidden;">
                        <div style="padding: 8px 14px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                            <span id="student_search_count" style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #07095a; letter-spacing: 0.04em;">Enrolled Students</span>
                            <span style="font-size: 0.68rem; color: #64748b;">Click to select • ↑↓ Enter to navigate</span>
                        </div>
                        <div id="student_search_results_list" style="padding: 4px;">
                            {{-- Loaded dynamically via AJAX --}}
                        </div>
                    </div>

                    {{-- Selected Student Preview Chip --}}
                    <div id="selected_student_card" style="display: none; margin-top: 10px; background: linear-gradient(135deg, #f0f4ff 0%, #ffffff 100%); border: 1.5px solid #c7d2fe; border-radius: 12px; padding: 12px 14px; box-shadow: 0 4px 12px rgba(20, 58, 145, 0.06);">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                                <div id="sel_avatar_bubble" style="width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffde1b; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.9rem; box-shadow: 0 2px 6px rgba(7, 9, 90, 0.2); flex-shrink: 0; overflow: hidden;">
                                    ST
                                </div>
                                <div style="min-width: 0;">
                                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <h4 id="sel_student_name" style="margin: 0; font-size: 0.92rem; font-weight: 800; color: #07095a;">Student Full Name</h4>
                                        <span id="sel_student_grade" style="background: #e0e7ff; color: #1e3a8a; font-size: 0.7rem; font-weight: 800; padding: 2px 7px; border-radius: 10px;">Grade Level</span>
                                        <span id="sel_student_num" style="background: #f1f5f9; color: #475569; font-size: 0.7rem; font-weight: 700; padding: 2px 7px; border-radius: 10px;">ID: 2024-0001</span>
                                    </div>
                                    <div style="margin-top: 3px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 0.74rem; color: #475569;">
                                        <span id="sel_parent_info" style="display: inline-flex; align-items: center; gap: 4px;">
                                            <i data-lucide="user-check" style="width: 12px; height: 12px; color: #16a34a;"></i>
                                            <span>Parent: Maria Santos</span>
                                        </span>
                                        <span id="sel_balance_badge" style="background: #fee2e2; color: #b91c1c; font-weight: 800; padding: 1px 7px; border-radius: 8px; font-size: 0.7rem;">
                                            ₱0.00 Balance
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <button type="button" id="btn_clear_selected_student" style="background: #ffffff; border: 1.2px solid #cbd5e1; border-radius: 8px; padding: 5px 10px; font-size: 0.74rem; font-weight: 800; color: #64748b; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; transition: all 0.2s;" onmouseover="this.style.color='#cf0707'; this.style.borderColor='#cf0707';" onmouseout="this.style.color='#64748b'; this.style.borderColor='#cbd5e1';">
                                    <i data-lucide="refresh-cw" style="width: 12px; height: 12px;"></i>
                                    <span>Change</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Reminder Category --}}
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #07095a; margin-bottom: 6px; letter-spacing: 0.03em;">
                        Reminder Category *
                    </label>
                    <select name="reminder_type" id="student_reminder_type" required style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.86rem; background: #ffffff; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='#07095a'" onblur="this.style.borderColor='#cbd5e1'" onchange="updateReminderHint(this.value)">
                        <option value="billing">💰 Outstanding Tuition / Billing Balance Notice</option>
                        <option value="document">📄 Missing Document Submission Checklist</option>
                        <option value="grades">📊 Report Card & Academic Grade Notice</option>
                        <option value="custom">📢 Custom Administrative Notice</option>
                    </select>
                </div>

                {{-- Delivery Channel --}}
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #07095a; margin-bottom: 6px; letter-spacing: 0.03em;">
                        Delivery Channel *
                    </label>
                    <select name="channel" required style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.86rem; background: #ffffff; outline: none; transition: border-color 0.2s;" onfocus="this.style.borderColor='#07095a'" onblur="this.style.borderColor='#cbd5e1'">
                        <option value="both">✉️ Both Email & In-Portal Notification</option>
                        <option value="email">📧 Email Notification Only</option>
                        <option value="system">🔔 In-Portal System Notification Only</option>
                    </select>
                </div>
            </div>

            {{-- Custom Message / Additions --}}
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; color: #07095a; margin-bottom: 6px; letter-spacing: 0.03em;">
                    Custom Message or Additional Instructions (Optional)
                </label>
                <textarea name="custom_message" rows="3" placeholder="Leave blank to use the official system template, or type custom instructions here..." style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.86rem; font-family: inherit; outline: none; resize: vertical; transition: border-color 0.2s;" onfocus="this.style.borderColor='#07095a'" onblur="this.style.borderColor='#cbd5e1'"></textarea>
                <p id="reminder_type_hint" style="margin: 4px 0 0; font-size: 0.74rem; color: #64748b;">
                    💡 Default Tuition Template: Automatically looks up the student's live balance and sends direct payment breakdown links to the parent.
                </p>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="submit" class="btn btn-navy" style="background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffffff; border: none; border-radius: 10px; padding: 10px 22px; font-weight: 700; font-size: 0.86rem; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; box-shadow: 0 4px 14px rgba(7, 9, 90, 0.2);">
                    <i data-lucide="send" style="width: 15px; height: 15px;"></i> Send Reminder to Student & Parent
                </button>
            </div>
        </form>
    </div>

    <style>
        @keyframes spinReminderSearch {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        #student_search_dropdown::-webkit-scrollbar {
            width: 6px;
        }
        #student_search_dropdown::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        .student-search-item:hover,
        .student-search-item.is-highlighted {
            background: #f0f4ff !important;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('student_live_search_input');
            const searchDropdown = document.getElementById('student_search_dropdown');
            const resultsList = document.getElementById('student_search_results_list');
            const searchCount = document.getElementById('student_search_count');
            const searchSpinner = document.getElementById('student_search_spinner');
            const searchClearBtn = document.getElementById('student_search_clear_btn');
            const hiddenIdInput = document.getElementById('selected_student_id');
            
            const selectedStudentCard = document.getElementById('selected_student_card');
            const selAvatarBubble = document.getElementById('sel_avatar_bubble');
            const selStudentName = document.getElementById('sel_student_name');
            const selStudentGrade = document.getElementById('sel_student_grade');
            const selStudentNum = document.getElementById('sel_student_num');
            const selParentInfo = document.getElementById('sel_parent_info');
            const selBalanceBadge = document.getElementById('sel_balance_badge');
            const btnClearSelected = document.getElementById('btn_clear_selected_student');

            let debounceTimer = null;
            let currentStudents = [];
            let highlightedIndex = -1;
            let selectedStudentData = null;

            const searchUrl = "{{ route('admin.reminders.searchStudents') }}";

            function showSpinner(show) {
                if (searchSpinner) searchSpinner.style.display = show ? 'flex' : 'none';
                if (searchClearBtn) searchClearBtn.style.display = (!show && searchInput.value.length > 0) ? 'flex' : 'none';
            }

            function fetchStudents(query = '') {
                showSpinner(true);
                fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    showSpinner(false);
                    if (data && data.success) {
                        currentStudents = data.students || [];
                        renderResults(currentStudents, query);
                    }
                })
                .catch(err => {
                    showSpinner(false);
                    console.error('Student search error:', err);
                    resultsList.innerHTML = `<div style="padding:14px; text-align:center; color:#dc2626; font-size:0.8rem;">Error loading students. Please try again.</div>`;
                    searchDropdown.style.display = 'block';
                });
            }

            function renderResults(students, query) {
                highlightedIndex = -1;
                if (!students.length) {
                    searchCount.textContent = '0 Matches';
                    resultsList.innerHTML = `
                        <div style="padding: 22px 14px; text-align: center; color: #64748b;">
                            <i data-lucide="user-x" style="width: 24px; height: 24px; color: #94a3b8; margin-bottom: 4px; display: block; margin-left: auto; margin-right: auto;"></i>
                            <div style="font-weight: 700; font-size: 0.82rem; color: #07095a;">No students found</div>
                            <div style="font-size: 0.72rem; margin-top: 2px;">No enrolled student matched "${query || ''}".</div>
                        </div>
                    `;
                    if (window.lucide) window.lucide.createIcons();
                    searchDropdown.style.display = 'block';
                    return;
                }

                searchCount.textContent = `${students.length} Student${students.length > 1 ? 's' : ''} Found`;
                resultsList.innerHTML = students.map((st, index) => {
                    const balHtml = st.balance > 0 
                        ? `<span style="font-size:0.7rem; font-weight:800; color:#b91c1c; background:#fee2e2; padding:2px 7px; border-radius:6px; display:inline-block;">₱${st.formatted_bal}</span>`
                        : `<span style="font-size:0.7rem; font-weight:700; color:#15803d; background:#dcfce7; padding:2px 7px; border-radius:6px; display:inline-block;">Cleared</span>`;

                    const parentHtml = st.has_parent 
                        ? `<span style="color:#059669; font-weight:600;"><i data-lucide="users" style="width:11px;height:11px;display:inline-block;vertical-align:middle;margin-right:2px;"></i>${st.parent_summary}</span>`
                        : `<span style="color:#dc2626; font-weight:600;"><i data-lucide="alert-circle" style="width:11px;height:11px;display:inline-block;vertical-align:middle;margin-right:2px;"></i>No Parent Link</span>`;

                    const avatarHtml = st.avatar_url
                        ? `<img src="${st.avatar_url}" alt="${st.full_name}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;display:block;">`
                        : st.initials;

                    return `
                        <div class="student-search-item" data-index="${index}" style="padding: 9px 12px; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; gap: 10px; cursor: pointer; transition: background 0.15s ease; border-bottom: 1px solid #f1f5f9;">
                            <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, #07095a 0%, #143a91 100%); color: #ffde1b; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.78rem; flex-shrink: 0; overflow: hidden;">
                                    ${avatarHtml}
                                </div>
                                <div style="min-width: 0;">
                                    <div style="font-weight: 800; font-size: 0.84rem; color: #07095a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        ${st.full_name}
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 1px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <strong>${st.student_number}</strong> • ${st.grade_level} (${st.section}) • ${parentHtml}
                                    </div>
                                </div>
                            </div>
                            <div style="flex-shrink: 0; text-align: right;">
                                ${balHtml}
                            </div>
                        </div>
                    `;
                }).join('');

                if (window.lucide) window.lucide.createIcons();
                searchDropdown.style.display = 'block';

                resultsList.querySelectorAll('.student-search-item').forEach(item => {
                    item.addEventListener('click', () => {
                        const idx = parseInt(item.getAttribute('data-index'), 10);
                        if (currentStudents[idx]) {
                            selectStudent(currentStudents[idx]);
                        }
                    });
                    item.addEventListener('mouseenter', () => {
                        highlightIndex(parseInt(item.getAttribute('data-index'), 10));
                    });
                });
            }

            function highlightIndex(index) {
                const items = resultsList.querySelectorAll('.student-search-item');
                items.forEach((it, i) => {
                    if (i === index) {
                        it.classList.add('is-highlighted');
                    } else {
                        it.classList.remove('is-highlighted');
                    }
                });
                highlightedIndex = index;
            }

            function selectStudent(st) {
                selectedStudentData = st;
                hiddenIdInput.value = st.id;
                searchInput.value = st.full_name;
                searchDropdown.style.display = 'none';

                if (st.avatar_url) {
                    selAvatarBubble.innerHTML = `<img src="${st.avatar_url}" alt="${st.full_name}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;display:block;">`;
                } else {
                    selAvatarBubble.textContent = st.initials;
                }
                selStudentName.textContent = st.full_name;
                selStudentGrade.textContent = `${st.grade_level} - ${st.section}`;
                selStudentNum.textContent = `ID: ${st.student_number}`;
                selParentInfo.innerHTML = st.has_parent 
                    ? `<i data-lucide="user-check" style="width:12px;height:12px;color:#16a34a;"></i> <span>${st.parent_summary}</span>`
                    : `<i data-lucide="alert-triangle" style="width:12px;height:12px;color:#dc2626;"></i> <span style="color:#dc2626;">No parent linked (will only deliver to student if registered)</span>`;

                if (st.balance > 0) {
                    selBalanceBadge.style.display = 'inline-block';
                    selBalanceBadge.style.background = '#fee2e2';
                    selBalanceBadge.style.color = '#b91c1c';
                    selBalanceBadge.textContent = `₱${st.formatted_bal} Balance`;
                } else {
                    selBalanceBadge.style.display = 'inline-block';
                    selBalanceBadge.style.background = '#dcfce7';
                    selBalanceBadge.style.color = '#15803d';
                    selBalanceBadge.textContent = `Cleared Balance`;
                }

                selectedStudentCard.style.display = 'block';
                if (searchClearBtn) searchClearBtn.style.display = 'none';

                const catSelect = document.getElementById('student_reminder_type');
                if (catSelect) updateReminderHint(catSelect.value);

                if (window.lucide) window.lucide.createIcons();
            }

            function clearSelection() {
                selectedStudentData = null;
                hiddenIdInput.value = '';
                searchInput.value = '';
                selectedStudentCard.style.display = 'none';
                searchInput.focus();
                fetchStudents('');
            }

            if (btnClearSelected) {
                btnClearSelected.addEventListener('click', (e) => {
                    e.preventDefault();
                    clearSelection();
                });
            }

            if (searchClearBtn) {
                searchClearBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    clearSelection();
                });
            }

            searchInput.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                const query = searchInput.value.trim();
                showSpinner(true);
                debounceTimer = setTimeout(() => {
                    fetchStudents(query);
                }, 220);
            });

            searchInput.addEventListener('focus', () => {
                if (!hiddenIdInput.value) {
                    fetchStudents(searchInput.value.trim());
                }
            });

            searchInput.addEventListener('keydown', (e) => {
                if (searchDropdown.style.display === 'none') return;
                const items = resultsList.querySelectorAll('.student-search-item');
                if (!items.length) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    let next = highlightedIndex + 1;
                    if (next >= items.length) next = 0;
                    highlightIndex(next);
                    items[next].scrollIntoView({ block: 'nearest' });
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    let prev = highlightedIndex - 1;
                    if (prev < 0) prev = items.length - 1;
                    highlightIndex(prev);
                    items[prev].scrollIntoView({ block: 'nearest' });
                } else if (e.key === 'Enter') {
                    if (highlightedIndex >= 0 && currentStudents[highlightedIndex]) {
                        e.preventDefault();
                        selectStudent(currentStudents[highlightedIndex]);
                    }
                } else if (e.key === 'Escape') {
                    searchDropdown.style.display = 'none';
                }
            });

            document.addEventListener('click', (e) => {
                if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
                    searchDropdown.style.display = 'none';
                }
            });

            const targetForm = searchInput.closest('form');
            if (targetForm) {
                targetForm.addEventListener('submit', (e) => {
                    if (!hiddenIdInput.value) {
                        e.preventDefault();
                        searchInput.focus();
                        searchInput.style.borderColor = '#cf0707';
                        searchInput.style.boxShadow = '0 0 0 3px rgba(207, 7, 7, 0.2)';
                        alert('Please search and select a target student first before dispatching the reminder.');
                    }
                });
            }

            window.updateReminderHint = function(val) {
                const hint = document.getElementById('reminder_type_hint');
                if (!hint) return;
                const sName = selectedStudentData ? selectedStudentData.full_name : 'the selected student';
                const sBal = selectedStudentData ? `₱${selectedStudentData.formatted_bal}` : 'the student\'s live balance';
                if (val === 'billing') {
                    hint.innerHTML = `💡 Tuition Template: Automatically looks up <strong>${sName}</strong> (Outstanding balance: <span style="color:#b91c1c;font-weight:700;">${sBal}</span>) and sends direct payment breakdown links to the parent.`;
                } else if (val === 'document') {
                    hint.innerHTML = `💡 Document Checklist: Reminds <strong>${sName}</strong> and parent to submit or finalize pending registrar credentials (e.g. Birth Certificate, SF9 card).`;
                } else if (val === 'grades') {
                    hint.innerHTML = `💡 Grades Advisory: Alerts the parent and student that quarterly report cards and grades for <strong>${sName}</strong> are ready to view in the portal.`;
                } else {
                    hint.innerHTML = `💡 Custom Notice: Dispatches your custom administrative instructions directly to <strong>${sName}</strong> and verified guardians.`;
                }
            };
        });
    </script>

    {{-- Main Panel Split System --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 20px; align-items: start;">
        
        <!-- Settings Column -->
        <div class="card" style="margin-bottom: 0;">
            <div class="dashboard-panel-header" style="border-bottom: 1px solid var(--portal-line); padding-bottom: 9px; margin-bottom: 16px;">
                <h4><i data-lucide="settings" style="width:15px;height:15px;vertical-align:middle;margin-right:6px;color:var(--portal-navy);"></i> Automated Rules</h4>
            </div>
            
            <form method="POST" action="{{ route('admin.reminders.settings') }}">
                @csrf
                <div style="display: flex; flex-direction: column; gap: 18px;">
                    
                    <!-- Billing -->
                    <div>
                        <span style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: var(--portal-navy); background: rgba(7, 9, 90, 0.05); padding: 4px 8px; border-radius: 3px; display: inline-block; margin-bottom: 10px; letter-spacing: 0.04em;">Tuition & Billing Statements</span>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; border-bottom: 1px solid #f8f9fa; padding-bottom: 8px;">
                                <div style="display: flex; flex-direction: column; gap: 1px;">
                                    <span style="font-size: 0.78rem; font-weight: 700; color: #2d3748;">Bill Statement Email</span>
                                    <span style="font-size: 0.68rem; color: var(--portal-muted); line-height: 1.3;">Auto email statements when released.</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 34px; height: 18px; flex-shrink: 0; margin-top: 2px;">
                                    <input type="checkbox" name="email_billing_monthly" value="1" {{ !empty($settings['email_billing_monthly']) ? 'checked' : '' }} style="opacity:0;width:0;height:0;" class="rule-toggle-input">
                                    <span class="rule-toggle-slider" style="position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .25s; border-radius: 20px;"></span>
                                </label>
                            </div>
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; border-bottom: 1px solid #f8f9fa; padding-bottom: 8px;">
                                <div style="display: flex; flex-direction: column; gap: 1px;">
                                    <span style="font-size: 0.78rem; font-weight: 700; color: #2d3748;">Bill Portal Notification</span>
                                    <span style="font-size: 0.68rem; color: var(--portal-muted); line-height: 1.3;">Push alert to Parent Dashboard.</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 34px; height: 18px; flex-shrink: 0; margin-top: 2px;">
                                    <input type="checkbox" name="sys_billing_monthly" value="1" {{ !empty($settings['sys_billing_monthly']) ? 'checked' : '' }} style="opacity:0;width:0;height:0;" class="rule-toggle-input">
                                    <span class="rule-toggle-slider" style="position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .25s; border-radius: 20px;"></span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Grades -->
                    <div>
                        <span style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: var(--portal-navy); background: rgba(7, 9, 90, 0.05); padding: 4px 8px; border-radius: 3px; display: inline-block; margin-bottom: 10px; letter-spacing: 0.04em;">Grades Encoding Releases</span>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; border-bottom: 1px solid #f8f9fa; padding-bottom: 8px;">
                                <div style="display: flex; flex-direction: column; gap: 1px;">
                                    <span style="font-size: 0.78rem; font-weight: 700; color: #2d3748;">Report Card Release Email</span>
                                    <span style="font-size: 0.68rem; color: var(--portal-muted); line-height: 1.3;">Email parent when grades compile.</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 34px; height: 18px; flex-shrink: 0; margin-top: 2px;">
                                    <input type="checkbox" name="email_grades_quarterly" value="1" {{ !empty($settings['email_grades_quarterly']) ? 'checked' : '' }} style="opacity:0;width:0;height:0;" class="rule-toggle-input">
                                    <span class="rule-toggle-slider" style="position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .25s; border-radius: 20px;"></span>
                                </label>
                            </div>
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; border-bottom: 1px solid #f8f9fa; padding-bottom: 8px;">
                                <div style="display: flex; flex-direction: column; gap: 1px;">
                                    <span style="font-size: 0.78rem; font-weight: 700; color: #2d3748;">Report Card Portal Notification</span>
                                    <span style="font-size: 0.68rem; color: var(--portal-muted); line-height: 1.3;">Push grades alert to Parent bell.</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 34px; height: 18px; flex-shrink: 0; margin-top: 2px;">
                                    <input type="checkbox" name="sys_grades_quarterly" value="1" {{ !empty($settings['sys_grades_quarterly']) ? 'checked' : '' }} style="opacity:0;width:0;height:0;" class="rule-toggle-input">
                                    <span class="rule-toggle-slider" style="position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .25s; border-radius: 20px;"></span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Enrollment -->
                    <div>
                        <span style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: var(--portal-navy); background: rgba(7, 9, 90, 0.05); padding: 4px 8px; border-radius: 3px; display: inline-block; margin-bottom: 10px; letter-spacing: 0.04em;">Enrollment Follow-ups</span>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; border-bottom: 1px solid #f8f9fa; padding-bottom: 8px;">
                                <div style="display: flex; flex-direction: column; gap: 1px;">
                                    <span style="font-size: 0.78rem; font-weight: 700; color: #2d3748;">Document Checklist Email</span>
                                    <span style="font-size: 0.68rem; color: var(--portal-muted); line-height: 1.3;">Email follow-ups on missing attachments.</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 34px; height: 18px; flex-shrink: 0; margin-top: 2px;">
                                    <input type="checkbox" name="email_enrollment_status" value="1" {{ !empty($settings['email_enrollment_status']) ? 'checked' : '' }} style="opacity:0;width:0;height:0;" class="rule-toggle-input">
                                    <span class="rule-toggle-slider" style="position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .25s; border-radius: 20px;"></span>
                                </label>
                            </div>
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; border-bottom: 1px solid #f8f9fa; padding-bottom: 8px;">
                                <div style="display: flex; flex-direction: column; gap: 1px;">
                                    <span style="font-size: 0.78rem; font-weight: 700; color: #2d3748;">Document Checklist Portal Alert</span>
                                    <span style="font-size: 0.68rem; color: var(--portal-muted); line-height: 1.3;">Push requirement checklist to portal.</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 34px; height: 18px; flex-shrink: 0; margin-top: 2px;">
                                    <input type="checkbox" name="sys_enrollment_status" value="1" {{ !empty($settings['sys_enrollment_status']) ? 'checked' : '' }} style="opacity:0;width:0;height:0;" class="rule-toggle-input">
                                    <span class="rule-toggle-slider" style="position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .25s; border-radius: 20px;"></span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Security Alert Routing -->
                    <div>
                        <span style="font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: var(--portal-navy); background: rgba(7, 9, 90, 0.05); padding: 4px 8px; border-radius: 3px; display: inline-block; margin-bottom: 10px; letter-spacing: 0.04em;">System Auditing Route</span>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding-bottom: 8px;">
                                <div style="display: flex; flex-direction: column; gap: 1px;">
                                    <span style="font-size: 0.78rem; font-weight: 700; color: #2d3748;">Security Audit Email</span>
                                    <span style="font-size: 0.68rem; color: var(--portal-muted); line-height: 1.3;">Email alerts for system modifications.</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 34px; height: 18px; flex-shrink: 0; margin-top: 2px;">
                                    <input type="checkbox" name="email_alert_security" value="1" {{ !empty($settings['email_alert_security']) ? 'checked' : '' }} style="opacity:0;width:0;height:0;" class="rule-toggle-input">
                                    <span class="rule-toggle-slider" style="position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .25s; border-radius: 20px;"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 22px; border-top: 1px solid var(--portal-line); padding-top: 16px;">
                    <button type="submit" class="btn btn-navy btn-sm" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 0.8rem; min-height: 38px;">
                        <i data-lucide="save" style="width:14px;height:14px;"></i> Save Automated Rules
                    </button>
                </div>
            </form>
        </div>

        <!-- History/Log Column -->
        <div class="card" style="margin-bottom: 0;">
            <div class="dashboard-panel-header" style="border-bottom: 1px solid var(--portal-line); padding-bottom: 9px; margin-bottom: 16px;">
                <h4><i data-lucide="history" style="width:15px;height:15px;vertical-align:middle;margin-right:6px;color:var(--portal-navy);"></i> Communication Dispatch Logs</h4>
            </div>
            
            <div class="dashboard-table-wrap" style="border: none;">
                <div class="desktop-table-view">
                    <table style="min-width: 100%; text-align: left; border-collapse: collapse;">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--portal-line);">
                                <th style="font-weight: 800; font-size: 0.72rem; color: #ffffff; padding: 12px 14px;">Recipient Target</th>
                                <th style="font-weight: 800; font-size: 0.72rem; color: #ffffff; padding: 12px 14px; width: 110px;">Channel</th>
                                <th style="font-weight: 800; font-size: 0.72rem; color: #ffffff; padding: 12px 14px;">Subject Context</th>
                                <th style="font-weight: 800; font-size: 0.72rem; color: #ffffff; padding: 12px 14px; width: 100px;">Status</th>
                                <th style="font-weight: 800; font-size: 0.72rem; color: #ffffff; padding: 12px 14px; width: 120px; text-align: right;">Sent At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dispatchLogs as $log)
                            <tr style="border-bottom: 1px solid #f0f0f0;">
                                <td style="padding: 12px 10px; vertical-align: middle;">
                                    <strong style="display: block; font-size: 0.78rem; color: #2d3748;">{{ $log['recipient'] }}</strong>
                                </td>
                                <td style="padding: 12px 10px; vertical-align: middle;">
                                    <span style="font-size: 0.65rem; font-weight: 700; color: #1e4ed8; background: #e0f2fe; padding: 2px 6px; border-radius: 4px; font-family: monospace;">{{ $log['channel'] }}</span>
                                </td>
                                <td style="padding: 12px 10px; vertical-align: middle;">
                                    <strong style="display: block; font-size: 0.75rem; color: var(--portal-navy-dark);">{{ $log['type'] }}</strong>
                                    <span style="display: block; font-size: 0.68rem; color: var(--portal-muted); margin-top: 1px; line-height: 1.3;">{{ $log['content'] ?? '' }}</span>
                                </td>
                                <td style="padding: 12px 10px; vertical-align: middle;">
                                    <span style="display: inline-flex; align-items: center; gap: 3px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; padding: 2px 6px; border-radius: 20px; background: rgba(16, 185, 129, 0.1); color: #10b981;">
                                        <i data-lucide="check" style="width:9px;height:9px;"></i> {{ $log['status'] }}
                                    </span>
                                </td>
                                <td style="padding: 12px 10px; vertical-align: middle; text-align: right; font-size: 0.7rem; color: var(--portal-muted);">
                                    {{ $log['timestamp'] }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 30px; color: var(--portal-muted);">
                                    <i data-lucide="info" style="width:24px;height:24px;margin-bottom: 6px; color: #cbd5e1; display: block; margin: 0 auto 6px;"></i>
                                    <p style="margin: 0; font-size: 0.78rem;">No email or system notifications dispatched yet.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View --}}
                <div class="mobile-cards-view">
                    @forelse($dispatchLogs as $log)
                    <div class="portal-card-record" style="margin-bottom: 10px; border-left: 3px solid #10b981;">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 6px;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 800; color: #07095a; font-size: 0.88rem; word-break: break-word;">{{ $log['recipient'] }}</div>
                                <div style="font-size: 0.72rem; color: #64748b; font-weight: 600; margin-top: 2px;">{{ $log['type'] }}</div>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <span style="font-size: 0.65rem; font-weight: 700; color: #1e4ed8; background: #e0f2fe; padding: 2px 6px; border-radius: 4px; font-family: monospace;">{{ $log['channel'] }}</span>
                            </div>
                        </div>

                        @if(!empty($log['content']))
                            <div style="font-size: 0.78rem; color: #475569; margin-bottom: 8px; line-height: 1.35; word-break: break-word;">
                                {{ $log['content'] }}
                            </div>
                        @endif

                        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 6px;">
                            <span style="display: inline-flex; align-items: center; gap: 3px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; padding: 2px 6px; border-radius: 20px; background: rgba(16, 185, 129, 0.1); color: #10b981;">
                                <i data-lucide="check" style="width:9px;height:9px;"></i> {{ $log['status'] }}
                            </span>
                            <span style="font-size: 0.7rem; color: #94a3b8;">
                                {{ $log['timestamp'] }}
                            </span>
                        </div>
                    </div>
                    @empty
                    <div style="text-align: center; padding: 24px 16px; color: var(--portal-muted);">
                        <i data-lucide="info" style="width:24px;height:24px;margin-bottom: 6px; color: #cbd5e1; display: block; margin: 0 auto 6px;"></i>
                        <p style="margin: 0; font-size: 0.78rem;">No email or system notifications dispatched yet.</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Styling sliders matching formal e-CCA switch style */
    .rule-toggle-input:checked + .rule-toggle-slider {
        background-color: var(--portal-navy) !important;
    }
    .rule-toggle-slider:before {
        position: absolute;
        content: "";
        height: 12px;
        width: 12px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .2s;
        border-radius: 50%;
    }
    .rule-toggle-input:checked + .rule-toggle-slider:before {
        transform: translateX(16px);
    }
</style>
@endsection
