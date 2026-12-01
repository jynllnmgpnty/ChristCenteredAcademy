@extends('layouts.dashboard')

@section('title', ($cardType === 'student' ? 'Student ID Card - ' : 'Faculty ID Card - ') . $name)
@section('page_title', ($cardType === 'student' ? 'Student ID Card' : 'Faculty ID Card'))

@php
    $canEdit = (Auth::check() && Auth::user()->isAdmin());
    $canUpload = $canEdit && (!empty($canUpload));
@endphp

@section('content')
<div class="id-management-wrapper">
    {{-- Non-printable Toolbar / Navigation --}}
    <div class="id-toolbar no-print">
        <div class="toolbar-left">
            <a href="{{ $backUrl }}" class="btn btn-outline-navy btn-sm toolbar-back-btn">
                <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> <span>{{ $canEdit ? 'Back to Profile' : 'Back to Dashboard' }}</span>
            </a>
            <span class="badge-role {{ $cardType === 'student' ? 'badge-student' : 'badge-faculty' }}">
                <span class="badge-dot"></span>
                <span>{{ $cardType === 'student' ? 'Student ID • DepEd Form 137 / SF9 Format' : 'Official Faculty & Staff ID' }}</span>
            </span>
        </div>

        <div class="toolbar-right">
            <button type="button" class="btn btn-outline-gray btn-sm toolbar-action-btn" id="btnToggleSide" aria-pressed="false" onclick="toggleCardSide()">
                <i data-lucide="rotate-cw" style="width: 15px; height: 15px;"></i> <span>Flip View</span>
            </button>
            <button type="button" class="btn btn-navy btn-sm toolbar-action-btn" onclick="window.print()">
                <i data-lucide="printer" style="width: 15px; height: 15px;"></i> <span class="print-text-desktop">Print ID (CR80 Standard)</span><span class="print-text-mobile">Print ID</span>
            </button>
        </div>
    </div>

    {{-- Information Alert --}}
    <div class="alert-info-box no-print">
        <div style="display: flex; gap: 12px; align-items: flex-start;">
            <i data-lucide="info" style="width: 18px; height: 18px; color: #1e40af; flex-shrink: 0; margin-top: 2px;"></i>
            <div style="font-size: 0.83rem; color: #1e3a8a; line-height: 1.45;">
                @if($canEdit)
                    <strong>CCA ID Card Administration:</strong> Click or drag a photo onto the portrait slot to preview and update. Click any text field (Name, Level, ID No., Emergency Contact) to fine-tune before printing. Printing produces exact standard CR80 wallet dimensions (54mm × 86mm).
                @else
                    <strong>Official Digital ID Card:</strong> This card is an official institutional credential issued by Christ Centered Academy of Lipa City Inc. Modifications are strictly restricted to administrators. Printing produces exact standard CR80 wallet dimensions (54mm × 86mm).
                @endif
            </div>
        </div>
    </div>

    {{-- Main ID Preview Canvas --}}
    <div class="id-preview-stage">
        <div class="id-preview" id="idPreviewContainer">
      <div class="id-card-flipper" id="idCardFlipper">

            {{-- ================= FRONT / COVER ================= --}}
            <article class="id-card id-card--front" id="cardFront">
                {{-- Official CCA Wave Trio (Yellow, Red, Royal Blue) --}}
                <svg class="swoosh" viewBox="0 0 650 1015" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 448 C140 560 330 655 650 688 L650 1015 L0 1015 Z" fill="#ffee00"/>
                    <path d="M0 448 C140 570 340 668 650 705 L650 1015 L0 1015 Z" fill="#d42026"/>
                    <path d="M0 448 C150 588 350 688 650 738 L650 1015 L0 1015 Z" fill="#0a1f9c"/>
                </svg>

                {{-- Photo Slot: Has photo OR Clean Profile Icon Placeholder --}}
                <label class="photo {{ $photoUrl ? 'has-photo' : '' }} {{ $canUpload ? 'can-upload' : 'read-only' }}" id="photoContainer" title="{{ $canUpload ? 'Click or drag a photo to update' : '' }}">
                    @if($canUpload)
                        <input type="file" id="photo-input" accept="image/*" hidden onchange="handlePhotoSelect(this)">
                    @endif

                    <img class="photo-img" id="photoImg" src="{{ $photoUrl ?: '' }}" alt="{{ $name }}" {{ !$photoUrl ? 'hidden' : '' }} onerror="this.hidden=true; const p=document.getElementById('photoPlaceholder'); if(p) p.style.display='flex'; const c=document.getElementById('photoContainer'); if(c) c.classList.remove('has-photo');">

                    <div class="photo-placeholder" id="photoPlaceholder" {{ $photoUrl ? 'style=display:none;' : '' }}>
                        <div class="profile-avatar-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        @if($canUpload)
                            <span class="photo-hint">
                                <i data-lucide="camera" style="width: 12px; height: 12px; display:inline-block; vertical-align:middle;"></i>
                                <span>Upload Photo</span>
                            </span>
                        @endif
                    </div>
                </label>

                {{-- Official CCA Crest Logo (Front) --}}
                <img class="logo logo--front" src="{{ asset('images/logo1.png') }}" alt="Christ Centered Academy of Lipa City logo">

                {{-- Header with School Name & Address (Brought forward above logo) --}}
                <div class="school-header">
                    <h1 class="school-name">Christ Centered Academy<br>of Lipa City Inc.</h1>
                    <p class="school-address">Purok 1, Inosluban, Lipa City Batangas</p>
                    <p class="school-address school-tel">Tel. Nos.: 043-4049927 / 0927-3762172</p>
                </div>

                {{-- School Government ID No --}}
                <p class="school-id">School I.D. No.:<br>427030</p>

                {{-- Student / Faculty Information Over The Royal Wave --}}
                <p class="student-sn {{ $canEdit ? 'editable' : '' }}" {!! $canEdit ? 'contenteditable="true" spellcheck="false" title="Click to edit"' : '' !!}>{{ $cardType === 'student' ? 'SN: ' . $idNumber : 'EMP ID: ' . $idNumber }}</p>
                <p class="student-name {{ $canEdit ? 'editable' : '' }} fit" id="cardName" {!! $canEdit ? 'contenteditable="true" spellcheck="false" title="Click to edit"' : '' !!}>{{ strtoupper($name) }}</p>
                <p class="student-level {{ $canEdit ? 'editable' : '' }} fit" id="cardLevel" {!! $canEdit ? 'contenteditable="true" spellcheck="false" title="Click to edit"' : '' !!}>{{ strtoupper($levelOrRole) }}</p>

                <p class="school-year {{ $canEdit ? 'editable' : '' }}" {!! $canEdit ? 'contenteditable="true" spellcheck="false" title="Click to edit"' : '' !!}>{{ $schoolYear }}</p>
                <p class="school-verse">
                    “And Jesus grew in wisdom and stature,<br>
                    and in favor with God and men”<br>
                    Luke 2:52
                </p>
            </article>

            {{-- ================= BACK / IMPORTANT ================= --}}
            <article class="id-card id-card--back" id="cardBack">
                {{-- Watermark Logo (Back) --}}
                <img class="logo logo--watermark" src="{{ asset('images/logo1.png') }}" alt="CCA Watermark">

                <h2 class="important-title">IMPORTANT</h2>

                <ol class="important-list">
                    <li>This I.D. must be worn at all times while inside the school premises.</li>
                    <li>This card is valid only for the school year indicated.</li>
                    <li>This card is non-transferable.</li>
                    <li>In case of emergency or loss of this card, please report immediately to</li>
                </ol>

                <p class="report-to">CHRIST CENTERED ACADEMY<br>OF LIPA CITY INC.</p>
                <p class="or-to">or to:</p>

                {{-- Emergency Contact Details --}}
                <p class="contact {{ $canEdit ? 'editable' : '' }}" {!! $canEdit ? 'contenteditable="true" spellcheck="false" title="Click to edit emergency contact"' : '' !!}>
                    {{ $emergencyContactName }}<br>
                    {{ $emergencyContactPhone }}
                </p>

                {{-- Head Signature Slot --}}
                <div class="signature-slot">
                    <img src="{{ asset('images/head_signature.png') }}" alt="Ma. Venus P. Alejandro Signature" class="head-signature-img">
                    <div class="signature-line"></div>
                </div>

                <p class="head-name">MA. VENUS P. ALEJANDRO</p>
                <p class="head-title">SCHOOL HEAD</p>
            </article>

              </div>
        </div>
    </div>

    {{-- Optional AJAX Save Photo Action Prompt (Appears when new photo is picked) --}}
    @if($canUpload && !empty($uploadUrl))
        <div class="save-photo-banner no-print" id="savePhotoBanner" style="display: none;">
            <div style="display:flex; align-items:center; gap:10px;">
                <i data-lucide="check-circle" style="width:18px;height:18px;color:#16a34a;"></i>
                <span style="font-size:0.85rem; font-weight:600; color:#1e293b;">New photo selected for preview. Would you like to save this photo permanently to this {{ $cardType }}'s institutional profile?</span>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="button" class="btn btn-navy btn-sm" id="btnSaveUploadedPhoto" onclick="savePhotoToDatabase()">
                    <i data-lucide="upload" style="width:14px;height:14px;"></i> Save to Profile
                </button>
                <button type="button" class="btn btn-outline-gray btn-sm" onclick="dismissSaveBanner()">Cancel</button>
            </div>
        </div>
    @endif
