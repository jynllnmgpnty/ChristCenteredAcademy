<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }} - CCA Data Center</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo1.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&family=Cinzel:wght@700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 0;
            background: #f1f5f9;
            color: #0f172a;
            font-size: 11pt;
            line-height: 1.4;
        }

        .print-topbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #07095a;
            color: #ffffff;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 15px rgba(7, 9, 90, 0.25);
        }

        .print-paper {
            max-width: 1000px;
            margin: 28px auto;
            background: #ffffff;
            padding: 40px 48px;
            border-radius: 8px;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
        }

        .doc-header {
            display: flex;
            align-items: center;
            gap: 20px;
            border-bottom: 2px solid #07095a;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .doc-logo {
            width: 78px;
            height: 78px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .doc-header-text {
            flex: 1;
            text-align: center;
            margin-right: 78px;
        }

        .school-name {
            font-family: 'Cinzel', serif;
            font-size: 15pt;
            font-weight: 800;
            color: #07095a;
            margin: 0 0 2px 0;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .school-meta {
            font-size: 8pt;
            color: #475569;
            font-weight: 600;
            margin: 1px 0;
        }

        .school-motto {
            font-size: 7.5pt;
            font-style: italic;
            color: #64748b;
            margin-top: 4px;
        }

        .report-banner {
            text-align: center;
            margin: 18px 0 22px 0;
        }

        .report-title {
            font-size: 13pt;
            font-weight: 800;
            color: #07095a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 4px 0;
        }

        .report-sub {
            font-size: 8.5pt;
            color: #475569;
            font-weight: 600;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 24px;
        }

        .data-table th {
            background: #f1f5f9;
            color: #07095a;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 7.5pt;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }

        .data-table td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .data-table tr:nth-child(even) td {
            background: #fafbfc;
        }

        .status-pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 7pt;
            font-weight: 800;
            text-transform: uppercase;
        }

        .pill-enrolled, .pill-present, .pill-paid, .pill-promoted {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .pill-pending, .pill-late, .pill-partial, .pill-retained {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .pill-dropped, .pill-absent, .pill-unpaid {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .pill-graduated {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .summary-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 8.5pt;
        }

        .signatory-section {
            margin-top: 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            page-break-inside: avoid;
        }

        .signatory-box {
            text-align: center;
        }

        .signatory-name {
            font-weight: 800;
            color: #07095a;
            font-size: 9.5pt;
            text-transform: uppercase;
            border-bottom: 1.5px solid #07095a;
            padding-bottom: 3px;
            margin-bottom: 3px;
        }

        .signatory-role {
            font-size: 8pt;
            color: #475569;
            font-weight: 600;
        }

        .footer-note {
            margin-top: 32px;
            padding-top: 10px;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 7.5pt;
            color: #94a3b8;
        }

        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 9pt !important;
            }
            .no-print, .print-topbar {
                display: none !important;
            }
            .print-paper {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }
            @page {
                margin: 10mm 12mm;
                size: auto;
            }
            .data-table th {
                background: #e2e8f0 !important;
                color: #000000 !important;
            }
        }
    </style>
</head>
<body>

    {{-- Interactive Top Action Bar (Hidden during Print & PDF export) --}}
    <div class="print-topbar no-print">
        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="{{ route('admin.data-export.index', ['school_year_id' => $selectedSy ? $selectedSy->id : 'all']) }}" 
               onclick="if(window.opener && window.history.length <= 1){ window.close(); return false; }" 
               style="background: rgba(255, 255, 255, 0.18); border: 1px solid rgba(255, 255, 255, 0.35); color: #ffffff; padding: 7px 15px; border-radius: 6px; font-weight: 700; font-size: 0.82rem; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; transition: background 0.15s ease;">
                <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Return to Export Hub
            </a>
            <div style="font-size: 0.88rem; font-weight: 800; color: #ffde1b; display: flex; align-items: center; gap: 6px;">
                <i data-lucide="printer" style="width: 16px; height: 16px;"></i>
                {{ $reportTitle }}
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 0.8rem; color: rgba(255, 255, 255, 0.8);">
                Term: <strong>{{ $syLabel }}</strong> • {{ $recordsCount }} record{{ $recordsCount == 1 ? '' : 's' }}
            </span>
            <button onclick="window.print();" style="background: #ffde1b; color: #07095a; border: none; padding: 8px 20px; border-radius: 6px; font-weight: 800; font-size: 0.85rem; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(255, 222, 27, 0.4);">
                <i data-lucide="printer" style="width: 16px; height: 16px;"></i> Print / Save as PDF
            </button>
        </div>
    </div>

    {{-- Document Paper Container --}}
    <div class="print-paper">

        {{-- Formal DepEd / CCA Institutional Header --}}
        <div class="doc-header">
            <img src="{{ asset('images/logo1.png') }}" class="doc-logo" alt="CCA Crest" onerror="this.src='{{ asset('images/logo1.png') }}'">
            <div class="doc-header-text">
                <h1 class="school-name">Christ Centered Academy of Lipa City Inc.</h1>
                <p class="school-meta">DepEd Recognized • School ID: 427030 • Government Recognition No. 008, s. 2018</p>
                <p class="school-meta">Purok 1, Inosluban, Lipa City, Batangas • Tel: (043) 774-2568</p>
                <p class="school-motto">"And Jesus grew in wisdom and stature, and in favor with God and men." Luke 2:52</p>
            </div>
        </div>

        {{-- Report Banner --}}
        <div class="report-banner">
            <h2 class="report-title">{{ $reportTitle }}</h2>
            <div class="report-sub">
                Academic Scope: <strong>{{ $syLabel }}</strong> &bull; Generated: <strong>{{ date('F d, Y - h:i A') }}</strong> &bull; Issuer: <strong>{{ Auth::user()->name }}</strong> ({{ Auth::user()->admin_role_title }})
            </div>
        </div>

        {{-- Optional Summary Strip --}}
        @if(!empty($summaryMetrics))
            <div class="summary-box">
                @foreach($summaryMetrics as $label => $val)
                    <div>
                        <span style="color: #64748b; font-weight: 700; text-transform: uppercase; font-size: 7.2pt;">{{ $label }}:</span>
                        <strong style="color: #07095a; font-size: 9.5pt; margin-left: 4px;">{{ $val }}</strong>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Report Table Content --}}
        @if($reportType === 'students')
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;">#</th>
                        <th>Student #</th>
                        <th>LRN</th>
                        <th>Student Full Name</th>
                        <th>Gender</th>
                        <th>Grade Level</th>
                        <th style="text-align: center;">Status</th>
                        <th style="text-align: center;">General Avg</th>
                        <th>Promotion Outcome</th>
                        <th>Guardian &amp; Contact</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $idx => $s)
                        @php
                            $history = $selectedSy ? $s->academicHistories->firstWhere('school_year_id', $selectedSy->id) : null;
                            $genAvg = $history?->general_average ? number_format($history->general_average, 2) . '%' : '—';
                            $status = $s->enrollment_status ?: 'enrolled';
                            $outcome = $history?->promotion_status ? ucfirst($history->promotion_status) : '—';
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                            <td style="font-family: monospace; font-weight: 700; color: #07095a;">{{ $s->student_number ?: 'N/A' }}</td>
                            <td style="font-family: monospace;">{{ $s->lrn ?: 'N/A' }}</td>
                            <td style="font-weight: 700; color: #07095a;">{{ $s->full_name }}</td>
                            <td>{{ ucfirst($s->gender ?: 'N/A') }}</td>
                            <td style="font-weight: 700;">{{ $history?->grade_level ?: $s->grade_level }}</td>
                            <td style="text-align: center;">
                                <span class="status-pill pill-{{ strtolower($status) }}">{{ $status }}</span>
                            </td>
                            <td style="text-align: center; font-weight: 800; color: #07095a;">{{ $genAvg }}</td>
                            <td style="font-weight: 600; color: #0369a1;">{{ $history?->promoted_to_grade_level ?: $outcome }}</td>
                            <td style="font-size: 7.5pt; color: #475569;">
                                {{ $s->guardian_name ?: 'N/A' }}
                                @if($s->guardian_phone)
                                    <span style="display: block; color: #64748b;">{{ $s->guardian_phone }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 24px; color: #64748b;">No student records found for the selected criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        @elseif($reportType === 'grades')
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;">#</th>
                        <th>Student Name &amp; ID</th>
                        <th>Grade</th>
                        <th>Subject</th>
                        <th style="text-align: center;">Quarter</th>
                        <th style="text-align: center;">Rating</th>
                        <th>Remarks</th>
                        <th>Faculty Encoder</th>
                        <th>Date Encoded</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $idx => $g)
                        <tr>
                            <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                            <td>
                                <strong style="color: #07095a;">{{ $g->student?->full_name ?? 'N/A' }}</strong>
                                <span style="display: block; font-size: 7.2pt; color: #64748b; font-family: monospace;">ID: {{ $g->student?->student_number ?? 'N/A' }}</span>
                            </td>
                            <td style="font-weight: 700;">{{ $g->student?->grade_level ?? 'N/A' }}</td>
                            <td>
                                <strong>{{ $g->subject?->name ?? 'N/A' }}</strong>
                                <span style="display: block; font-size: 7.2pt; color: #64748b;">{{ $g->subject?->code ?? '' }}</span>
                            </td>
                            <td style="text-align: center; font-weight: 700;">{{ $g->quarter }}</td>
                            <td style="text-align: center; font-weight: 800; font-size: 9pt; color: {{ (float)$g->grade_value >= 75 ? '#047857' : '#b91c1c' }};">
                                {{ number_format((float)$g->grade_value, 2) }}
                            </td>
                            <td>{{ $g->remarks ?: 'Passed' }}</td>
                            <td>{{ $g->encoder?->name ?? 'Faculty' }}</td>
                            <td style="font-size: 7.2pt; color: #64748b;">{{ $g->encoded_at ? $g->encoded_at->format('M d, Y') : ($g->created_at ? $g->created_at->format('M d, Y') : 'N/A') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 24px; color: #64748b;">No grade records found for the selected academic scope.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        @elseif($reportType === 'payments')
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;">#</th>
                        <th>OR Number</th>
                        <th>Payment Date</th>
                        <th>Student Name &amp; ID</th>
                        <th>Grade</th>
                        <th>Fee Item</th>
                        <th style="text-align: right;">Amount Paid</th>
                        <th>Method</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @php $sumTotal = 0; @endphp
                    @forelse($records as $idx => $p)
                        @php $sumTotal += (float) $p->amount; @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                            <td style="font-family: monospace; font-weight: 800; color: #07095a;">{{ $p->or_number ?: 'N/A' }}</td>
                            <td>{{ $p->payment_date ? $p->payment_date->format('M d, Y') : 'N/A' }}</td>
                            <td>
                                <strong style="color: #07095a;">{{ $p->student?->full_name ?? 'N/A' }}</strong>
                                <span style="display: block; font-size: 7.2pt; color: #64748b; font-family: monospace;">ID: {{ $p->student?->student_number ?? 'N/A' }}</span>
                            </td>
                            <td style="font-weight: 700;">{{ $p->student?->grade_level ?? 'N/A' }}</td>
                            <td>{{ $p->studentFee?->feeStructure?->name ?? 'Tuition Fee' }}</td>
                            <td style="text-align: right; font-weight: 800; color: #15803d; font-size: 9pt;">₱{{ number_format((float)$p->amount, 2) }}</td>
                            <td style="text-transform: uppercase; font-size: 7.5pt; font-weight: 700;">{{ str_replace('_', ' ', $p->payment_method) }}</td>
                            <td style="font-size: 7.5pt; color: #475569;">{{ $p->remarks ?: 'Official Collection' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 24px; color: #64748b;">No payment records found for the selected scope.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($records->isNotEmpty())
                    <tfoot>
                        <tr style="background: #f8fafc; font-weight: 800; border-top: 2px solid #07095a;">
                            <td colspan="6" style="text-align: right; padding: 10px; font-size: 9pt; color: #07095a;">TOTAL COLLECTIONS:</td>
                            <td style="text-align: right; padding: 10px; font-size: 10pt; color: #15803d;">₱{{ number_format($sumTotal, 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>

        @elseif($reportType === 'schedules')
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;">#</th>
                        <th>Grade Level</th>
                        <th>Subject</th>
                        <th>Assigned Faculty Teacher</th>
                        <th>Day of Week</th>
                        <th>Time Slot</th>
                        <th>Room / Section</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $idx => $s)
                        @php $assignment = $s->subjectAssignment; @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                            <td style="font-weight: 800; color: #07095a;">{{ $assignment?->grade_level ?? 'N/A' }}</td>
                            <td>
                                <strong>{{ $assignment?->subject?->name ?? 'N/A' }}</strong>
                                <span style="display: block; font-size: 7.2pt; color: #64748b;">{{ $assignment?->subject?->code ?? '' }}</span>
                            </td>
                            <td style="font-weight: 600;">{{ $assignment?->teacher?->name ?? 'Unassigned' }}</td>
                            <td style="font-weight: 700;">{{ $s->day_of_week }}</td>
                            <td style="font-weight: 700; color: #07095a;">{{ $s->formatted_time ?: 'TBA' }}</td>
                            <td>{{ $s->room ?: 'Regular Classroom' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 24px; color: #64748b;">No schedule entries configured for this academic term.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        @elseif($reportType === 'attendance')
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;">#</th>
                        <th>Date</th>
                        <th>Student Name &amp; ID</th>
                        <th>Grade</th>
                        <th style="text-align: center;">Status</th>
                        <th>Recorded By</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $idx => $a)
                        @php
                            $dateStr = $a->attendance_date ? (is_string($a->attendance_date) ? $a->attendance_date : $a->attendance_date->format('M d, Y')) : 'N/A';
                            $status = strtolower($a->status);
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                            <td style="font-weight: 700; color: #07095a;">{{ $dateStr }}</td>
                            <td>
                                <strong>{{ $a->student?->full_name ?? 'N/A' }}</strong>
                                <span style="display: block; font-size: 7.2pt; color: #64748b; font-family: monospace;">ID: {{ $a->student?->student_number ?? 'N/A' }}</span>
                            </td>
                            <td>{{ $a->student?->grade_level ?? 'N/A' }}</td>
                            <td style="text-align: center;">
                                <span class="status-pill pill-{{ $status }}">{{ $a->status }}</span>
                            </td>
                            <td>{{ $a->teacher?->name ?? 'Faculty Adviser' }}</td>
                            <td style="font-size: 7.5pt; color: #475569;">{{ $a->remarks ?: 'Official Attendance' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 24px; color: #64748b;">No attendance logs found for this date range.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        {{-- DepEd Institutional Signatory Block --}}
        <div class="signatory-section">
            <div class="signatory-box">
                <div style="font-size: 8pt; color: #64748b; margin-bottom: 32px;">Prepared &amp; Consolidated by:</div>
                <div class="signatory-name">{{ Auth::user()->name }}</div>
                <div class="signatory-role">{{ Auth::user()->admin_role_title }} &bull; Institutional Records</div>
            </div>

            <div class="signatory-box">
                <div style="font-size: 8pt; color: #64748b; margin-bottom: 32px;">Certified Correct &amp; Verified:</div>
                <div class="signatory-name">School Principal / Registrar</div>
                <div class="signatory-role">Office of the Registrar &bull; DepEd Liaison</div>
            </div>
        </div>

        {{-- Official Security Footer --}}
        <div class="footer-note">
            <span>Christ Centered Academy of Lipa City Inc. &bull; Official Institutional Record</span>
            <span>Security ID: {{ strtoupper(substr(md5(Auth::id() . date('YmdHis')), 0, 16)) }} &bull; Page 1 of 1</span>
        </div>

    </div>

    <script>
        if (window.lucide) {
            lucide.createIcons();
        }

        @if(!empty($autoPrint))
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 600);
            });
        @endif
    </script>
</body>
</html>
