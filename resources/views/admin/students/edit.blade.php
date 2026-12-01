@extends('layouts.dashboard')

@section('title', 'Edit Student - Admin')
@section('page_title', 'Update Student Information Sheet')

@section('content')
<style>
    /* Tab System Styling */
    .tab-nav {
        display: flex;
        gap: 8px;
        margin-bottom: 24px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 8px;
        overflow-x: auto;
    }

    .tab-link {
        padding: 10px 18px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        color: #475569;
        font-weight: 700;
        font-size: 0.88rem;
        cursor: pointer;
        transition: all 0.25s ease;
        white-space: nowrap;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .tab-link:hover {
        background: #edf2f7;
        color: #07095a;
        transform: translateY(-1px);
    }

    .tab-link.active {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.2);
    }

    .tab-link.active i {
        color: #ffde1b;
    }

    .tab-pane {
        display: none;
        animation: fadeIn 0.3s ease-in-out;
    }

    .tab-pane.active {
        display: block;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .sub-section-title {
        color: #07095a;
        border-left: 3px solid #ffde1b;
        padding-left: 10px;
        margin-bottom: 16px;
        margin-top: 24px;
        text-transform: uppercase;
        font-size: 0.88rem;
        font-weight: 800;
        letter-spacing: 0.5px;
    }

    .form-group {
        margin-bottom: 16px;
    }

    .form-group label {
        display: block;
        font-weight: 700;
        margin-bottom: 6px;
        color: #1e293b;
        font-size: 0.86rem;
    }

    .form-control {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.9rem;
        transition: all 0.2s;
        box-sizing: border-box;
    }

    .form-control:focus {
        border-color: #07095a;
        outline: none;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.1);
    }

    /* Checklist row styling */
    .checklist-row {
        display: grid;
        grid-template-columns: 2fr 1fr;
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        align-items: center;
        border-radius: 8px;
        transition: background 0.2s;
    }

    .checklist-row:hover {
        background: #f8fafc;
    }
</style>

<div style="margin-bottom: 16px; display: flex; align-items: center; gap: 8px;">
    <a href="{{ route('admin.students.show', $student) }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
        <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> Back to Profile
    </a>
</div>

