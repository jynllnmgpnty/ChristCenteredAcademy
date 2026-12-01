@php
    $student->loadMissing(['schoolYear', 'parents.user', 'parents.students']);

    // Extract Father profile
    $father = (array) ($student->father_profile ?? []);
    $fatherLinked = $student->parents->firstWhere('pivot.relationship', 'Father');
    $fatherName = $father['name'] ?? $fatherLinked?->full_name ?? '';
    $fatherPhone = $father['mobile'] ?? $father['phone'] ?? $fatherLinked?->phone ?? '';
    $fatherEmail = $father['email'] ?? $fatherLinked?->email ?? '';
    $fatherDob = $father['birthdate'] ?? $father['dob'] ?? '';
    $fatherReligion = $father['religion'] ?? '';
    $fatherNationality = $father['nationality'] ?? '';
    $fatherEducation = $father['education'] ?? '';
    $fatherOccupation = $father['occupation'] ?? '';
    $fatherCompany = $father['employer'] ?? $father['company'] ?? '';
    $fatherAddress = $father['address'] ?? $student->address ?? '';
    $fatherFb = $father['fb'] ?? $father['messenger'] ?? '';

    // Extract Mother profile
    $mother = (array) ($student->mother_profile ?? []);
    $motherLinked = $student->parents->firstWhere('pivot.relationship', 'Mother');
    $motherName = $mother['name'] ?? $motherLinked?->full_name ?? '';
    $motherPhone = $mother['mobile'] ?? $mother['phone'] ?? $motherLinked?->phone ?? '';
    $motherEmail = $mother['email'] ?? $motherLinked?->email ?? '';
    $motherDob = $mother['birthdate'] ?? $mother['dob'] ?? '';
    $motherReligion = $mother['religion'] ?? '';
    $motherNationality = $mother['nationality'] ?? '';
    $motherEducation = $mother['education'] ?? '';
    $motherOccupation = $mother['occupation'] ?? '';
    $motherCompany = $mother['employer'] ?? $mother['company'] ?? '';
    $motherAddress = $mother['address'] ?? $student->address ?? '';
    $motherFb = $mother['fb'] ?? $mother['messenger'] ?? '';

    // Extract Guardian profile
    $guardian = (array) ($student->guardian_profile ?? []);
    $guardianName = $guardian['name'] ?? $student->guardian_name ?? '';
    $guardianPhone = $guardian['mobile'] ?? $guardian['phone'] ?? $student->guardian_phone ?? '';
    $guardianEmail = $guardian['email'] ?? $student->guardian_email ?? '';
    $guardianDob = $guardian['birthdate'] ?? $guardian['dob'] ?? '';
    $guardianReligion = $guardian['religion'] ?? '';
    $guardianNationality = $guardian['nationality'] ?? '';
    $guardianEducation = $guardian['education'] ?? '';
    $guardianOccupation = $guardian['occupation'] ?? '';
    $guardianCompany = $guardian['employer'] ?? $guardian['company'] ?? '';
    $guardianAddress = $guardian['address'] ?? $student->address ?? '';
    $guardianFb = $guardian['fb'] ?? $guardian['messenger'] ?? '';

    // Checkbox conditions
    $marital = strtolower(trim($student->parental_status ?? ''));
    $isChurch = str_contains($marital, 'church');
    $isAnnulled = str_contains($marital, 'annul');
    $isSeparated = str_contains($marital, 'separat');
    $isRemarried = str_contains($marital, 'remarr');
    $isLivingTogether = str_contains($marital, 'together') || str_contains($marital, 'live-in') || str_contains($marital, 'cohabit');
    $isWidowed = str_contains($marital, 'widow');
    $isCivil = str_contains($marital, 'civil');
    $isMaritalOther = !empty($marital) && !$isChurch && !$isAnnulled && !$isSeparated && !$isRemarried && !$isLivingTogether && !$isWidowed && !$isCivil;

    $living = strtolower(trim($student->residency_status ?? ''));
    $isLivingParents = str_contains($living, 'parent');
    $isLivingSiblings = str_contains($living, 'brother') || str_contains($living, 'sister') || str_contains($living, 'sibling');
    $isLivingGrandparents = str_contains($living, 'grand') || str_contains($living, 'lolo') || str_contains($living, 'lola');
    $isLivingOthers = !empty($living) && !$isLivingParents && !$isLivingSiblings && !$isLivingGrandparents;

    $home = strtolower(trim($student->home_ownership ?? ''));
    $isHomeOwned = str_contains($home, 'own');
    $isHomeRented = str_contains($home, 'rent');
    $isHomeOther = !empty($home) && !$isHomeOwned && !$isHomeRented;

    $genderStr = strtolower(trim($student->gender ?? ''));
    $isMale = str_starts_with($genderStr, 'm') || in_array($genderStr, ['male', 'boy'], true);
    $isFemale = str_starts_with($genderStr, 'f') || in_array($genderStr, ['female', 'girl'], true);

    $ref = strtolower(trim($student->marketing_referral ?? ''));
    $isRefTarpaulin = str_contains($ref, 'tarp');
    $isRefFlyers = str_contains($ref, 'flyer');
    $isRefInternet = str_contains($ref, 'internet') || str_contains($ref, 'social') || str_contains($ref, 'web') || str_contains($ref, 'fb');
    $isRefFriends = str_contains($ref, 'friend') || str_contains($ref, 'neighbor');
    $isRefSignage = str_contains($ref, 'sign');
    $isRefOther = !empty($ref) && !$isRefTarpaulin && !$isRefFlyers && !$isRefInternet && !$isRefFriends && !$isRefSignage;

    $ageDisplay = $student->age_upon_enrollment ?: ($student->date_of_birth ? $student->date_of_birth->age : '');
    $dobDisplay = $student->date_of_birth ? $student->date_of_birth->format('F d, Y') : '';

    // Signatory name fallback
    $signatoryName = $guardianName ?: ($motherName ?: ($fatherName ?: ''));