</div>

<style>
/* ==========================================================
   Christ Centered Academy of Lipa City – Official School ID
   Everything inside the card is sized in cqw (1cqw = 1% of card
   width), so the entire card scales fluidly to any screen size
   and prints at exact CR80 credit-card dimensions (54 × 86 mm).
   ========================================================== */

:root {
  --card-w: min(325px, calc(100vw - 36px));
  --navy-text: #1d2160;
  --royal: #0a1f9c;
  --red: #d42026;
  --yellow: #ffee00;
}

.id-management-wrapper {
  max-width: 1000px;
  margin: 0 auto;
  padding-bottom: 32px;
}

.id-toolbar {
  background: white;
  border-radius: var(--radius-md, 10px);
  border: 1px solid var(--gray-200, #e2e8f0);
  padding: 12px 18px;
  margin-bottom: 16px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
}

.toolbar-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.toolbar-back-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 700;
}

.badge-role {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 0.74rem;
  font-weight: 700;
  padding: 5px 12px;
  border-radius: 999px;
  text-transform: uppercase;
  letter-spacing: 0.4px;
}

.badge-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
  flex-shrink: 0;
}

.badge-student {
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
}

.badge-faculty {
  background: #fef3c7;
  color: #92400e;
  border: 1px solid #fde68a;
}