<div class="card" style="max-width: 1040px; margin: 0 auto; padding: 28px;">
    <form action="{{ route('admin.students.update', $student) }}" method="POST" enctype="multipart/form-data" id="studentForm">
        @csrf
        @method('PUT')

        {{-- Main profile photo & title --}}
        <div style="display: flex; gap: 24px; margin-bottom: 24px; border-bottom: 2px solid #f1f5f9; padding-bottom: 20px; align-items: flex-end; flex-wrap: wrap;">
            <div style="text-align: center;">
                <div id="photo-preview" style="width: 110px; height: 110px; background: #f8fafc; border: 2px solid #cbd5e1; border-radius: 16px; display: flex; align-items: center; justify-content: center; overflow: hidden; margin-bottom: 10px; position: relative; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.04);">
                    @if($student->profile_pic)
                        <img src="{{ Storage::url($student->profile_pic) }}" style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        <i data-lucide="user" style="width: 44px; height: 44px; color: #94a3b8;"></i>
                    @endif
                </div>
                <label class="btn btn-sm btn-outline" style="cursor: pointer; padding: 6px 12px; font-size: 0.78rem; display: block; text-align: center; font-weight: 700;">
                    <i data-lucide="camera" style="width: 13px; height: 13px; vertical-align: middle; margin-right: 4px;"></i> Change Photo
                    <input type="file" name="profile_pic" id="profile_pic" accept="image/*" style="display: none;">
                </label>
                @error('profile_pic') <span style="color: #cf0707; font-size: 0.75rem;">{{ $message }}</span> @enderror
            </div>
            <div style="flex: 1; min-width: 250px;">
                <div style="display: inline-flex; align-items: center; gap: 6px; background: rgba(7, 9, 90, 0.06); padding: 3px 10px; border-radius: 999px; margin-bottom: 6px;">
                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #07095a;"></span>
                    <span style="font-size: 0.75rem; font-weight: 800; color: #07095a; text-transform: uppercase;">Edit Learner Profile</span>
                </div>
                <h2 style="margin: 0; color: #07095a; font-size: 1.5rem; font-weight: 800;">Edit Student Information Sheet</h2>
                <p style="margin: 4px 0 0 0; color: #64748b; font-size: 0.88rem;">Updating profile details for <strong style="color: #07095a;">{{ $student->first_name }} {{ $student->last_name }}</strong>.</p>
            </div>
        </div>

        {{-- Tab Navigation --}}
        <div class="tab-nav">
            <button type="button" class="tab-link active" data-tab="basic"><i data-lucide="user"></i> Basic Info</button>
            <button type="button" class="tab-link" data-tab="family"><i data-lucide="users"></i> Family Directory</button>
            <button type="button" class="tab-link" data-tab="residency"><i data-lucide="home"></i> Residency & Referral</button>
            <button type="button" class="tab-link" data-tab="development"><i data-lucide="brain"></i> Dev Flags</button>
            <button type="button" class="tab-link" data-tab="checklist"><i data-lucide="check-square"></i> Document Checklist</button>
        </div>

        {{-- Tab 1: Basic Information --}}
        <div class="tab-pane active" id="tab-basic">
            <h4 class="sub-section-title">Personal Details</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>First Name <span style="color:red;">*</span></label>
                    <input type="text" name="first_name" value="{{ old('first_name', $student->first_name) }}" required class="form-control">
                    @error('first_name') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>
                
                <div class="form-group">
                    <label>Middle Name</label>
                    <input type="text" name="middle_name" value="{{ old('middle_name', $student->middle_name) }}" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Last Name <span style="color:red;">*</span></label>
                    <input type="text" name="last_name" value="{{ old('last_name', $student->last_name) }}" required class="form-control">
                    @error('last_name') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid-3">
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth" id="dob_input" value="{{ old('date_of_birth', $student->date_of_birth ? $student->date_of_birth->format('Y-m-d') : '') }}" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Age upon Enrollment</label>
                    <input type="number" name="age_upon_enrollment" id="age_input" value="{{ old('age_upon_enrollment', $student->age_upon_enrollment) }}" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-control">
                        <option value="">Select Gender...</option>
                        <option value="Male" {{ in_array(strtolower((string)old('gender', $student->gender)), ['male', 'm'], true) ? 'selected' : '' }}>Male</option>
                        <option value="Female" {{ in_array(strtolower((string)old('gender', $student->gender)), ['female', 'f'], true) ? 'selected' : '' }}>Female</option>
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Complete Address</label>
                    <input type="text" name="address" value="{{ old('address', $student->address) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Number of Siblings (Brothers/Sisters)</label>
                    <input type="number" name="siblings_count" value="{{ old('siblings_count', $student->siblings_count ?? 0) }}" class="form-control">
                </div>
            </div>

            <h4 class="sub-section-title">Academic & Institutional Registry</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>Student Number <span style="color:red;">*</span></label>
                    <input type="text" name="student_number" value="{{ old('student_number', $student->student_number) }}" required class="form-control" style="font-family: monospace; font-weight: 700; font-size: 1.05rem;">
                    @error('student_number') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label>LRN (Learner Reference Number)</label>
                    <input type="text" name="lrn" inputmode="numeric" pattern="[0-9]*" maxlength="12" value="{{ old('lrn', $student->lrn) }}" class="form-control">
                    @error('lrn') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label>Academic Year <span style="color:red;">*</span></label>
                    <select name="school_year_id" required class="form-control">
                        <option value="">Select Year...</option>
                        @foreach($schoolYears as $sy)
                            <option value="{{ $sy->id }}" {{ old('school_year_id', $student->school_year_id) == $sy->id ? 'selected' : '' }}>{{ $sy->name }}</option>
                        @endforeach
                    </select>
                    @error('school_year_id') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>
            </div>

            <input type="hidden" name="enrollment_status" value="{{ old('enrollment_status', $student->enrollment_status ?? 'pending') }}">

            <div class="grid-2">
                <div class="form-group">
                    <label>Grade Level <span style="color:red;">*</span></label>
                    <select name="grade_level" id="grade_level" required class="form-control">
                        <option value="">Select Grade...</option>
                        <option value="Kindergarten" {{ in_array(old('grade_level', $student->grade_level), ['Kinder', 'Kindergarten'], true) ? 'selected' : '' }}>Kindergarten</option>
                        @for($i=1; $i<=6; $i++)
                            <option value="Grade {{ $i }}" {{ old('grade_level', $student->grade_level) == "Grade {$i}" ? 'selected' : '' }}>Grade {{ $i }}</option>
                        @endfor
                    </select>
                </div>

                <div class="form-group">
                    <label>Payment Scheme / Plan <span style="color:red;">*</span></label>
                    <select name="payment_scheme" id="payment_scheme_select" required class="form-control" style="font-weight: 600;">
                        <option value="installment" {{ old('payment_scheme', $student->payment_scheme) == 'installment' ? 'selected' : '' }}>Installment Plan (10 Monthly Terms)</option>
                        <option value="full_payment" {{ old('payment_scheme', $student->payment_scheme) == 'full_payment' ? 'selected' : '' }}>Full Payment Plan (One-Time Annual)</option>
                    </select>
                    @error('payment_scheme') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group" style="position: relative;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-xs);">
                        <label style="margin: 0; font-weight: 700;">Discount Policies / Codes <span style="font-weight: 500; font-size: 0.78rem; color: #64748b;">(Multiple Allowed)</span></label>
                        <button type="button" id="btn-browse-discounts" style="background: none; border: none; color: #1d4ed8; font-size: 0.76rem; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 4px; padding: 0;">
                            <i data-lucide="tag" style="width: 12px; height: 12px;"></i> View Policies (Select Multiple)
                        </button>
                    </div>

                    {{-- Selected Discount Chips Container --}}
                    <div id="selected_discounts_container" style="display: none; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;"></div>

                    <div style="display: flex; gap: 6px;">
                        <input type="text" name="discount_code" id="discount_code_input" value="{{ old('discount_code', $student->discount_code) }}" class="form-control" placeholder="Select policies above or enter codes separated by comma (e.g. SIBLING2, OSF-FULL350)" style="text-transform: uppercase; font-family: monospace; font-weight: 700; font-size: 0.85rem;">
                        <button type="button" id="btn-validate-code" class="btn btn-navy btn-sm" style="padding: 0 14px; font-weight: 700; flex-shrink: 0;">Check</button>
                    </div>
                    <div id="discount-code-preview" style="display: none; margin-top: 6px; padding: 8px 12px; border-radius: 8px; font-size: 0.82rem; font-weight: 600;"></div>
                    @error('discount_code') <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label>Date Enrolled</label>
                    <input type="date" name="date_enrolled" value="{{ old('date_enrolled', $student->date_enrolled ? $student->date_enrolled->format('Y-m-d') : '') }}" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label>Remarks</label>
                <input type="text" name="remarks" value="{{ old('remarks', $student->remarks) }}" class="form-control">
            </div>
        </div>

        {{-- Tab 2: Family Profiles Directory --}}
        <div class="tab-pane" id="tab-family">

            <div class="form-group">
                <label>Parental Marital Status</label>
                <select name="parental_status" class="form-control" style="max-width: 300px;">
                    <option value="">Select status...</option>
                    <option value="Married in Church" {{ old('parental_status', $student->parental_status) == 'Married in Church' ? 'selected' : '' }}>Married in Church</option>
                    <option value="Married Civilly" {{ old('parental_status', $student->parental_status) == 'Married Civilly' ? 'selected' : '' }}>Married Civilly</option>
                    <option value="Living Together" {{ old('parental_status', $student->parental_status) == 'Living Together' ? 'selected' : '' }}>Living Together</option>
                    <option value="Separated" {{ old('parental_status', $student->parental_status) == 'Separated' ? 'selected' : '' }}>Separated</option>
                    <option value="Annulled" {{ old('parental_status', $student->parental_status) == 'Annulled' ? 'selected' : '' }}>Annulled</option>
                    <option value="Remarried" {{ old('parental_status', $student->parental_status) == 'Remarried' ? 'selected' : '' }}>Remarried</option>
                    <option value="Widowed" {{ old('parental_status', $student->parental_status) == 'Widowed' ? 'selected' : '' }}>Widowed</option>
                    <option value="Other" {{ old('parental_status', $student->parental_status) == 'Other' ? 'selected' : '' }}>Other</option>
                </select>
            </div>

            {{-- Father Profile --}}
            <h4 class="sub-section-title">Father's Detailed Profile</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>Complete Name</label>
                    <input type="text" name="father_profile[name]" value="{{ old('father_profile.name', $student->father_profile['name'] ?? ($student->guardian_relationship === 'Father' ? $student->guardian_name : '')) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="father_profile[mobile]" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXXX" value="{{ old('father_profile.mobile', $student->father_profile['mobile'] ?? ($student->guardian_relationship === 'Father' ? $student->guardian_phone : '')) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="father_profile[dob]" value="{{ old('father_profile.dob', $student->father_profile['dob'] ?? $student->father_profile['birthdate'] ?? '') }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Religion</label>
                    <input type="text" name="father_profile[religion]" value="{{ old('father_profile.religion', $student->father_profile['religion'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Nationality</label>
                    <input type="text" name="father_profile[nationality]" value="{{ old('father_profile.nationality', $student->father_profile['nationality'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Educational Attainment</label>
                    <input type="text" name="father_profile[education]" value="{{ old('father_profile.education', $student->father_profile['education'] ?? '') }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Occupation</label>
                    <input type="text" name="father_profile[occupation]" value="{{ old('father_profile.occupation', $student->father_profile['occupation'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Employer / Company Name</label>
                    <input type="text" name="father_profile[employer]" value="{{ old('father_profile.employer', $student->father_profile['employer'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Home Address</label>
                    <input type="text" name="father_profile[address]" value="{{ old('father_profile.address', $student->father_profile['address'] ?? ($student->address ?? '')) }}" class="form-control">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>FB / Messenger Account Name</label>
                    <input type="text" name="father_profile[fb]" value="{{ old('father_profile.fb', $student->father_profile['fb'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="father_profile[email]" value="{{ old('father_profile.email', $student->father_profile['email'] ?? ($student->guardian_relationship === 'Father' || (empty($student->mother_profile['name']) && empty($student->guardian_profile['name'])) ? $student->guardian_email : '')) }}" class="form-control">
                </div>
            </div>

            {{-- Mother Profile --}}
            <h4 class="sub-section-title">Mother's Detailed Profile (Maiden Name)</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>Complete Name</label>
                    <input type="text" name="mother_profile[name]" value="{{ old('mother_profile.name', $student->mother_profile['name'] ?? ($student->guardian_relationship === 'Mother' ? $student->guardian_name : '')) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="mother_profile[mobile]" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXXX" value="{{ old('mother_profile.mobile', $student->mother_profile['mobile'] ?? ($student->guardian_relationship === 'Mother' ? $student->guardian_phone : '')) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="mother_profile[dob]" value="{{ old('mother_profile.dob', $student->mother_profile['dob'] ?? $student->mother_profile['birthdate'] ?? '') }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Religion</label>
                    <input type="text" name="mother_profile[religion]" value="{{ old('mother_profile.religion', $student->mother_profile['religion'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Nationality</label>
                    <input type="text" name="mother_profile[nationality]" value="{{ old('mother_profile.nationality', $student->mother_profile['nationality'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Educational Attainment</label>
                    <input type="text" name="mother_profile[education]" value="{{ old('mother_profile.education', $student->mother_profile['education'] ?? '') }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Occupation</label>
                    <input type="text" name="mother_profile[occupation]" value="{{ old('mother_profile.occupation', $student->mother_profile['occupation'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Employer Name</label>
                    <input type="text" name="mother_profile[employer]" value="{{ old('mother_profile.employer', $student->mother_profile['employer'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Home Address</label>
                    <input type="text" name="mother_profile[address]" value="{{ old('mother_profile.address', $student->mother_profile['address'] ?? ($student->address ?? '')) }}" class="form-control">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>FB / Messenger Account Name</label>
                    <input type="text" name="mother_profile[fb]" value="{{ old('mother_profile.fb', $student->mother_profile['fb'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="mother_profile[email]" value="{{ old('mother_profile.email', $student->mother_profile['email'] ?? ($student->guardian_relationship === 'Mother' ? $student->guardian_email : '')) }}" class="form-control">
                </div>
            </div>

            {{-- Guardian Profile --}}
            <h4 class="sub-section-title">Guardian Profile (If not living with parents)</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>Complete Name</label>
                    <input type="text" name="guardian_profile[name]" value="{{ old('guardian_profile.name', $student->guardian_profile['name'] ?? (!in_array($student->guardian_relationship, ['Father', 'Mother', 'Parents'], true) ? $student->guardian_name : '')) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Relationship to Student</label>
                    <input type="text" name="guardian_profile[relationship]" value="{{ old('guardian_profile.relationship', $student->guardian_profile['relationship'] ?? (!in_array($student->guardian_relationship, ['Father', 'Mother', 'Parents'], true) ? $student->guardian_relationship : '')) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="guardian_profile[mobile]" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXXX" value="{{ old('guardian_profile.mobile', $student->guardian_profile['mobile'] ?? (!in_array($student->guardian_relationship, ['Father', 'Mother', 'Parents'], true) ? $student->guardian_phone : '')) }}" class="form-control">
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="guardian_profile[email]" value="{{ old('guardian_profile.email', $student->guardian_profile['email'] ?? (!in_array($student->guardian_relationship, ['Father', 'Mother', 'Parents'], true) ? $student->guardian_email : '')) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Occupation</label>
                    <input type="text" name="guardian_profile[occupation]" value="{{ old('guardian_profile.occupation', $student->guardian_profile['occupation'] ?? '') }}" class="form-control">
                </div>
                <div class="form-group">
                    <label>Home Address</label>
                    <input type="text" name="guardian_profile[address]" value="{{ old('guardian_profile.address', $student->guardian_profile['address'] ?? $student->address) }}" class="form-control">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>FB / Messenger Account</label>
                    <input type="text" name="guardian_profile[fb]" value="{{ old('guardian_profile.fb', $student->guardian_profile['fb'] ?? '') }}" class="form-control">
                </div>
            </div>
        </div>

        {{-- Tab 3: Residency & Marketing Details --}}
        <div class="tab-pane" id="tab-residency">
            <h4 class="sub-section-title">Residency Status</h4>
            <div class="grid-3">
                <div class="form-group">
                    <label>Living Status</label>
                    <select name="residency_status" class="form-control">
                        <option value="">Select living setup...</option>
                        <option value="With parents" {{ old('residency_status', $student->residency_status) == 'With parents' ? 'selected' : '' }}>With parents</option>
                        <option value="With siblings" {{ old('residency_status', $student->residency_status) == 'With siblings' ? 'selected' : '' }}>With siblings</option>
                        <option value="With grandparents" {{ old('residency_status', $student->residency_status) == 'With grandparents' ? 'selected' : '' }}>With grandparents</option>
                        <option value="With guardians / others" {{ old('residency_status', $student->residency_status) == 'With guardians / others' ? 'selected' : '' }}>With guardians / others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Home Ownership</label>
                    <select name="home_ownership" class="form-control">
                        <option value="">Select ownership...</option>
                        <option value="Owned" {{ old('home_ownership', $student->home_ownership) == 'Owned' ? 'selected' : '' }}>Owned</option>
                        <option value="Rented" {{ old('home_ownership', $student->home_ownership) == 'Rented' ? 'selected' : '' }}>Rented</option>
                        <option value="Living with relatives" {{ old('home_ownership', $student->home_ownership) == 'Living with relatives' ? 'selected' : '' }}>Living with relatives</option>
                        <option value="Other" {{ old('home_ownership', $student->home_ownership) == 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Last School Attended</label>
                    <input type="text" name="previous_school" value="{{ old('previous_school', $student->previous_school) }}" class="form-control">
                </div>
            </div>

            <h4 class="sub-section-title">Transferee & Disciplinary Background Checks</h4>
            <div class="form-group">
                <label>Disciplinary History Check</label>
                <textarea name="disciplinary_history" rows="3" class="form-control" placeholder="Disciplinary actions check description.">{{ old('disciplinary_history', $student->disciplinary_history) }}</textarea>
            </div>

            <h4 class="sub-section-title">Marketing & Referral Metrics</h4>
            <div class="form-group">
                <label>How did you learn about Christ Centered Academy?</label>
                <select name="marketing_referral" class="form-control" style="max-width: 300px;">
                    <option value="">Select marketing metric...</option>
                    <option value="Tarpaulin" {{ old('marketing_referral', $student->marketing_referral) == 'Tarpaulin' ? 'selected' : '' }}>Tarpaulin Signages</option>
                    <option value="Flyers" {{ old('marketing_referral', $student->marketing_referral) == 'Flyers' ? 'selected' : '' }}>Flyers & Brochures</option>
                    <option value="Internet / Social Media" {{ old('marketing_referral', $student->marketing_referral) == 'Internet / Social Media' ? 'selected' : '' }}>Internet / Facebook Page</option>
                    <option value="Friends / Neighbors" {{ old('marketing_referral', $student->marketing_referral) == 'Friends / Neighbors' ? 'selected' : '' }}>Friends / Neighbors Recommendations</option>
                    <option value="Signage / Drive-by" {{ old('marketing_referral', $student->marketing_referral) == 'Signage / Drive-by' ? 'selected' : '' }}>School Site Signage</option>
                    <option value="Others" {{ old('marketing_referral', $student->marketing_referral) == 'Others' ? 'selected' : '' }}>Others</option>
                </select>
            </div>
        </div>

        {{-- Tab 4: Special Development Flags --}}
        <div class="tab-pane" id="tab-development">
            <h4 class="sub-section-title">Student Developmental & Learning Evaluation Flags</h4>
            <p style="color: var(--gray-500); font-size: 0.85rem; margin-bottom: var(--space-md);">
                Input any special flags requiring monitoring by instructors.
            </p>

            <div class="form-group">
                <label>1. Physical Challenges / Allergies / Medical Issues</label>
                <input type="text" name="dev_flags_physical" value="{{ old('dev_flags_physical', $student->dev_flags_physical) }}" class="form-control">
            </div>

            <div class="form-group">
                <label>2. Social Difficulties (dealing with peers or adults)</label>
                <input type="text" name="dev_flags_social" value="{{ old('dev_flags_social', $student->dev_flags_social) }}" class="form-control">
            </div>

            <div class="form-group">
                <label>3. Emotional Outbursts (tantrums / behavioral controls)</label>
                <input type="text" name="dev_flags_emotional" value="{{ old('dev_flags_emotional', $student->dev_flags_emotional) }}" class="form-control">
            </div>

            <div class="form-group">
                <label>4. Cognitive / Mental Difficulties (mathematics, spelling, reading)</label>
                <input type="text" name="dev_flags_cognitive" value="{{ old('dev_flags_cognitive', $student->dev_flags_cognitive) }}" class="form-control">
            </div>

            <div class="form-group">
                <label>5. Verbal / Speech Expression limitations</label>
                <input type="text" name="dev_flags_speech" value="{{ old('dev_flags_speech', $student->dev_flags_speech) }}" class="form-control">
            </div>
        </div>

        {{-- Tab 5: Document checklists --}}
        <div class="tab-pane" id="tab-checklist">
            <h4 class="sub-section-title">Grade-Specific Document Requirements Check</h4>
            <p style="color: var(--gray-500); font-size: 0.85rem; margin-bottom: var(--space-md);">
                Dynamic checklists will activate based on the student's selected grade level.
            </p>

            <div style="background: var(--off-white); border-radius: var(--radius-md); border: 1px solid var(--gray-200); padding: var(--space-md);">
                
                {{-- Global Core Items --}}
                <div class="checklist-row">
                    <div>
                        <strong>Interview with School Head</strong>
                        <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Primary screening interview results.</p>
                    </div>
                    <select name="document_checklist[interview]" class="form-control">
                        <option value="no" {{ old('document_checklist.interview', $student->document_checklist['interview'] ?? 'no') == 'no' ? 'selected' : '' }}>Not Received</option>
                        <option value="yes" {{ old('document_checklist.interview', $student->document_checklist['interview'] ?? 'yes') == 'yes' ? 'selected' : '' }}>Completed / Received</option>
                    </select>
                </div>

                <div class="checklist-row">
                    <div>
                        <strong>Original PSA Birth Certificate</strong>
                        <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">PSA certified birth copy registry.</p>
                    </div>
                    <select name="document_checklist[psa]" class="form-control">
                        <option value="no" {{ old('document_checklist.psa', $student->document_checklist['psa'] ?? 'no') == 'no' ? 'selected' : '' }}>Not Received</option>
                        <option value="yes" {{ old('document_checklist.psa', $student->document_checklist['psa'] ?? 'no') == 'yes' ? 'selected' : '' }}>Received</option>
                        <option value="to_follow" {{ old('document_checklist.psa', $student->document_checklist['psa'] ?? 'no') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                    </select>
                </div>

                <div class="checklist-row">
                    <div>
                        <strong>Two 2x2 Photos (White Background)</strong>
                        <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">ID profile headshots.</p>
                    </div>
                    <select name="document_checklist[photos]" class="form-control">
                        <option value="no" {{ old('document_checklist.photos', $student->document_checklist['photos'] ?? 'no') == 'no' ? 'selected' : '' }}>Not Received</option>
                        <option value="yes" {{ old('document_checklist.photos', $student->document_checklist['photos'] ?? 'no') == 'yes' ? 'selected' : '' }}>Received</option>
                        <option value="to_follow" {{ old('document_checklist.photos', $student->document_checklist['photos'] ?? 'no') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                    </select>
                </div>

                {{-- Kindergarten Only Checklists --}}
                <div id="check-kinder-block" style="display:none;">
                    <!-- Kindergarten is blocked entirely by above 3 requirements -->
                </div>

                {{-- Grade 1 Specific Checklists --}}
                <div id="check-grade1-block" style="display:none;">
                    <div class="checklist-row">
                        <div>
                            <strong>Kindergarten Progress Report Card (SF9)</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Kindergarten final grades block.</p>
                        </div>
                        <select name="document_checklist[sf9_kinder]" class="form-control">
                            <option value="no" {{ old('document_checklist.sf9_kinder', $student->document_checklist['sf9_kinder'] ?? 'no') == 'no' ? 'selected' : '' }}>Not Received</option>
                            <option value="yes" {{ old('document_checklist.sf9_kinder', $student->document_checklist['sf9_kinder'] ?? 'no') == 'yes' ? 'selected' : '' }}>Received</option>
                            <option value="to_follow" {{ old('document_checklist.sf9_kinder', $student->document_checklist['sf9_kinder'] ?? 'no') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                        </select>
                    </div>
                    
                    <div class="checklist-row">
                        <div>
                            <strong>ECCD Checklist</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Early Childhood Care and Development metrics.</p>
                        </div>
                        <select name="document_checklist[eccd]" class="form-control">
                            <option value="no" {{ old('document_checklist.eccd', $student->document_checklist['eccd'] ?? 'no') == 'no' ? 'selected' : '' }}>Not Received</option>
                            <option value="yes" {{ old('document_checklist.eccd', $student->document_checklist['eccd'] ?? 'no') == 'yes' ? 'selected' : '' }}>Received</option>
                            <option value="to_follow" {{ old('document_checklist.eccd', $student->document_checklist['eccd'] ?? 'no') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                        </select>
                    </div>

                    <div class="checklist-row">
                        <div>
                            <strong>Kindergarten Certificate of Completion</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Moving up certification.</p>
                        </div>
                        <select name="document_checklist[kinder_certificate]" class="form-control">
                            <option value="no" {{ old('document_checklist.kinder_certificate', $student->document_checklist['kinder_certificate'] ?? 'no') == 'no' ? 'selected' : '' }}>Not Received</option>
                            <option value="yes" {{ old('document_checklist.kinder_certificate', $student->document_checklist['kinder_certificate'] ?? 'no') == 'yes' ? 'selected' : '' }}>Received</option>
                            <option value="to_follow" {{ old('document_checklist.kinder_certificate', $student->document_checklist['kinder_certificate'] ?? 'no') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                        </select>
                    </div>

                    <div class="checklist-row">
                        <div>
                            <strong>Learner Permanent Record (SF10-ES) / Form 137</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Permanent elementary records tracker.</p>
                        </div>
                        <select name="document_checklist[sf10_es]" class="form-control">
                            <option value="no" {{ old('document_checklist.sf10_es', $student->document_checklist['sf10_es'] ?? 'no') == 'no' ? 'selected' : '' }}>Not Received</option>
                            <option value="yes" {{ old('document_checklist.sf10_es', $student->document_checklist['sf10_es'] ?? 'no') == 'yes' ? 'selected' : '' }}>Received</option>
                            <option value="to_follow" {{ old('document_checklist.sf10_es', $student->document_checklist['sf10_es'] ?? 'to_follow') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                        </select>
                    </div>
                </div>

                {{-- Transferee (Grade 2 to 6) Specific Checklists --}}
                <div id="check-transferee-block" style="display:none;">
                    <div class="checklist-row">
                        <div>
                            <strong>Original Report Card / Progress Report Card (SF9)</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Previous school year end report.</p>
                        </div>
                        <select name="document_checklist[sf9_transferee]" class="form-control">
                            <option value="no" {{ old('document_checklist.sf9_transferee', $student->document_checklist['sf9_transferee'] ?? 'no') == 'no' ? 'selected' : '' }}>Not Received</option>
                            <option value="yes" {{ old('document_checklist.sf9_transferee', $student->document_checklist['sf9_transferee'] ?? 'no') == 'yes' ? 'selected' : '' }}>Received</option>
                            <option value="to_follow" {{ old('document_checklist.sf9_transferee', $student->document_checklist['sf9_transferee'] ?? 'no') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                        </select>
                    </div>

                    <div class="checklist-row">
                        <div>
                            <strong>Transcript of Records (SF10)</strong>
                            <p style="margin: 3px 0 0 0; font-size: 0.75rem; color: var(--gray-500);">Student permanent progress card.</p>
                        </div>
                        <select name="document_checklist[sf10_transferee]" class="form-control">
                            <option value="no" {{ old('document_checklist.sf10_transferee', $student->document_checklist['sf10_transferee'] ?? 'no') == 'no' ? 'selected' : '' }}>Not Received</option>
                            <option value="yes" {{ old('document_checklist.sf10_transferee', $student->document_checklist['sf10_transferee'] ?? 'no') == 'yes' ? 'selected' : '' }}>Received</option>
                            <option value="to_follow" {{ old('document_checklist.sf10_transferee', $student->document_checklist['sf10_transferee'] ?? 'to_follow') == 'to_follow' ? 'selected' : '' }}>To Follow</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer actions --}}
        <div style="margin-top: var(--space-xl); padding-top: var(--space-lg); border-top: 1px solid var(--gray-200); display: flex; align-items: center; justify-content: flex-end; gap: var(--space-md);">
            <a href="{{ route('admin.students.show', $student) }}" style="text-decoration: none; color: var(--gray-600); font-weight: 600;">Cancel</a>
            <button type="submit" class="btn btn-navy" style="padding: 12px 36px; font-weight: 700; font-size: 1rem; border-radius: var(--radius-md); box-shadow: 0 4px 6px rgba(0, 31, 63, 0.2);">Update Profile</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Tab Navigation System
    const tabs = document.querySelectorAll('.tab-link');
    const panes = document.querySelectorAll('.tab-pane');

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active classes
            tabs.forEach(t => t.classList.remove('active'));
            panes.forEach(p => p.classList.remove('active'));

            // Add active class
            this.classList.add('active');
            const targetPane = document.getElementById(`tab-${this.dataset.tab}`);
            if (targetPane) targetPane.classList.add('active');
        });
    });

    // 2. Profile Photo Preview
    const fileInput = document.getElementById('profile_pic');
    const preview = document.getElementById('photo-preview');
    if (fileInput && preview) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
                }
                reader.readAsDataURL(file);
            }
        });
    }

    // 3. Auto-calculate Age on Birthdate Entry
    const dobInput = document.getElementById('dob_input');
    const ageInput = document.getElementById('age_input');
    if (dobInput && ageInput) {
        dobInput.addEventListener('change', function() {
            const birthdate = new Date(this.value);
            if (birthdate) {
                const today = new Date();
                let age = today.getFullYear() - birthdate.getFullYear();
                const m = today.getMonth() - birthdate.getMonth();
                if (m < 0 || (m === 0 && today.getDate() < birthdate.getDate())) {
                    age--;
                }
                ageInput.value = age >= 0 ? age : '';
            }
        });
    }

    // 4. Dynamic Level-Based Document checklist filters
    const gradeLevelSelect = document.getElementById('grade_level');
    const kinderBlock = document.getElementById('check-kinder-block');
    const grade1Block = document.getElementById('check-grade1-block');
    const transfereeBlock = document.getElementById('check-transferee-block');

    function toggleDocumentChecklist() {
        const val = gradeLevelSelect.value;
        
        // Hide all custom blocks
        if (kinderBlock) kinderBlock.style.display = 'none';
        if (grade1Block) grade1Block.style.display = 'none';
        if (transfereeBlock) transfereeBlock.style.display = 'none';

        if (val === 'Kindergarten') {
            if (kinderBlock) kinderBlock.style.display = 'block';
        } else if (val === 'Grade 1') {
            if (grade1Block) grade1Block.style.display = 'block';
        } else if (val && val !== 'Kindergarten' && val !== 'Grade 1') {
            // Grades 2 to 6 transferees
            if (transfereeBlock) transfereeBlock.style.display = 'block';
        }
    }

    if (gradeLevelSelect) {
        gradeLevelSelect.addEventListener('change', toggleDocumentChecklist);
        toggleDocumentChecklist(); // Initialize
    }

    // Multi-Discount Selection & Live Validation Logic
    const discountInput = document.getElementById('discount_code_input');
    const btnValidateCode = document.getElementById('btn-validate-code');
    const previewBox = document.getElementById('discount-code-preview');
    const btnBrowseDiscounts = document.getElementById('btn-browse-discounts');
    const selectedDiscountsContainer = document.getElementById('selected_discounts_container');
    const modalSearchInput = document.getElementById('modal-discount-search');
    const btnApplyModalDiscounts = document.getElementById('btn-apply-modal-discounts');
    const modalSelectedCountBadge = document.getElementById('modal-selected-count-badge');

    let selectedDiscountsMap = new Map(); // Key: UPPERCASE code, Value: discount object
    let modalAvailableDiscounts = [];

    function renderDiscountChips() {
        if (!selectedDiscountsContainer) return;
        selectedDiscountsContainer.innerHTML = '';

        if (selectedDiscountsMap.size === 0) {
            selectedDiscountsContainer.style.display = 'none';
            return;
        }

        selectedDiscountsContainer.style.display = 'flex';
        selectedDiscountsMap.forEach((d, code) => {
            const chip = document.createElement('span');
            chip.style.cssText = 'display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; background: #e0e7ff; border: 1.5px solid #c7d2fe; font-size: 0.78rem; font-weight: 700; color: #1e3a8a; box-shadow: 0 1px 3px rgba(7,9,90,0.06);';
            chip.innerHTML = `
                <span style="display: flex; align-items: center; gap: 4px;">
                    <i data-lucide="tag" style="width: 12px; height: 12px; color: #07095a;"></i>
                    <strong style="color: #07095a;">${d.name || code}</strong>
                </span>
                <span style="background: #07095a; color: #ffde1b; padding: 1px 6px; border-radius: 4px; font-size: 0.68rem; font-family: monospace; font-weight: 800;">${code}</span>
                <span style="color: #047857; font-size: 0.74rem;">${d.val_label || ''}</span>
                <button type="button" class="remove-discount-chip-btn" data-code="${code}" style="background: none; border: none; cursor: pointer; font-weight: 900; color: #ef4444; font-size: 1.05rem; line-height: 1; padding: 0 0 0 2px; margin-left: 2px;" title="Remove discount">&times;</button>
            `;
            selectedDiscountsContainer.appendChild(chip);
        });

        selectedDiscountsContainer.querySelectorAll('.remove-discount-chip-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const codeToRemove = this.getAttribute('data-code');
                if (codeToRemove) {
                    selectedDiscountsMap.delete(codeToRemove.toUpperCase());
                    syncInputFromMap();
                    renderDiscountChips();
                    checkDiscountCode();
                }
            });
        });

        if (window.lucide) lucide.createIcons();
    }

    function syncInputFromMap() {
        if (!discountInput) return;
        const codes = Array.from(selectedDiscountsMap.keys());
        discountInput.value = codes.join(', ');
    }

    function updateModalFooterState() {
        const count = selectedDiscountsMap.size;
        if (modalSelectedCountBadge) {
            modalSelectedCountBadge.textContent = count === 1 ? '1 policy selected' : `${count} policies selected`;
        }
        if (btnApplyModalDiscounts) {
            btnApplyModalDiscounts.textContent = count > 0 ? `Apply Selected (${count})` : 'Apply Policies';
        }
    }

    function checkDiscountCode() {
        if (!discountInput) return;
        const raw = discountInput.value.trim();
        if (!raw) {
            selectedDiscountsMap.clear();
            renderDiscountChips();
            previewBox.style.display = 'none';
            previewBox.innerHTML = '';
            return;
        }

        previewBox.style.display = 'block';
        previewBox.style.background = '#f1f5f9';
        previewBox.style.color = '#475569';
        previewBox.style.border = '1px solid #cbd5e1';
        previewBox.innerHTML = '<span style="display:inline-flex; align-items:center; gap:6px;">Validating discount selection...</span>';

        fetch('{{ route("admin.discounts.validate-code") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                code: raw,
                grade_level: gradeLevelSelect ? gradeLevelSelect.value : null
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.valid || data.has_discounts) {
                selectedDiscountsMap.clear();
                if (Array.isArray(data.discounts)) {
                    data.discounts.forEach(d => {
                        selectedDiscountsMap.set(d.code.toUpperCase(), d);
                    });
                }
                renderDiscountChips();

                let html = `<div style="font-weight: 800; margin-bottom: 3px;">✓ ${data.summary || 'Valid Discount Selection'}</div>`;
                if (Array.isArray(data.discounts) && data.discounts.length > 0) {
                    html += '<ul style="margin: 0; padding-left: 18px; font-size: 0.78rem; line-height: 1.4;">';
                    data.discounts.forEach(d => {
                        html += `<li><strong>${d.name}</strong> (${d.code}): ${d.val_label}</li>`;
                    });
                    html += '</ul>';
                }

                if (Array.isArray(data.invalid_codes) && data.invalid_codes.length > 0) {
                    html += `<div style="color: #b91c1c; font-size: 0.76rem; margin-top: 4px;">⚠️ Unknown/Inactive code(s): ${data.invalid_codes.join(', ')}</div>`;
                }

                previewBox.style.background = '#dcfce7';
                previewBox.style.color = '#166534';
                previewBox.style.border = '1.5px solid #86efac';
                previewBox.innerHTML = html;
            } else {
                previewBox.style.background = '#fee2e2';
                previewBox.style.color = '#991b1b';
                previewBox.style.border = '1px solid #fecaca';
                previewBox.innerHTML = `<strong>✕</strong> ${data.message || 'Invalid discount code selection.'}`;
            }
        })
        .catch(err => {
            previewBox.style.background = '#fee2e2';
            previewBox.style.color = '#991b1b';
            previewBox.innerHTML = 'Error validating discount code(s).';
        });
    }

    if (btnValidateCode) {
        btnValidateCode.addEventListener('click', checkDiscountCode);
    }
    if (discountInput) {
        discountInput.addEventListener('blur', function() {
            if (discountInput.value.trim()) checkDiscountCode();
        });
        discountInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                checkDiscountCode();
            }
        });
        if (discountInput.value.trim()) {
            checkDiscountCode();
        }
    }

    if (btnBrowseDiscounts) {
        btnBrowseDiscounts.addEventListener('click', function() {
            const modal = document.getElementById('browseDiscountsModal');
            if (modal) {
                modal.style.display = 'flex';
                updateModalFooterState();
                loadAvailableDiscounts();
            }
        });
    }

    function renderModalDiscounts(filterQuery = '') {
        const listContainer = document.getElementById('modal-discount-list');
        if (!listContainer) return;

        const q = (filterQuery || '').toLowerCase().trim();
        const filtered = modalAvailableDiscounts.filter(d => {
            if (!q) return true;
            return d.name.toLowerCase().includes(q)
                || d.code.toLowerCase().includes(q)
                || (d.applies_to_category && d.applies_to_category.toLowerCase().includes(q));
        });

        if (filtered.length === 0) {
            listContainer.innerHTML = '<div style="text-align: center; padding: 24px; color: #94a3b8; font-size: 0.88rem;">No matching discount policies found.</div>';
            return;
        }

        let html = '<div style="display: flex; flex-direction: column; gap: 10px;">';
        filtered.forEach(d => {
            const codeUpper = d.code.toUpperCase();
            const isSelected = selectedDiscountsMap.has(codeUpper);

            const cardStyle = isSelected
                ? 'border: 2px solid #07095a; background: #f0f7ff; box-shadow: 0 4px 12px rgba(7,9,90,0.08);'
                : 'border: 1.5px solid #e2e8f0; background: #ffffff;';

            const btnText = isSelected ? '✓ SELECTED' : 'SELECT';
            const btnStyle = isSelected
                ? 'background: #07095a; color: #ffde1b; border: none; font-weight: 800; font-size: 0.78rem; padding: 7px 18px; border-radius: 999px; letter-spacing: 0.04em;'
                : 'background: #ffde1b; color: #07095a; border: 1.5px solid #f59e0b; font-weight: 800; font-size: 0.78rem; padding: 7px 18px; border-radius: 999px; letter-spacing: 0.04em;';

            html += `
                <div class="modal-discount-card-item" data-code="${d.code}" style="display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; border-radius: 12px; cursor: pointer; transition: all 0.2s ease; ${cardStyle}">
                    <div style="flex: 1; padding-right: 12px;">
                        <div style="font-weight: 800; color: #07095a; font-size: 0.95rem; line-height: 1.25;">
                            ${d.name}
                        </div>
                        <div style="font-size: 0.78rem; color: #64748b; margin-top: 4px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <span style="font-family: monospace; font-weight: 800; color: #1e3a8a; background: #e0e7ff; padding: 2px 7px; border-radius: 5px; font-size: 0.74rem;">
                                ${d.code}
                            </span>
                            <span>•</span>
                            <span style="font-weight: 600; color: #334155;">${d.val_label}</span>
                        </div>
                    </div>
                    <button type="button" class="btn-toggle-modal-discount" data-code="${d.code}" style="${btnStyle}">
                        ${btnText}
                    </button>
                </div>
            `;
        });
        html += '</div>';
        listContainer.innerHTML = html;

        listContainer.querySelectorAll('.modal-discount-card-item').forEach(card => {
            card.addEventListener('click', function(e) {
                const code = this.getAttribute('data-code');
                const discountObj = modalAvailableDiscounts.find(d => d.code.toUpperCase() === code.toUpperCase());
                if (!discountObj) return;

                const codeUpper = code.toUpperCase();
                if (selectedDiscountsMap.has(codeUpper)) {
                    selectedDiscountsMap.delete(codeUpper);
                } else {
                    selectedDiscountsMap.set(codeUpper, discountObj);
                }

                updateModalFooterState();
                renderModalDiscounts(modalSearchInput ? modalSearchInput.value : '');
            });
        });
    }

    function loadAvailableDiscounts() {
        const listContainer = document.getElementById('modal-discount-list');
        if (!listContainer) return;
        listContainer.innerHTML = '<div style="text-align: center; padding: 24px; color: #64748b; font-size: 0.88rem;">Loading active policies...</div>';

        const grade = gradeLevelSelect ? gradeLevelSelect.value : '';
        fetch(`{{ route("admin.discounts.available-policies") }}?grade_level=${encodeURIComponent(grade)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.discounts && data.discounts.length > 0) {
                modalAvailableDiscounts = data.discounts;
                renderModalDiscounts(modalSearchInput ? modalSearchInput.value : '');
                updateModalFooterState();
            } else {
                listContainer.innerHTML = '<div style="text-align: center; padding: 24px; color: #94a3b8;">No active discount policies found for this grade level.</div>';
            }
        })
        .catch(err => {
            listContainer.innerHTML = '<div style="text-align: center; padding: 24px; color: #dc2626;">Failed to load discounts.</div>';
        });
    }

    if (modalSearchInput) {
        modalSearchInput.addEventListener('input', function() {
            renderModalDiscounts(this.value);
        });
    }

    if (btnApplyModalDiscounts) {
        btnApplyModalDiscounts.addEventListener('click', function() {
            syncInputFromMap();
            renderDiscountChips();
            checkDiscountCode();
            const modal = document.getElementById('browseDiscountsModal');
            if (modal) modal.style.display = 'none';
        });
    }
});
</script>

{{-- Browse Available Discount Policies Modal --}}
<div id="browseDiscountsModal" style="display: none; position: fixed; inset: 0; background: rgba(7, 9, 90, 0.65); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 16px; width: 100%; max-width: 560px; max-height: 85vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.25);">
        <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 9px; background: #e0e7ff; color: #1e3a8a; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="tag" style="width: 18px; height: 18px;"></i>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a;">Available Discount Policies</h3>
                    <p style="margin: 2px 0 0 0; font-size: 0.75rem; color: #64748b;">Select one or more discount policies to apply to this learner.</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('browseDiscountsModal').style.display='none';" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: #94a3b8; line-height: 1;">&times;</button>
        </div>

        {{-- Search filter within modal --}}
        <div style="padding: 10px 20px; background: #ffffff; border-bottom: 1px solid #f1f5f9;">
            <input type="text" id="modal-discount-search" placeholder="Filter policies (e.g. Sibling, OSF, Pastor)..." style="width: 100%; padding: 7px 12px; font-size: 0.82rem; border: 1.5px solid #cbd5e1; border-radius: 7px; outline: none; box-sizing: border-box;">
        </div>

        <div id="modal-discount-list" style="padding: 16px 20px; overflow-y: auto; flex: 1;">
            {{-- Loaded via AJAX --}}
        </div>

        <div style="padding: 12px 20px; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: space-between; align-items: center;">
            <span id="modal-selected-count-badge" style="font-size: 0.82rem; font-weight: 800; color: #07095a;">
                0 policies selected
            </span>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="document.getElementById('browseDiscountsModal').style.display='none';" class="btn btn-outline btn-sm" style="font-weight: 700; border-radius: 8px; padding: 7px 16px;">Close</button>
                <button type="button" id="btn-apply-modal-discounts" class="btn btn-gold btn-sm" style="font-weight: 800; border-radius: 8px; padding: 7px 18px;">
                    Apply Selected Policies
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