@endphp

<div class="sis-sheet-wrapper">

    {{-- ════════════════════════════════════════════════════════════ --}}
    {{-- PAGE 1                                                       --}}
    {{-- ════════════════════════════════════════════════════════════ --}}
    <div class="sis-page">
        {{-- Header --}}
        <div class="sis-header">
            <div class="sis-logo-wrap">
                <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo" class="sis-logo">
            </div>
            <div class="sis-school-info">
                <h1 class="sis-school-name">Christ Centered Academy of Lipa City Inc.</h1>
                <p class="sis-school-addr">Purok 1, Inosluban, Lipa City, Batangas</p>
                <p class="sis-school-verse">&ldquo;And Jesus grew in wisdom and stature, and in favor with God and men.&rdquo; Luke 2:52</p>
                <h2 class="sis-doc-title">STUDENT INFORMATION SHEET</h2>
            </div>
        </div>

        <div class="sis-print-note">*Please write in print</div>

        {{-- Meta Row --}}
        <div class="sis-meta-grid">
            <div class="sis-meta-col-left">
                <div class="sis-field-line">
                    <span class="sis-lbl">LEVEL:</span>
                    <span class="sis-val-underline">{{ $student->grade_level ?: '—' }}</span>
                </div>
            </div>
            <div class="sis-meta-col-right">
                <div class="sis-field-line">
                    <span class="sis-lbl">Student No.</span>
                    <span class="sis-val-underline">{{ $student->student_number ?: '—' }}</span>
                </div>
                <div class="sis-field-line">
                    <span class="sis-lbl">SCHOOL YEAR:</span>
                    <span class="sis-val-underline">{{ $student->schoolYear?->name ?? '2026-2027' }}</span>
                </div>
                <div class="sis-field-line">
                    <span class="sis-lbl">LRN:</span>
                    <span class="sis-val-underline">{{ $student->lrn ?: '' }}</span>
                    <small class="sis-sub-note">(If available)</small>
                </div>
            </div>
        </div>

        {{-- Child Name --}}
        <div class="sis-name-section">
            <div class="sis-field-line" style="align-items: flex-end;">
                <span class="sis-lbl" style="white-space: nowrap; margin-right: 6px;">Child's</span>
                <div class="sis-name-col">
                    <span class="sis-name-val">{{ $student->last_name ?: '—' }}</span>
                    <span class="sis-name-sub">Last Name</span>
                </div>
                <div class="sis-name-col">
                    <span class="sis-name-val">{{ $student->first_name ?: '—' }}</span>
                    <span class="sis-name-sub">First Name</span>
                </div>
                <div class="sis-name-col">
                    <span class="sis-name-val">{{ $student->middle_name ?: '—' }}</span>
                    <span class="sis-name-sub">Middle Name</span>
                </div>
            </div>
        </div>

        {{-- Age, DOB, Gender, Siblings --}}
        <div class="sis-row" style="margin-top: 10px;">
            <div class="sis-field-line" style="flex: 1;">
                <span class="sis-lbl">Child's age upon enrollment:</span>
                <span class="sis-val-underline" style="min-width: 60px;">{{ $ageDisplay ?: '—' }}</span>
            </div>
            <div class="sis-field-line" style="flex: 1.4;">
                <span class="sis-lbl">Date of Birth:</span>
                <span class="sis-val-underline" style="min-width: 140px;">{{ $dobDisplay ?: '—' }}</span>
            </div>
        </div>

        <div class="sis-row" style="margin-top: 8px;">
            <div class="sis-field-line" style="flex: 1;">
                <span class="sis-lbl" style="font-weight: 700;">Gender:</span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isMale ? 'checked' : '' }}"></span>
                    <span>Male</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isFemale ? 'checked' : '' }}"></span>
                    <span>Female</span>
                </span>
            </div>
            <div class="sis-field-line" style="flex: 1.4;">
                <span class="sis-lbl" style="font-weight: 700;">Number of Siblings:</span>
                <span class="sis-lbl">Brother/s</span>
                <span class="sis-val-underline" style="min-width: 40px; text-align: center;">{{ $student->siblings_count ?? '0' }}</span>
                <span class="sis-lbl" style="margin-left: 8px;">Sister/s</span>
                <span class="sis-val-underline" style="min-width: 40px; text-align: center;">0</span>
            </div>
        </div>

        {{-- FAMILY DATA TABLE --}}
        <div class="sis-family-wrap">
            <h3 class="sis-section-title">FAMILY DATA</h3>
            <table class="sis-table">
                <thead>
                    <tr>
                        <th style="width: 22%;"></th>
                        <th style="width: 26%;">FATHER</th>
                        <th style="width: 26%;">MOTHER</th>
                        <th style="width: 26%;">GUARDIAN (if any)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="sis-td-lbl">Name(complete)</td>
                        <td>{{ $fatherName ?: '—' }}</td>
                        <td>{{ $motherName ?: '—' }}</td>
                        <td>{{ $guardianName ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">Contact No.</td>
                        <td>{{ $fatherPhone ?: '—' }}</td>
                        <td>{{ $motherPhone ?: '—' }}</td>
                        <td>{{ $guardianPhone ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">Birthdate</td>
                        <td>{{ $fatherDob ?: '—' }}</td>
                        <td>{{ $motherDob ?: '—' }}</td>
                        <td>{{ $guardianDob ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">Religion</td>
                        <td>{{ $fatherReligion ?: '—' }}</td>
                        <td>{{ $motherReligion ?: '—' }}</td>
                        <td>{{ $guardianReligion ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">Nationality</td>
                        <td>{{ $fatherNationality ?: '—' }}</td>
                        <td>{{ $motherNationality ?: '—' }}</td>
                        <td>{{ $guardianNationality ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">Highest Educational<br>Attainment</td>
                        <td>{{ $fatherEducation ?: '—' }}</td>
                        <td>{{ $motherEducation ?: '—' }}</td>
                        <td>{{ $guardianEducation ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">Occupation</td>
                        <td>{{ $fatherOccupation ?: '—' }}</td>
                        <td>{{ $motherOccupation ?: '—' }}</td>
                        <td>{{ $guardianOccupation ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">Name of Company</td>
                        <td>{{ $fatherCompany ?: '—' }}</td>
                        <td>{{ $motherCompany ?: '—' }}</td>
                        <td>{{ $guardianCompany ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">Complete Home Address</td>
                        <td>{{ $fatherAddress ?: '—' }}</td>
                        <td>{{ $motherAddress ?: '—' }}</td>
                        <td>{{ $guardianAddress ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">FB or Messenger Account</td>
                        <td>{{ $fatherFb ?: '—' }}</td>
                        <td>{{ $motherFb ?: '—' }}</td>
                        <td>{{ $guardianFb ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="sis-td-lbl">Email Account</td>
                        <td>{{ $fatherEmail ?: '—' }}</td>
                        <td>{{ $motherEmail ?: '—' }}</td>
                        <td>{{ $guardianEmail ?: '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Parents' Marital Status --}}
        <div class="sis-checkgroup" style="margin-top: 14px;">
            <div class="sis-checkgroup-title">Parents' Marital Status:</div>
            <div class="sis-checkgroup-grid">
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isChurch ? 'checked' : '' }}"></span>
                    <span>Married in Church</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isAnnulled ? 'checked' : '' }}"></span>
                    <span>Annulled</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isSeparated ? 'checked' : '' }}"></span>
                    <span>Separated</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isRemarried ? 'checked' : '' }}"></span>
                    <span>Remarried</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isLivingTogether ? 'checked' : '' }}"></span>
                    <span>Living Together</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isWidowed ? 'checked' : '' }}"></span>
                    <span>Widowed</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isCivil ? 'checked' : '' }}"></span>
                    <span>Married Civilly</span>
                </span>
                <span class="sis-check-item" style="grid-column: span 2;">
                    <span class="sis-checkbox {{ $isMaritalOther ? 'checked' : '' }}"></span>
                    <span>Others:</span>
                    <span class="sis-val-underline" style="min-width: 120px;">{{ $isMaritalOther ? $student->parental_status : '' }}</span>
                </span>
            </div>
        </div>

        {{-- Living with whom & Home Ownership --}}
        <div class="sis-row" style="margin-top: 10px; align-items: flex-start; gap: 24px;">
            <div class="sis-checkgroup" style="flex: 1.1;">
                <div class="sis-checkgroup-title" style="display: inline-block; margin-right: 6px;">Living with whom?</div>
                <div style="display: inline-flex; flex-wrap: wrap; gap: 10px 14px; margin-top: 4px;">
                    <span class="sis-check-item">
                        <span class="sis-checkbox {{ $isLivingParents ? 'checked' : '' }}"></span>
                        <span>Parents</span>
                    </span>
                    <span class="sis-check-item">
                        <span class="sis-checkbox {{ $isLivingSiblings ? 'checked' : '' }}"></span>
                        <span>Brothers/Sisters</span>
                    </span>
                    <span class="sis-check-item">
                        <span class="sis-checkbox {{ $isLivingGrandparents ? 'checked' : '' }}"></span>
                        <span>Grandparents</span>
                    </span>
                    <span class="sis-check-item">
                        <span class="sis-checkbox {{ $isLivingOthers ? 'checked' : '' }}"></span>
                        <span>Others</span>
                        @if($isLivingOthers)
                            <span class="sis-val-underline" style="min-width: 80px;">{{ $student->residency_status }}</span>
                        @endif
                    </span>
                </div>
            </div>

            <div class="sis-checkgroup" style="flex: 0.9;">
                <div class="sis-checkgroup-title" style="display: inline-block; margin-right: 6px;">Home Ownership:</div>
                <div style="display: inline-flex; flex-wrap: wrap; gap: 10px 14px; margin-top: 4px;">
                    <span class="sis-check-item">
                        <span class="sis-checkbox {{ $isHomeOwned ? 'checked' : '' }}"></span>
                        <span>Owned</span>
                    </span>
                    <span class="sis-check-item">
                        <span class="sis-checkbox {{ $isHomeRented ? 'checked' : '' }}"></span>
                        <span>Rented</span>
                    </span>
                    <span class="sis-check-item">
                        <span class="sis-checkbox {{ $isHomeOther ? 'checked' : '' }}"></span>
                        <span>Others:</span>
                        @if($isHomeOther)
                            <span class="sis-val-underline" style="min-width: 60px;">{{ $student->home_ownership }}</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>

        {{-- Last School Attended --}}
        <div class="sis-field-line" style="margin-top: 12px;">
            <span class="sis-lbl" style="font-weight: 700; white-space: nowrap;">Last school attended by your child:</span>
            <span class="sis-val-underline">{{ $student->previous_school ?: '—' }}</span>
        </div>

        {{-- Pertinent Info Prompt --}}
        <div class="sis-prompt-box">
            Please provide us pertinent information regarding any difficulty or challenges in the following areas you are experiencing with your child that may help us anticipate the best possible assistance we can give if and when said pupil manifests such conditions.
        </div>

        {{-- Difficulties a & b --}}
        <div class="sis-narrative-group">
            <div class="sis-narrative-label">a. physical (any allergy in food or recurring illness?)</div>
            <div class="sis-narrative-lines">
                <div class="sis-narrative-val">{{ $student->dev_flags_physical ?: 'None reported' }}</div>
            </div>
        </div>

        <div class="sis-narrative-group">
            <div class="sis-narrative-label">b. social (any difficulty in dealing with other children or adults?)</div>
            <div class="sis-narrative-lines">
                <div class="sis-narrative-val">{{ $student->dev_flags_social ?: 'None reported' }}</div>
            </div>
        </div>

        <div class="sis-page-footer">Page 1 of 2</div>
    </div>

    {{-- ════════════════════════════════════════════════════════════ --}}
    {{-- PAGE 2 (Continuation)                                        --}}
    {{-- ════════════════════════════════════════════════════════════ --}}
    <div class="sis-page sis-page-break">
        {{-- Difficulties c, d, e --}}
        <div class="sis-narrative-group" style="margin-top: 10px;">
            <div class="sis-narrative-label">c. emotional (does he/she have any outburst that is difficult to control?)</div>
            <div class="sis-narrative-lines">
                <div class="sis-narrative-val">{{ $student->dev_flags_emotional ?: 'None reported' }}</div>
            </div>
        </div>

        <div class="sis-narrative-group">
            <div class="sis-narrative-label">d. mental (any difficulty in reading, writing, or mathematical computations?)</div>
            <div class="sis-narrative-lines">
                <div class="sis-narrative-val">{{ $student->dev_flags_cognitive ?: 'None reported' }}</div>
            </div>
        </div>

        <div class="sis-narrative-group">
            <div class="sis-narrative-label">e. communication (any verbal difficulty to express out himself/herself or his/her feeling or ideas?)</div>
            <div class="sis-narrative-lines">
                <div class="sis-narrative-val">{{ $student->dev_flags_speech ?: 'None reported' }}</div>
            </div>
        </div>

        {{-- Transferees Disciplinary History --}}
        <div class="sis-narrative-group" style="margin-top: 24px;">
            <div class="sis-narrative-label" style="font-weight: 700;">
                For transferees only (Elementary Level): Was there an instance when the pupil has been subjected to disciplinary action? If yes, please cite the incident briefly.
            </div>
            <div class="sis-narrative-lines" style="min-height: 60px;">
                <div class="sis-narrative-val">{{ $student->disciplinary_history ?: 'No disciplinary incidents recorded.' }}</div>
            </div>
        </div>

        {{-- Marketing Referral --}}
        <div class="sis-checkgroup" style="margin-top: 24px;">
            <div class="sis-checkgroup-title" style="margin-bottom: 10px;">
                How did you come to know about Christ Centered Academy of Lipa City Inc.?
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 14px 24px; align-items: center;">
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isRefTarpaulin ? 'checked' : '' }}"></span>
                    <span>tarpaulin</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isRefFlyers ? 'checked' : '' }}"></span>
                    <span>flyers</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isRefInternet ? 'checked' : '' }}"></span>
                    <span>internet</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isRefFriends ? 'checked' : '' }}"></span>
                    <span>friends/neighbors</span>
                </span>
                <span class="sis-check-item">
                    <span class="sis-checkbox {{ $isRefSignage ? 'checked' : '' }}"></span>
                    <span>signage</span>
                </span>
                <span class="sis-check-item">
                    <span>Others:</span>
                    <span class="sis-val-underline" style="min-width: 160px;">{{ $isRefOther ? $student->marketing_referral : '' }}</span>
                </span>
            </div>
        </div>

        {{-- Date of enrollment --}}
        <div class="sis-field-line" style="margin-top: 36px; max-width: 480px;">
            <span class="sis-lbl" style="font-weight: 700; white-space: nowrap;">Date of enrollment:</span>
            <span class="sis-val-underline"></span>
        </div>

        {{-- Signature Section --}}
        <div class="sis-signature-box">
            <div class="sis-signature-line">
                <span class="sis-signatory-name">{{ $signatoryName ?: '' }}</span>
            </div>
            <div class="sis-signature-caption">Parents/ Guardian's signature above printed name</div>
        </div>

        <div class="sis-page-footer">Page 2 of 2</div>
    </div>