.toolbar-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.toolbar-action-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 700;
}

.print-text-mobile {
  display: none;
}

.alert-info-box {
  background: #eff6ff;
  border-left: 4px solid #3b82f6;
  padding: 12px 16px;
  border-radius: 8px;
  margin-bottom: 24px;
}

.id-preview-stage {
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 24px 16px;
  background: #eef2f7;
  border-radius: var(--radius-lg, 12px);
  border: 1px solid var(--gray-200, #e2e8f0);
  margin-bottom: 24px;
  min-height: 580px;
}

.id-preview {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 36px;
}

.id-card-flipper {
  position: relative;
  width: var(--card-w);
  aspect-ratio: 650 / 1015;
  perspective: 1200px;
  transform-style: preserve-3d;
}

/* ---------- card shell ---------- */
.id-card {
  container-type: inline-size;
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  backface-visibility: hidden;
  -webkit-backface-visibility: hidden;
  transform-style: preserve-3d;
  transition: transform 0.7s cubic-bezier(0.22, 0.61, 0.36, 1);
  overflow: hidden;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 8px 30px rgba(7, 9, 90, 0.22);
  color: #111;
  font-family: Arial, Helvetica, sans-serif;
  user-select: text;
}

.id-card--front {
  transform: rotateY(0deg);
}

.id-card--back {
  display: block;
  transform: rotateY(180deg);
}

.id-card-flipper.is-flipped .id-card--front {
  transform: rotateY(-180deg);
}

.id-card-flipper.is-flipped .id-card--back {
  transform: rotateY(0deg);
}

.id-card > * { position: absolute; }

.logo { display: block; }

/* ==========================================================
   FRONT
   ========================================================== */
.swoosh {
  inset: 0;
  width: 100%;
  height: 100%;
  z-index: 2;
  pointer-events: none;
}

.id-card--front > *:not(.photo):not(.swoosh) { z-index: 3; }

/* ---------- photo / avatar holder ---------- */
.photo {
  z-index: 1;
  left: 42cqw;
  top: 25.5cqw;
  width: 58cqw;
  height: 82cqw;
  overflow: hidden;
  cursor: pointer;
  background: #eef1f8;
  border: .6cqw dashed #9aa5d6;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
}

.photo:hover {
  background: #e3e8f6;
  border-color: var(--royal);
}

.photo.read-only {
  cursor: default !important;
  pointer-events: none;
}

.photo.read-only:hover {
  background: #eef1f8 !important;
  border-color: #9aa5d6 !important;
}

.photo.has-photo {
  border: 0;
  background: #fff;
}

.photo-img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: top center;
}
.photo-img[hidden] { display: none; }

