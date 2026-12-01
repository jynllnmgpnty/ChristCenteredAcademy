@extends('layouts.dashboard')

@section('title', 'Edit Parent Record - Admin')
@section('page_title', 'Update Parent Record')

@section('content')
<style>
    .parent-form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }
    @media (max-width: 640px) {
        .parent-form-grid {
            grid-template-columns: 1fr;
        }
        .student-link-row {
            grid-template-columns: 1fr !important;
            border: 1px solid #e2e8f0;
            padding: 12px;
            border-radius: 12px;
            background: #f8fafc;
        }
    }

    /* ─── Searchable Student Select Component ─── */
    .cca-search-select {
        position: relative;
        width: 100%;
        font-family: inherit;
    }
    .cca-search-select.is-open {
        z-index: 1050;
    }
    .cca-search-select-trigger {
        width: 100%;
        min-height: 44px;
        padding: 10px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        font-size: 0.88rem;
        box-sizing: border-box;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        user-select: none;
    }
    .cca-search-select-trigger:focus,
    .cca-search-select.is-open .cca-search-select-trigger {
        border-color: #07095a;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.12);
        outline: none;
    }
    .cca-search-select-label {
        display: flex;
        align-items: center;
        gap: 8px;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
        flex: 1;
    }
    .cca-search-select-label .student-name {
        font-weight: 700;
        color: #07095a;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cca-search-select-label .student-grade {
        font-size: 0.72rem;
        font-weight: 800;
        background: #f1f5f9;
        color: #475569;
        padding: 2px 8px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .cca-search-select-label .placeholder-text {
        color: #94a3b8;
        font-weight: 500;
    }
    .cca-search-select-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .cca-search-select-clear {
        display: none;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #f1f5f9;
        color: #64748b;
        font-size: 13px;
        line-height: 18px;
        text-align: center;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cca-search-select-clear:hover {
        background: #e2e8f0;
        color: #cf0707;
    }
    .cca-search-select.has-value .cca-search-select-clear {
        display: block;
    }
    .cca-search-select-chevron {
        width: 15px;
        height: 15px;
        color: #64748b;
        transition: transform 0.2s ease;
    }
    .cca-search-select.is-open .cca-search-select-chevron {
        transform: rotate(180deg);
        color: #07095a;
    }
    .cca-search-select-dropdown {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 12px 32px rgba(7, 9, 90, 0.18);
        z-index: 1100;
        overflow: hidden;
        display: none;
        flex-direction: column;
        animation: ccaSelectFadeIn 0.15s ease-out;
    }
    @keyframes ccaSelectFadeIn {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .cca-search-select.is-open .cca-search-select-dropdown {
        display: flex;
    }
    .cca-search-select-searchbox {
        position: relative;
        padding: 8px 10px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .cca-search-select-searchbox svg {
        position: absolute;
        left: 20px;
        top: 50%;
        transform: translateY(-50%);
        width: 15px;
        height: 15px;
        color: #94a3b8;
        pointer-events: none;
    }
    .cca-search-select-input {
        width: 100%;
        padding: 8px 12px 8px 32px;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.85rem;
        outline: none;
        box-sizing: border-box;
        background: #ffffff;
        transition: border-color 0.15s ease;
    }
    .cca-search-select-input:focus {
        border-color: #07095a;
    }
    .cca-search-select-options {
        max-height: 220px;
        overflow-y: auto;
        padding: 6px;
        overscroll-behavior: contain;
    }
    .cca-search-select-option {
        padding: 9px 12px;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 0.87rem;
        transition: background 0.12s ease;
    }
    .cca-search-select-option:hover,
    .cca-search-select-option.is-highlighted {
        background: #f1f5f9;
        color: #07095a;
    }
    .cca-search-select-option.is-selected {
        background: #eff6ff;
        color: #1e40af;
        font-weight: 700;
    }
    .cca-search-select-option .opt-badge {
        font-size: 0.72rem;
        font-weight: 800;
        background: rgba(7, 9, 90, 0.08);
        color: #07095a;
        padding: 2px 8px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .cca-search-select-option.is-selected .opt-badge {
        background: #dbeafe;
        color: #1e40af;
    }
    .cca-search-select-empty {
        padding: 20px 14px;
        text-align: center;
        color: #94a3b8;
        font-size: 0.85rem;
        font-style: italic;
    }
</style>

<div style="margin-bottom: 16px;">
    <a href="{{ route('admin.registration.index', ['tab' => 'parents']) }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
        <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> Back to Parent Directory
    </a>
</div>

<div class="card" style="max-width: 840px; margin: 0 auto; padding: 32px; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);">
    <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid #e2e8f0;">
        <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #07095a, #143a91); color: #ffde1b; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(7, 9, 90, 0.15);">
            <i data-lucide="user-cog" style="width: 24px; height: 24px;"></i>
        </div>
        <div>
            <h2 style="margin: 0; color: #07095a; font-size: 1.35rem; font-weight: 800;">Edit Parent / Guardian Record</h2>
            <p style="margin: 4px 0 0; font-size: 0.86rem; color: #64748b;">Updating personal details and linked children for <strong style="color: #07095a;">{{ $parent->full_name }}</strong>.</p>
        </div>
    </div>

    <form action="{{ route('admin.parents.update', $parent->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div style="display: flex; flex-direction: column; gap: 18px;">
            <div class="parent-form-grid">
                <div>
                    <label for="first_name" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">First Name <span style="color: #cf0707;">*</span></label>
                    <input type="text" name="first_name" id="first_name" required value="{{ old('first_name', $parent->first_name) }}" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
                </div>
                <div>
                    <label for="last_name" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Last Name <span style="color: #cf0707;">*</span></label>
                    <input type="text" name="last_name" id="last_name" required value="{{ old('last_name', $parent->last_name) }}" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
                </div>
            </div>

            <div class="parent-form-grid">
                <div>
                    <label for="email" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Email Address</label>
                    <input type="email" name="email" id="email" value="{{ old('email', $parent->email) }}" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
                </div>
                <div>
                    <label for="phone" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Mobile Number</label>
                    <input type="tel" name="phone" id="phone" inputmode="tel" autocomplete="tel" value="{{ old('phone', $parent->phone) }}" placeholder="09XX-XXX-XXXX" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
                </div>
            </div>

            <div>
                <label for="occupation" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Occupation / Employment</label>
                <input type="text" name="occupation" id="occupation" value="{{ old('occupation', $parent->occupation) }}" placeholder="e.g. Civil Engineer, Accountant" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box;">
            </div>

            <div>
                <label for="address" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 0.86rem;">Residential Address</label>
                <textarea name="address" id="address" rows="3" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; box-sizing: border-box; resize: vertical;">{{ old('address', $parent->address) }}</textarea>
            </div>

            <div style="border-top: 1px solid #f1f5f9; padding-top: 20px; margin-top: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="link" style="width: 18px; height: 18px; color: #143a91;"></i> Link Learner Profiles
                    </h3>
                </div>
                <p style="margin: 0 0 16px; font-size: 0.85rem; color: #64748b;">Specify which students this parent or guardian oversees.</p>

                <div id="student-links-container" style="display: flex; flex-direction: column; gap: 10px;">
                    @if($parent->students->count() > 0)
                        @foreach($parent->students as $linkedStudent)
                        <div class="student-link-row" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 12px; align-items: center;">
                            <div>
                                <select name="student_ids[{{$linkedStudent->id}}]" class="searchable-student-select" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; box-sizing: border-box;">
                                    <option value="">-- Select Student --</option>
                                    @foreach($students as $student)
                                        <option value="{{ $student->id }}" data-name="{{ $student->full_name }}" data-grade="{{ $student->grade_level }}" {{ $student->id == $linkedStudent->id ? 'selected' : '' }}>
                                            {{ $student->full_name }} ({{ $student->grade_level }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <select name="relationships[{{$linkedStudent->id}}]" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; box-sizing: border-box;">
                                    @php $rel = $linkedStudent->pivot->relationship ?? 'Guardian'; @endphp
                                    <option value="Mother" {{ $rel == 'Mother' ? 'selected' : '' }}>Mother</option>
                                    <option value="Father" {{ $rel == 'Father' ? 'selected' : '' }}>Father</option>
                                    <option value="Guardian" {{ $rel == 'Guardian' ? 'selected' : '' }}>Guardian</option>
                                    <option value="Other" {{ (!in_array($rel, ['Mother', 'Father', 'Guardian'])) ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>
                            <button type="button" class="btn btn-outline btn-remove-row" style="padding: 10px; color: #cf0707; border-color: #fca5a5; border-radius: 8px;" title="Remove row">
                                <i data-lucide="trash-2" style="width: 16px; height: 16px;"></i>
                            </button>
                        </div>
                        @endforeach
                    @else
                        <!-- Initial row if none linked -->
                        <div class="student-link-row" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 12px; align-items: center;">
                            <div>
                                <select name="student_ids[new_0]" class="searchable-student-select" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; box-sizing: border-box;">
                                    <option value="">-- Select Student --</option>
                                    @foreach($students as $student)
                                        <option value="{{ $student->id }}" data-name="{{ $student->full_name }}" data-grade="{{ $student->grade_level }}">{{ $student->full_name }} ({{ $student->grade_level }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <select name="relationships[new_0]" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; box-sizing: border-box;">
                                    <option value="Mother">Mother</option>
                                    <option value="Father">Father</option>
                                    <option value="Guardian">Guardian</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <button type="button" class="btn btn-outline btn-remove-row" style="padding: 10px; color: #cf0707; border-color: #fca5a5; border-radius: 8px;" title="Remove row">
                                <i data-lucide="trash-2" style="width: 16px; height: 16px;"></i>
                            </button>
                        </div>
                    @endif
                </div>

                <button type="button" id="btn-add-student" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; margin-top: 14px; font-weight: 700;">
                    <i data-lucide="plus" style="width: 15px; height: 15px;"></i> Add Another Student
                </button>
            </div>
        </div>
        
        <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; margin-top: 28px; padding-top: 20px; border-top: 1px solid #f1f5f9;">
            <a href="{{ route('admin.registration.index', ['tab' => 'parents']) }}" class="btn btn-outline btn-sm" style="padding: 10px 18px;">Cancel</a>
            <button type="submit" class="btn btn-gold btn-sm" style="padding: 10px 24px; font-weight: 800; box-shadow: 0 4px 14px rgba(255, 222, 27, 0.3);">
                Save Changes
            </button>
        </div>
    </form>
</div>

<!-- Template for new rows -->
<template id="student-row-template">
    <div class="student-link-row" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 12px; align-items: center;">
        <div>
            <select name="student_ids[]" class="searchable-student-select" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; box-sizing: border-box;">
                <option value="">-- Select Student --</option>
                @foreach($students as $student)
                    <option value="{{ $student->id }}" data-name="{{ $student->full_name }}" data-grade="{{ $student->grade_level }}">{{ $student->full_name }} ({{ $student->grade_level }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <select name="relationships[]" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; box-sizing: border-box;">
                <option value="Mother">Mother</option>
                <option value="Father">Father</option>
                <option value="Guardian">Guardian</option>
                <option value="Other">Other</option>
            </select>
        </div>
        <button type="button" class="btn btn-outline btn-remove-row" style="padding: 10px; color: #cf0707; border-color: #fca5a5; border-radius: 8px;" title="Remove row">
            <i data-lucide="trash-2" style="width: 16px; height: 16px;"></i>
        </button>
    </div>
</template>

<script>
function initSearchableSelect(nativeSelect) {
    if (!nativeSelect || nativeSelect.dataset.ccaSearchInitialized === 'true') {
        return;
    }
    nativeSelect.dataset.ccaSearchInitialized = 'true';

    // Hide native select visually
    nativeSelect.style.position = 'absolute';
    nativeSelect.style.opacity = '0';
    nativeSelect.style.pointerEvents = 'none';
    nativeSelect.style.width = '1px';
    nativeSelect.style.height = '1px';
    nativeSelect.tabIndex = -1;

    // Create wrapper
    const wrapper = document.createElement('div');
    wrapper.className = 'cca-search-select';

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'cca-search-select-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');

    const label = document.createElement('span');
    label.className = 'cca-search-select-label';

    const actions = document.createElement('span');
    actions.className = 'cca-search-select-actions';

    const clearBtn = document.createElement('span');
    clearBtn.className = 'cca-search-select-clear';
    clearBtn.innerHTML = '&times;';
    clearBtn.title = 'Clear selection';
    clearBtn.setAttribute('role', 'button');

    const chevron = document.createElement('span');
    chevron.className = 'cca-search-select-chevron';
    chevron.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:14px;height:14px;display:block;"><polyline points="6 9 12 15 18 9"></polyline></svg>`;

    actions.appendChild(clearBtn);
    actions.appendChild(chevron);
    trigger.appendChild(label);
    trigger.appendChild(actions);

    const dropdown = document.createElement('div');
    dropdown.className = 'cca-search-select-dropdown';

    const searchBox = document.createElement('div');
    searchBox.className = 'cca-search-select-searchbox';
    searchBox.innerHTML = `
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        <input type="text" class="cca-search-select-input" placeholder="Search student name or grade..." autocomplete="off">
    `;

    const searchInput = searchBox.querySelector('.cca-search-select-input');

    const optionsContainer = document.createElement('div');
    optionsContainer.className = 'cca-search-select-options';
    optionsContainer.setAttribute('role', 'listbox');

    const emptyState = document.createElement('div');
    emptyState.className = 'cca-search-select-empty';
    emptyState.textContent = 'No matching students found';
    emptyState.style.display = 'none';

    dropdown.appendChild(searchBox);
    dropdown.appendChild(optionsContainer);
    dropdown.appendChild(emptyState);

    wrapper.appendChild(trigger);
    wrapper.appendChild(dropdown);

    nativeSelect.parentNode.insertBefore(wrapper, nativeSelect.nextSibling);

    let items = [];
    function buildOptions() {
        items = [];
        optionsContainer.innerHTML = '';
        Array.from(nativeSelect.options).forEach(opt => {
            if (!opt.value) return;
            const name = opt.dataset.name || opt.text.replace(/\s*\([^)]*\)\s*$/, '').trim();
            const grade = opt.dataset.grade || (opt.text.match(/\(([^)]+)\)/) ? opt.text.match(/\(([^)]+)\)/)[1] : '');

            const optEl = document.createElement('div');
            optEl.className = 'cca-search-select-option';
            optEl.dataset.value = opt.value;
            optEl.setAttribute('role', 'option');

            const nameSpan = document.createElement('span');
            nameSpan.className = 'opt-name';
            nameSpan.textContent = name;
            optEl.appendChild(nameSpan);

            if (grade) {
                const badge = document.createElement('span');
                badge.className = 'opt-badge';
                badge.textContent = grade;
                optEl.appendChild(badge);
            }

            optionsContainer.appendChild(optEl);
            items.push({
                element: optEl,
                value: opt.value,
                nameLower: name.toLowerCase(),
                gradeLower: grade.toLowerCase()
            });
        });
    }

    buildOptions();

    function escapeHtml(str) {
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function updateDisplay() {
        const val = nativeSelect.value;
        const selectedOpt = Array.from(nativeSelect.options).find(o => o.value == val);
        if (val && selectedOpt) {
            const name = selectedOpt.dataset.name || selectedOpt.text.replace(/\s*\([^)]*\)\s*$/, '').trim();
            const grade = selectedOpt.dataset.grade || (selectedOpt.text.match(/\(([^)]+)\)/) ? selectedOpt.text.match(/\(([^)]+)\)/)[1] : '');

            label.innerHTML = `
                <span class="student-name">${escapeHtml(name)}</span>
                ${grade ? `<span class="student-grade">${escapeHtml(grade)}</span>` : ''}
            `;
            wrapper.classList.add('has-value');
        } else {
            label.innerHTML = `<span class="placeholder-text">-- Select Student --</span>`;
            wrapper.classList.remove('has-value');
        }

        items.forEach(item => {
            if (item.value == val) {
                item.element.classList.add('is-selected');
                item.element.setAttribute('aria-selected', 'true');
            } else {
                item.element.classList.remove('is-selected');
                item.element.setAttribute('aria-selected', 'false');
            }
        });
    }

    function openDropdown() {
        document.querySelectorAll('.cca-search-select.is-open').forEach(el => {
            if (el !== wrapper) {
                el.classList.remove('is-open');
                el.querySelector('.cca-search-select-trigger')?.setAttribute('aria-expanded', 'false');
                const row = el.closest('.student-link-row');
                if (row) row.style.zIndex = '';
            }
        });

        wrapper.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        const row = wrapper.closest('.student-link-row');
        if (row) row.style.zIndex = '1050';

        searchInput.value = '';
        filterOptions('');
        setTimeout(() => searchInput.focus(), 30);

        const sel = optionsContainer.querySelector('.is-selected');
        if (sel) {
            sel.scrollIntoView({ block: 'nearest' });
        }
    }

    function closeDropdown() {
        wrapper.classList.remove('is-open');
        trigger.setAttribute('aria-expanded', 'false');
        const row = wrapper.closest('.student-link-row');
        if (row) row.style.zIndex = '';
        clearHighlights();
    }

    function clearHighlights() {
        optionsContainer.querySelectorAll('.is-highlighted').forEach(el => el.classList.remove('is-highlighted'));
    }

    function selectValue(val) {
        nativeSelect.value = val;
        nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));
        updateDisplay();
        closeDropdown();
        trigger.focus();
    }

    function filterOptions(query) {
        const q = query.trim().toLowerCase();
        let visibleCount = 0;
        let firstVisible = null;

        items.forEach(item => {
            const matches = !q || item.nameLower.includes(q) || item.gradeLower.includes(q);
            if (matches) {
                item.element.style.display = 'flex';
                visibleCount++;
                if (!firstVisible) firstVisible = item.element;
            } else {
                item.element.style.display = 'none';
            }
        });

        emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
        clearHighlights();
        if (firstVisible && q) {
            firstVisible.classList.add('is-highlighted');
        }
    }

    trigger.addEventListener('click', function(e) {
        if (e.target.closest('.cca-search-select-clear')) {
            e.stopPropagation();
            selectValue('');
            return;
        }
        if (wrapper.classList.contains('is-open')) {
            closeDropdown();
        } else {
            openDropdown();
        }
    });

    searchInput.addEventListener('input', function() {
        filterOptions(searchInput.value);
    });

    searchInput.addEventListener('keydown', function(e) {
        const visibleOptions = Array.from(optionsContainer.querySelectorAll('.cca-search-select-option')).filter(el => el.style.display !== 'none');
        if (!visibleOptions.length) {
            if (e.key === 'Escape') {
                closeDropdown();
                trigger.focus();
            }
            return;
        }

        const currentIndex = visibleOptions.findIndex(el => el.classList.contains('is-highlighted'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            const nextIndex = currentIndex < visibleOptions.length - 1 ? currentIndex + 1 : 0;
            clearHighlights();
            visibleOptions[nextIndex].classList.add('is-highlighted');
            visibleOptions[nextIndex].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            const prevIndex = currentIndex > 0 ? currentIndex - 1 : visibleOptions.length - 1;
            clearHighlights();
            visibleOptions[prevIndex].classList.add('is-highlighted');
            visibleOptions[prevIndex].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (currentIndex >= 0 && visibleOptions[currentIndex]) {
                selectValue(visibleOptions[currentIndex].dataset.value);
            } else if (visibleOptions.length > 0) {
                selectValue(visibleOptions[0].dataset.value);
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            closeDropdown();
            trigger.focus();
        } else if (e.key === 'Tab') {
            closeDropdown();
        }
    });

    optionsContainer.addEventListener('click', function(e) {
        const opt = e.target.closest('.cca-search-select-option');
        if (opt && opt.dataset.value) {
            selectValue(opt.dataset.value);
        }
    });

    document.addEventListener('click', function(e) {
        if (!wrapper.contains(e.target)) {
            closeDropdown();
        }
    });

    nativeSelect.addEventListener('change', updateDisplay);

    updateDisplay();
}

document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('student-links-container');
    const btnAdd = document.getElementById('btn-add-student');
    const template = document.getElementById('student-row-template');
    let counter = 1;

    // Initialize all existing student selects
    document.querySelectorAll('.searchable-student-select').forEach(initSearchableSelect);

    btnAdd.addEventListener('click', function() {
        const clone = template.content.cloneNode(true);
        const studentSelect = clone.querySelector('select[name="student_ids[]"]');
        const relSelect = clone.querySelector('select[name="relationships[]"]');
        
        if (studentSelect && relSelect) {
            studentSelect.name = `student_ids[new_${counter}]`;
            relSelect.name = `relationships[new_${counter}]`;
            counter++;
        }
        
        container.appendChild(clone);
        const newRow = container.lastElementChild;
        const newSelect = newRow.querySelector('.searchable-student-select');
        if (newSelect) {
            initSearchableSelect(newSelect);
        }

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });

    container.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-remove-row');
        if (btn) {
            const rows = container.querySelectorAll('.student-link-row');
            if (rows.length > 1) {
                btn.closest('.student-link-row').remove();
            } else {
                const row = btn.closest('.student-link-row');
                const select1 = row.querySelector('.searchable-student-select');
                const select2 = row.querySelector('select[name^="relationships"]');
                if(select1) {
                    select1.value = '';
                    select1.dispatchEvent(new Event('change'));
                }
                if(select2) select2.value = 'Mother';
            }
        }
    });
});
</script>
@endsection