</div>

{{-- ════════════════════════════════════════════════════════════ --}}
{{-- STYLES (HIGH-FIDELITY PAPER REPRODUCTION)                     --}}
{{-- ════════════════════════════════════════════════════════════ --}}
<style>
.sis-sheet-wrapper {
    display: flex;
    flex-direction: column;
    gap: 30px;
    align-items: center;
    background: transparent;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: #111827;
}

.sis-page {
    width: 100%;
    max-width: 840px;
    background: #ffffff;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    padding: 38px 46px 32px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    box-sizing: border-box;
    position: relative;
    font-size: 13.5px;
    line-height: 1.4;
}

/* Header */
.sis-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 8px;
}
.sis-logo-wrap {
    flex: 0 0 74px;
}
.sis-logo {
    width: 74px;
    height: auto;
    object-fit: contain;
}
.sis-school-info {
    flex: 1;
    text-align: center;
}
.sis-school-name {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    font-size: 21px;
    font-weight: 800;
    color: #000000;
    margin: 0;
    letter-spacing: -0.01em;
}
.sis-school-addr {
    font-size: 12.5px;
    color: #374151;
    margin: 2px 0 0;
}
.sis-school-verse {
    font-size: 11px;
    font-style: italic;
    color: #4b5563;
    margin: 3px 0 6px;
}
.sis-doc-title {
    font-size: 16px;
    font-weight: 800;
    letter-spacing: 0.08em;
    color: #000000;
    margin: 4px 0 0;
}