.photo-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  padding-bottom: 8cqw;
  pointer-events: none;
}

.profile-avatar-icon {
  width: 26cqw;
  height: 26cqw;
  border-radius: 50%;
  background: rgba(10, 31, 156, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--royal);
  margin-bottom: 2cqw;
  border: .4cqw solid rgba(10, 31, 156, 0.15);
}

.profile-avatar-icon svg {
  width: 60%;
  height: 60%;
}

.photo-hint {
  font-size: 3.2cqw;
  line-height: 1.25;
  font-weight: 700;
  color: #5a6390;
  text-align: center;
  display: flex;
  align-items: center;
  gap: 1.5cqw;
}

.photo.has-photo .photo-placeholder { display: none !important; }
.photo.drag { outline: .8cqw solid var(--royal); outline-offset: -.8cqw; }

.school-header {
  top: 5.5cqw;
  left: 0;
  width: 100%;
  text-align: center;
  z-index: 10 !important;
  pointer-events: none;
}
.school-header * {
  pointer-events: auto;
}

.school-header p {
  margin: 0;
  margin-bottom: 0 !important;
}

.school-name {
  font-size: 5.2cqw;
  line-height: 1.02;
  font-weight: 700;
  text-transform: uppercase;
  color: var(--navy-text);
  font-family: 'Arial', sans-serif;
  margin: 0;
}

.school-address {
  font-size: 3.2cqw;
  line-height: 1.4;
  color: #222;
  position: relative;
  z-index: 10 !important;
  margin: 0 !important;
  margin-bottom: 0 !important;
}
.school-header .school-name + .school-address { margin-top: 1.8cqw; }

.school-tel {
  position: relative;
  z-index: 15 !important;
  margin: 0 !important;
  margin-bottom: 0 !important;
  text-shadow: 0 0 2px #fff, 0 0 1px #fff;
}

.logo--front {
  left: 10.5cqw;
  top: 33cqw;
  width: 30.5cqw;
  object-fit: contain;
  z-index: 3;
}

.school-id {
  left: 12cqw;
  top: 68.5cqw;
  width: 28cqw;
  text-align: center;
  font-size: 3.5cqw;
  line-height: 1.3;
  font-style: italic;
  font-weight: 700;
  color: var(--navy-text);
}

/* ---------- Text lines over the royal wave ---------- */
.student-sn,
.student-name,
.student-level,
.school-year,
.school-verse {
  left: 0;
  width: 100%;
  text-align: center;
  color: #fff;
  white-space: nowrap;
}

.student-sn {
  top: 105.6cqw;
  font-size: 3.6cqw;
  line-height: 1.2;
  font-weight: 700;
  font-style: italic;
}

.student-name,
.student-level {
  left: 4cqw;
  width: 92cqw;
  overflow: hidden;
  font-size: calc(var(--fs, 4.7) * 1cqw);
  line-height: 1.25;
  font-weight: 700;
  text-transform: uppercase;
}
.student-name  { top: 113cqw; }
.student-level { top: 121.7cqw; }

.school-year {
  top: 130.2cqw;
  font-family: Tahoma, Verdana, Arial, sans-serif;
  font-weight: 400;
  font-size: 5cqw;
  line-height: 1.2;
  letter-spacing: .04em;
}

.school-verse {
  top: 137.7cqw;
  font-size: 3.3cqw;
  line-height: 1.35;
  font-weight: 700;
}

/* editable lines */
.editable { outline: none; cursor: text; }
.editable:hover,
.editable:focus { outline: .3cqw dashed rgba(255, 255, 255, .75); outline-offset: .4cqw; }

/* ==========================================================
   BACK
   ========================================================== */
.id-card--back {
  background: #f9fbff;
  font-family: "Archivo Narrow", "Arial Narrow", Arial, sans-serif;
}

