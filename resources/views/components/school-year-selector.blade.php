@props(['schoolYears', 'selectedId' => null, 'name' => 'school_year_id'])

<div style="margin-bottom: var(--space-md);">
    <label style="display: block; font-weight: 600; margin-bottom: var(--space-xs);">Academic Year <span style="color:red;">*</span></label>
    <div style="position: relative;" class="sy-search-container">
        <div style="position: relative;" class="sy-input-wrapper">
            <i data-lucide="search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--gray-400);"></i>
            <input type="text" class="sy-search-input" placeholder="Search Year (e.g. 2026)..." autocomplete="off" style="width: 100%; padding: var(--space-sm) var(--space-sm) var(--space-sm) 35px; border: 1px solid var(--gray-300); border-radius: var(--radius-sm); background: white;">
        </div>
        
        <div class="sy-dropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid var(--gray-300); border-radius: var(--radius-sm); max-height: 200px; overflow-y: auto; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.15); margin-top: 4px;">
        </div>

        <div class="sy-selected-badge" style="display: none; margin-top: 8px; padding: 8px 12px; background: rgba(0, 31, 63, 0.05); border: 1px solid var(--navy-light); border-radius: var(--radius-sm); align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <i data-lucide="check-circle" style="width: 16px; height: 16px; color: var(--success);"></i>
                <div>
                    <div class="sy-selected-name" style="font-weight: 700; color: var(--navy-dark); font-size: 0.9rem;"></div>
                    <div class="sy-selected-dates" style="font-size: 0.75rem; color: var(--gray-500);"></div>
                </div>
            </div>
            <button type="button" class="sy-clear-btn" style="background: none; border: none; color: var(--error); cursor: pointer; font-size: 0.8rem; font-weight: 600;">Change</button>
        </div>
    </div>
    <input type="hidden" name="{{ $name }}" class="sy-hidden-id" value="{{ old($name, $selectedId) }}">
    @error($name) <span style="color: var(--error); font-size: 0.8em;">{{ $message }}</span> @enderror
</div>

<script>
(function() {
    // Unique ID for this specific instance to avoid conflicts if multiple selectors exist on one page
    const container = document.currentScript.parentElement.querySelector('.sy-search-container');
    const schoolYears = @json($schoolYears).map(sy => ({
        ...sy,
        formatted_start: new Date(sy.start_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
        formatted_end: new Date(sy.end_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
    }));
    
    const searchInput = container.querySelector('.sy-search-input');
    const inputWrapper = container.querySelector('.sy-input-wrapper');
    const dropdown = container.querySelector('.sy-dropdown');
    const hiddenInput = container.parentElement.querySelector('.sy-hidden-id');
    const badge = container.querySelector('.sy-selected-badge');
    const selectedName = container.querySelector('.sy-selected-name');
    const selectedDates = container.querySelector('.sy-selected-dates');
    const clearBtn = container.querySelector('.sy-clear-btn');

    function renderDropdown(query = '') {
        const filtered = schoolYears.filter(sy => 
            sy.name.toLowerCase().includes(query.toLowerCase())
        );

        dropdown.innerHTML = '';
        if (filtered.length === 0) {
            dropdown.innerHTML = '<div style="padding: 10px; color: var(--gray-500); font-size: 0.85rem;">No academic years found.</div>';
        } else {
            filtered.forEach(sy => {
                const div = document.createElement('div');
                div.style.padding = '10px 12px';
                div.style.cursor = 'pointer';
                div.style.borderBottom = '1px solid var(--gray-100)';
                div.innerHTML = `
                    <div style="font-weight: 600; color: var(--navy-dark); font-size: 0.9rem;">${sy.name} ${sy.is_current ? '<span style="font-size:0.7rem; background:#e6f4ea; color:#1e8e3e; padding:2px 6px; border-radius:10px; margin-left:5px;">CURRENT</span>' : ''}</div>
                    <div style="font-size: 0.75rem; color: var(--gray-500);">${sy.formatted_start} - ${sy.formatted_end}</div>
                `;
                div.addEventListener('mouseover', () => div.style.background = 'var(--off-white)');
                div.addEventListener('mouseout', () => div.style.background = 'white');
                div.addEventListener('click', () => selectYear(sy));
                dropdown.appendChild(div);
            });
        }
        dropdown.style.display = 'block';
    }

    function selectYear(sy) {
        hiddenInput.value = sy.id;
        selectedName.textContent = sy.name;
        selectedDates.textContent = `${sy.formatted_start} - ${sy.formatted_end}`;
        badge.style.display = 'flex';
        inputWrapper.style.display = 'none';
        dropdown.style.display = 'none';
        if (window.lucide) lucide.createIcons();
    }

    searchInput.addEventListener('input', (e) => renderDropdown(e.target.value));
    searchInput.addEventListener('focus', () => renderDropdown(searchInput.value));

    clearBtn.addEventListener('click', () => {
        hiddenInput.value = '';
        badge.style.display = 'none';
        inputWrapper.style.display = 'block';
        searchInput.value = '';
        searchInput.focus();
    });

    document.addEventListener('click', (e) => {
        if (!container.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });

    if (hiddenInput.value) {
        const found = schoolYears.find(sy => sy.id == hiddenInput.value);
        if (found) selectYear(found);
    } else {
        const current = schoolYears.find(sy => sy.is_current);
        if (current) selectYear(current);
    }
})();
</script>