.sis-print-note {
    font-size: 12px;
    font-style: italic;
    font-weight: 700;
    color: #000000;
    margin: 12px 0 8px;
}

/* Metadata Grid */
.sis-meta-grid {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 8px;
}
.sis-meta-col-left {
    flex: 1;
}
.sis-meta-col-right {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 4px;
    align-items: flex-end;
}

.sis-field-line {
    display: inline-flex;
    align-items: baseline;
    gap: 6px;
    width: 100%;
}
.sis-lbl {
    font-size: 13px;
    font-weight: 600;
    color: #000000;
}
.sis-sub-note {
    font-size: 11px;
    color: #4b5563;
    margin-left: 4px;
}

.sis-val-underline {
    flex: 1;
    border-bottom: 1px solid #000000;
    min-height: 18px;
    font-weight: 600;
    color: #000000;
    padding: 0 4px;
    display: inline-block;
}

/* Child Name Section */
.sis-name-section {
    margin-top: 10px;
}
.sis-name-col {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    border-bottom: 1px solid #000000;
    padding: 0 4px;
}
.sis-name-val {
    font-weight: 700;
    font-size: 14px;
    min-height: 20px;
    color: #000000;
}
.sis-name-sub {
    font-size: 11px;
    color: #374151;
    margin-top: 2px;
}