.logo--watermark {
  left: 21.5cqw;
  top: 34cqw;
  width: 57cqw;
  opacity: .13;
  object-fit: contain;
  pointer-events: none;
}

.important-title {
  left: 0;
  top: 19cqw;
  width: 100%;
  text-align: center;
  font-family: "Archivo Black", Arial, sans-serif;
  font-weight: 400;
  font-size: 7.4cqw;
  letter-spacing: .07em;
  color: #111;
}

.important-list {
  left: 12.5cqw;
  top: 31cqw;
  width: 78cqw;
  padding-left: 1.05em;
  font-size: 4.2cqw;
  line-height: 1.45;
  font-weight: 600;
  color: #111;
}

.report-to {
  left: 0;
  top: 75.5cqw;
  width: 100%;
  text-align: center;
  font-size: 5.3cqw;
  line-height: .9;
  font-weight: 700;
  color: var(--navy-text);
}

.or-to {
  left: 0;
  top: 87cqw;
  width: 100%;
  text-align: center;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 3.2cqw;
  font-weight: 700;
}

.contact {
  left: 10cqw;
  top: 93cqw;
  width: 80cqw;
  min-height: 12cqw;
  text-align: center;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 3.4cqw;
  font-weight: 700;
}

.signature-slot {
  left: 26cqw;
  top: 114cqw;
  width: 48cqw;
  height: 14cqw;
  display: flex;
  align-items: flex-end;
  justify-content: center;
  position: relative;
}

.head-signature-img {
  position: absolute;
  bottom: -0.4cqw;
  left: 50%;
  transform: translateX(-50%);
  width: 38cqw;
  height: auto;
  max-height: 14cqw;
  object-fit: contain;
  pointer-events: none;
  z-index: 2;
  filter: drop-shadow(0 0 0.5px rgba(0,0,0,0.5));
}

.signature-line {
  width: 100%;
  border-bottom: .4cqw solid #333;
}

.head-name {
  left: 0;
  top: 130cqw;
  width: 100%;
  text-align: center;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 4.7cqw;
  font-weight: 700;
  color: #111;
}

.head-title {
  left: 0;
  top: 138.5cqw;
  width: 100%;
  text-align: center;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 3.4cqw;
  font-weight: 700;
  font-style: italic;
  color: #111;
}

