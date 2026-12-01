{{-- Single Scholastic Record Box for SF10-ES --}}
@php
    $hasData = !empty($box['hasData']);
    $schoolName = $hasData ? 'Christ Centered Academy of Lipa City Inc.' : '';
    $schoolId = $hasData ? '427030' : '';
    $district = $hasData ? 'North District' : '';
    $division = $hasData ? 'Lipa City' : '';
    $region = $hasData ? 'Region IV-A' : '';
    $gradeDisplay = $box['gradeNum'] ? ($box['gradeNum'] . ($box['gradeLabel'] ? ' (' . $box['gradeLabel'] . ')' : '')) : '';
@endphp

<div class="sf10-box">
    {{-- Box Header --}}
    <div class="sf10-box-head">
        <div class="sf10-head-line">
            <div class="sf10-line-item flex-3">
                <span class="sf10-lbl">School:</span>
                <span class="sf10-bx-fill flex-1">{{ $schoolName }}</span>
            </div>
            <div class="sf10-line-item flex-1">
                <span class="sf10-lbl">School ID:</span>
                <span class="sf10-bx-fill flex-1">{{ $schoolId }}</span>
            </div>
        </div>
        <div class="sf10-head-line">
            <div class="sf10-line-item flex-1">
                <span class="sf10-lbl">District:</span>
                <span class="sf10-bx-fill flex-1">{{ $district }}</span>
            </div>
            <div class="sf10-line-item flex-1">
                <span class="sf10-lbl">Division:</span>
                <span class="sf10-bx-fill flex-1">{{ $division }}</span>
            </div>
            <div class="sf10-line-item flex-1">
                <span class="sf10-lbl">Region:</span>
                <span class="sf10-bx-fill flex-1">{{ $region }}</span>
            </div>
        </div>
        <div class="sf10-head-line">
            <div class="sf10-line-item flex-2">
                <span class="sf10-lbl">Classified as Grade:</span>
                <span class="sf10-bx-fill font-bold" style="min-width: 45px;">{{ $gradeDisplay }}</span>
            </div>
            <div class="sf10-line-item flex-1">
                <span class="sf10-lbl">Section:</span>
                <span class="sf10-bx-fill flex-1">{{ $box['sectionName'] }}</span>
            </div>
            <div class="sf10-line-item flex-2">
                <span class="sf10-lbl">School Year:</span>
                <span class="sf10-bx-fill flex-1 font-bold">{{ $box['schoolYearName'] }}</span>
            </div>
        </div>
        <div class="sf10-head-line" style="margin-bottom: 0;">
            <div class="sf10-line-item flex-3">
                <span class="sf10-lbl">Name of Adviser/Teacher:</span>
                <span class="sf10-bx-fill flex-1">{{ $box['teacherName'] }}</span>
            </div>
            <div class="sf10-line-item flex-2">
                <span class="sf10-lbl">Signature:</span>
                <span class="sf10-bx-fill flex-1"></span>
            </div>
        </div>
    </div>

    {{-- Subjects & Ratings Table --}}
    <table class="sf10-table">
        <thead>
            <tr>
                <th rowspan="2" class="th-learn">LEARNING AREAS</th>
                <th colspan="4" class="th-qtr">Quarterly Rating</th>
                <th rowspan="2" class="th-final">Final Rating</th>
                <th rowspan="2" class="th-rem">Remarks</th>
            </tr>
            <tr>
                <th class="th-q">1</th>
                <th class="th-q">2</th>
                <th class="th-q">3</th>
                <th class="th-q">4</th>
            </tr>
        </thead>
        <tbody>
            @foreach($box['subjects'] as $subj)
                <tr>
                    <td class="td-subj">{{ $subj['name'] }}</td>
                    <td class="td-grade">{{ $subj['q1'] }}</td>
                    <td class="td-grade">{{ $subj['q2'] }}</td>
                    <td class="td-grade">{{ $subj['q3'] }}</td>
                    <td class="td-grade">{{ $subj['q4'] }}</td>
                    <td class="td-grade font-bold">{{ $subj['final'] }}</td>
                    <td class="td-rem">{{ $subj['remarks'] }}</td>
                </tr>
            @endforeach

            {{-- General Average Row --}}
            <tr class="tr-gen-avg">
                <td class="td-gen-avg-lbl">General Average</td>
                <td class="td-grade"></td>
                <td class="td-grade"></td>
                <td class="td-grade"></td>
                <td class="td-grade"></td>
                <td class="td-grade font-bold">{{ $box['generalAverage'] }}</td>
                <td class="td-rem font-bold">{{ $box['generalRemarks'] }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Remedial Classes Sub-section --}}
    <div class="sf10-remedial-wrap">
        <div class="sf10-remedial-head">
            <span>Remedial Classes</span>
            <span>Conducted from: <span class="sf10-rem-line"></span></span>
            <span>to <span class="sf10-rem-line"></span></span>
        </div>
        <table class="sf10-remedial-table">
            <thead>
                <tr>
                    <th style="width: 34%;">Learning Areas</th>
                    <th style="width: 14%;">Final Rating</th>
                    <th style="width: 18%;">Remedial Class Mark</th>
                    <th style="width: 18%;">Recomputed Final Grade</th>
                    <th style="width: 16%;">Remarks</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