.sis-row {
    display: flex;
    align-items: baseline;
    gap: 16px;
}

/* Custom Checkbox */
.sis-check-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: #000000;
    user-select: none;
}
.sis-checkbox {
    width: 14px;
    height: 14px;
    border: 1.5px solid #000000;
    display: inline-grid;
    place-items: center;
    box-sizing: border-box;
    position: relative;
    background: #ffffff;
    flex-shrink: 0;
}
.sis-checkbox.checked::after {
    content: "✓";
    font-size: 13px;
    font-weight: 900;
    color: #000000;
    line-height: 1;
    position: absolute;
    top: -2px;
    left: 1px;
}

/* Family Data Table */
.sis-family-wrap {
    margin-top: 14px;
}
.sis-section-title {
    font-size: 13.5px;
    font-weight: 800;
    letter-spacing: 0.04em;
    color: #000000;
    margin: 0 0 4px;
}
.sis-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #000000;
    font-size: 12px;
}
.sis-table th,
.sis-table td {
    border: 1px solid #000000;
    padding: 3.5px 8px;
    vertical-align: middle;
}
.sis-table th {
    background: #fafafa;
    font-weight: 800;
    font-size: 12.5px;
    text-align: center;
    color: #000000;
}
.sis-td-lbl {
    font-weight: 600;
    color: #000000;
    background: #fafafa;
}