.save-photo-banner {
  background: white;
  border-radius: var(--radius-md, 10px);
  border: 1px solid var(--gray-200, #e2e8f0);
  padding: 14px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 4px 14px rgba(0,0,0,0.05);
}

/* ==========================================================
   MOBILE & TABLET RESPONSIVE STYLES (≤ 768px)
   ========================================================== */
@media (max-width: 768px) {
  .id-management-wrapper {
    padding-bottom: 120px; /* Provides safe clearance above mobile bottom nav & floating chatbot */
  }

  .id-toolbar {
    flex-direction: column;
    align-items: stretch;
    padding: 12px;
    gap: 10px;
    border-radius: 12px;
  }

  .toolbar-left {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    width: 100%;
  }

  .toolbar-back-btn {
    width: 100%;
    justify-content: center;
    padding: 9px 12px;
    font-size: 0.82rem;
  }

  .badge-role {
    justify-content: center;
    text-align: center;
    border-radius: 8px;
    padding: 6px 10px;
    font-size: 0.72rem;
    line-height: 1.35;
    white-space: normal;
  }

  .toolbar-right {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    width: 100%;
  }

  .toolbar-action-btn {
    width: 100%;
    justify-content: center;
    padding: 9px 8px;
    font-size: 0.78rem;
    white-space: nowrap;
  }

  .print-text-desktop {
    display: none;
  }

  .print-text-mobile {
    display: inline;
  }

  .alert-info-box {
    padding: 12px;
    margin-bottom: 16px;
    border-radius: 10px;
  }

  .id-preview-stage {
    padding: 18px 8px;
    min-height: auto;
    margin-bottom: 24px;
    border-radius: 14px;
    background: #f1f5f9;
  }

  .save-photo-banner {
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
    padding: 14px;
  }

  .save-photo-banner > div:last-child {
    display: grid !important;
    grid-template-columns: 1fr 1fr;
    width: 100%;
  }

  .save-photo-banner .btn {
    width: 100%;
    justify-content: center;
  }
}

/* ==========================================================
   PRINT STYLES: Standard CR80 ID Card Dimensions (54 × 86 mm)
   ========================================================== */
@media print {
  /* Hide all dashboard layout elements */
  header:not(.school-header), aside, .sidebar, .topbar, .id-toolbar, .alert-info-box, .save-photo-banner, .no-print, #sidebar, #topbar {
    display: none !important;
  }
  
  :root { --card-w: 54mm; }
  body, .dashboard-layout, main, .id-management-wrapper, .id-preview-stage {
    background: none !important;
    padding: 0 !important;
    margin: 0 !important;
    display: block !important;
    width: 100% !important;
    min-height: auto !important;
  }
  
  .id-preview {
    gap: 8mm;
    margin: 0;
    padding: 0;
  }

  .id-card-flipper {
    display: contents;
  }
  
  .id-card {
    position: relative !important;
    inset: auto !important;
    width: var(--card-w) !important;
    height: auto !important;
    aspect-ratio: 650 / 1015;
    transform: none !important;
    backface-visibility: visible !important;
    -webkit-backface-visibility: visible !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    break-inside: avoid !important;
    page-break-inside: avoid !important;
  }

  .id-card--front,
  .id-card--back {
    display: block !important;
  }
  
  .editable:hover, .editable:focus { outline: none !important; }
  .photo:not(.has-photo) { border: 0 !important; background: #fff !important; }
  .photo:not(.has-photo) .photo-placeholder { display: none !important; }
  
  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
}
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) {
            lucide.createIcons();
        }

        // Auto-scale long student or faculty names
        fitNameText(document.getElementById('cardName'), 4.7);
        fitNameText(document.getElementById('cardLevel'), 4.5);
    });

    function fitNameText(el, defaultFs = 4.7) {
        if (!el) return;
        let fs = defaultFs;
        el.style.setProperty('--fs', fs);
        while (el.scrollWidth > el.clientWidth && fs > 2.6) {
            fs -= 0.15;
            el.style.setProperty('--fs', fs);
        }
    }

    // Toggle Front / Back View
    let isFlipped = false;
    function toggleCardSide() {
        const flipper = document.getElementById('idCardFlipper');
        const front = document.getElementById('cardFront');
        const back = document.getElementById('cardBack');
        const toggleButton = document.getElementById('btnToggleSide');
        if (!flipper || !front || !back) return;

        isFlipped = !isFlipped;
        flipper.classList.toggle('is-flipped', isFlipped);
        if (toggleButton) {
            toggleButton.setAttribute('aria-pressed', isFlipped ? 'true' : 'false');
        }
    }

    // Local Photo Preview
    let pendingPhotoFile = null;

    function handlePhotoSelect(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            pendingPhotoFile = file;

            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('photoImg');
                const placeholder = document.getElementById('photoPlaceholder');
                const container = document.getElementById('photoContainer');
                const banner = document.getElementById('savePhotoBanner');

                img.src = e.target.result;
                img.hidden = false;
                placeholder.style.display = 'none';
                container.classList.add('has-photo');

                if (banner) {
                    banner.style.display = 'flex';
                }
            };
            reader.readAsDataURL(file);
        }
    }

    function dismissSaveBanner() {
        const banner = document.getElementById('savePhotoBanner');
        if (banner) banner.style.display = 'none';
    }

    async function savePhotoToDatabase() {
        if (!pendingPhotoFile) return;
        const uploadUrl = '{{ $uploadUrl ?? "" }}';
        if (!uploadUrl) return;

        const btn = document.getElementById('btnSaveUploadedPhoto');
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader" style="width:14px;height:14px;" class="animate-spin"></i> Saving...';

        const formData = new FormData();
        formData.append('photo', pendingPhotoFile);
        formData.append('_token', '{{ csrf_token() }}');

        try {
            const res = await fetch(uploadUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (data.success) {
                alert('Profile photo updated and saved to institutional records successfully!');
                dismissSaveBanner();
            } else {
                alert(data.message || 'Could not save photo.');
            }
        } catch (e) {
            console.error(e);
            alert('Upload error occurred.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i data-lucide="upload" style="width:14px;height:14px;"></i> Save to Profile';
            if (window.lucide) lucide.createIcons();
        }
    }
</script>
@endsection