/* Checkgroup Sections */
.sis-checkgroup-title {
    font-size: 13px;
    font-weight: 700;
    color: #000000;
    margin-bottom: 4px;
}
.sis-checkgroup-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px 14px;
}

/* Prompt box */
.sis-prompt-box {
    margin-top: 14px;
    font-size: 11.5px;
    line-height: 1.45;
    color: #1f2937;
    text-align: justify;
}

/* Narrative sections (Difficulties & Transferees) */
.sis-narrative-group {
    margin-top: 10px;
}
.sis-narrative-label {
    font-size: 12.5px;
    font-weight: 600;
    color: #000000;
    margin-bottom: 2px;
}
.sis-narrative-lines {
    border-bottom: 1px solid #000000;
    min-height: 22px;
    padding: 2px 4px 1px;
}
.sis-narrative-val {
    font-size: 12.5px;
    font-weight: 500;
    color: #000000;
}

/* Signature */
.sis-signature-box {
    margin-top: 48px;
    width: 380px;
    display: flex;
    flex-direction: column;
    align-items: center;
}
.sis-signature-line {
    width: 100%;
    border-bottom: 1.5px solid #000000;
    text-align: center;
    padding-bottom: 2px;
    min-height: 24px;
}
.sis-signatory-name {
    font-size: 13.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #000000;
}
.sis-signature-caption {
    font-size: 12px;
    font-weight: 700;
    color: #000000;
    margin-top: 4px;
    text-align: center;
}

/* Footer Page Number */
.sis-page-footer {
    position: absolute;
    bottom: 16px;
    left: 0;
    right: 0;
    text-align: center;
    font-size: 11.5px;
    color: #374151;
}

/* ════════════════════════════════════════════════════════════ */
/* PRINT MEDIA RULES (EXACT 2-PAGE SPECIFICATION)              */
/* ════════════════════════════════════════════════════════════ */
@media print {
    @page {
        size: A4 portrait;
        margin: 12mm 14mm;
    }
    body {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .no-print,
    .topbar,
    .sidebar,
    .dashboard-footer,
    .system-crumbs,
    .system-tabs-nav,
    .profile-header-card,
    .system-notice-banner {
        display: none !important;
    }
    .sis-sheet-wrapper {
        gap: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
    }
    .sis-page {
        max-width: 100% !important;
        width: 100% !important;
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        min-height: auto !important;
    }
    .sis-page-break {
        page-break-before: always !important;
        break-before: page !important;
        margin-top: 0 !important;
        padding-top: 14mm !important;
    }
    .sis-page-footer {
        position: static !important;
        margin-top: 18px !important;
    }
}
</style>

