<style>
    .doc-request-page {
        color: #081a60;
        display: grid;
        gap: 24px;
    }

    .doc-page-heading h1 {
        color: #081a60;
        font-size: 1.9rem;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .doc-page-heading p {
        color: #58617e;
        font-size: 0.95rem;
        margin: 0;
    }

    .doc-workspace {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(320px, 1fr);
        gap: 26px;
        align-items: start;
    }

    .doc-form-card,
    .doc-status-card,
    .claim-card,
    .request-history-card {
        background: #ffffff;
        border: 1px solid #e4e8f1;
        border-radius: 12px;
        box-shadow: 0 10px 28px rgba(12, 27, 77, 0.08);
    }

    .doc-form-card {
        padding: 34px;
    }

    .field-group {
        margin-bottom: 26px;
    }

    .field-group label {
        display: block;
        color: #10183c;
        font-size: 1rem;
        font-weight: 800;
        margin-bottom: 12px;
    }

    .field-group label span {
        color: #ef2c28;
    }

    .field-group p {
        color: #4f5a78;
        font-size: 0.88rem;
        line-height: 1.45;
        margin: 10px 0 0;
    }

    .select-shell {
        position: relative;
        min-height: 52px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        display: flex;
        align-items: center;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }

    .select-shell:hover {
        border-color: #07095a;
        box-shadow: 0 3px 12px rgba(7, 9, 90, 0.08);
    }

    .select-shell:focus-within {
        border-color: #07095a;
        box-shadow: 0 0 0 4px rgba(7, 9, 90, 0.12), 0 2px 6px rgba(0, 0, 0, 0.04);
    }

    .select-shell .select-icon-left,
    .select-shell > i:first-child,
    .select-shell > svg:first-child {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        width: 34px !important;
        height: 34px !important;
        border-radius: 8px;
        background: #eef2ff;
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        z-index: 2;
        flex-shrink: 0;
        transition: all 0.2s ease;
    }

    .select-shell:hover .select-icon-left,
    .select-shell:focus-within .select-icon-left {
        background: #07095a;
        color: #ffffff;
    }

    .select-shell .select-icon-left i,
    .select-shell .select-icon-left svg {
        width: 17px !important;
        height: 17px !important;
        color: inherit;
    }

    .select-shell .select-icon-right,
    .select-shell > i:last-child,
    .select-shell > svg:last-child {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        width: 18px !important;
        height: 18px !important;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        pointer-events: none;
        z-index: 2;
        flex-shrink: 0;
        transition: transform 0.2s ease, color 0.2s ease;
    }

    .select-shell:hover .select-icon-right,
    .select-shell:focus-within .select-icon-right {
        color: #07095a;
    }

    .select-shell select {
        width: 100%;
        height: 100%;
        min-height: 52px;
        border: 0;
        outline: 0;
        background: transparent;
        color: #0f172a;
        font-size: 0.95rem;
        font-weight: 600;
        font-family: var(--font-body, 'Open Sans', sans-serif);
        padding: 12px 42px 12px 54px;
        cursor: pointer;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        z-index: 1;
        position: relative;
    }

    .select-shell select option {
        background: #ffffff;
        color: #0f172a;
        padding: 12px 14px;
        font-size: 0.92rem;
        font-weight: 500;
    }

    /* Custom Modernized Dropdown Component */
    .custom-dropdown-container {
        position: relative;
        width: 100%;
        user-select: none;
    }

    .custom-dropdown-trigger {
        width: 100%;
        min-height: 60px;
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        cursor: pointer;
        outline: none;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        text-align: left;
        font-family: inherit;
    }

    .custom-dropdown-trigger:hover {
        border-color: #07095a;
        background: #fafbff;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.08);
        transform: translateY(-1px);
    }

    .custom-dropdown-trigger:focus-visible,
    .custom-dropdown-container.is-open .custom-dropdown-trigger {
        border-color: #07095a;
        background: #ffffff;
        box-shadow: 0 0 0 4px rgba(7, 9, 90, 0.12), 0 4px 12px rgba(7, 9, 90, 0.08);
    }

    .trigger-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
        flex: 1;
    }

    .trigger-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #eef2ff;
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.25s ease;
    }

    .custom-dropdown-trigger:hover .trigger-icon,
    .custom-dropdown-container.is-open .trigger-icon {
        background: #07095a;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.25);
    }

    .trigger-icon i,
    .trigger-icon svg {
        width: 18px;
        height: 18px;
    }

    .trigger-text {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }

    .trigger-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0f172a;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .trigger-subtitle {
        font-size: 0.78rem;
        font-weight: 600;
        color: #2563eb;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .trigger-chevron {
        width: 28px;
        height: 28px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        flex-shrink: 0;
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.2s ease, background 0.2s ease;
    }

    .custom-dropdown-trigger:hover .trigger-chevron {
        color: #07095a;
        background: #f1f5f9;
    }

    .custom-dropdown-container.is-open .trigger-chevron {
        transform: rotate(180deg);
        color: #07095a;
        background: #eef2ff;
    }

    .trigger-chevron i,
    .trigger-chevron svg {
        width: 18px;
        height: 18px;
    }

    /* Floating Dropdown Menu */
    .custom-dropdown-menu {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 16px 36px -6px rgba(7, 9, 90, 0.16), 0 6px 16px rgba(0, 0, 0, 0.06);
        padding: 8px;
        z-index: 60;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-8px) scale(0.99);
        pointer-events: none;
        transition: opacity 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                    transform 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                    visibility 0.2s;
    }

    .custom-dropdown-container.is-open .custom-dropdown-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }

    .dropdown-menu-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 12px 10px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
    }

    .dropdown-menu-header .menu-count {
        background: #f1f5f9;
        color: #475569;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 700;
    }

    .dropdown-items-list {
        max-height: 290px;
        overflow-y: auto;
        padding-top: 6px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .dropdown-items-list::-webkit-scrollbar {
        width: 5px;
    }
    .dropdown-items-list::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 999px;
    }

    /* Custom Modern Item with Rich Hover Animation */
    .custom-dropdown-item {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        border: 1px solid transparent;
        background: #ffffff;
        outline: none;
    }

    .custom-dropdown-item:hover,
    .custom-dropdown-item:focus {
        background: linear-gradient(90deg, #f0f4ff 0%, #fafbff 100%);
        border-color: #dbeafe;
        transform: translateX(4px);
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.05);
    }

    .custom-dropdown-item.is-selected {
        background: #eef2ff;
        border-color: #c7d2fe;
    }

    .item-icon-box {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.2s ease;
    }

    .custom-dropdown-item:hover .item-icon-box,
    .custom-dropdown-item:focus .item-icon-box {
        background: #07095a;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.25);
        transform: scale(1.05);
    }

    .custom-dropdown-item.is-selected .item-icon-box {
        background: #07095a;
        color: #ffffff;
    }

    .item-icon-box i,
    .item-icon-box svg {
        width: 17px;
        height: 17px;
    }

    .item-body {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .item-title-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .item-title {
        font-size: 0.92rem;
        font-weight: 700;
        color: #0f172a;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
        transition: color 0.2s ease;
    }

    .custom-dropdown-item:hover .item-title,
    .custom-dropdown-item:focus .item-title {
        color: #07095a;
    }

    .item-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
        flex-shrink: 0;
        transition: all 0.2s ease;
    }

    .custom-dropdown-item:hover .item-badge,
    .custom-dropdown-item:focus .item-badge {
        background: #dbeafe;
        color: #1e40af;
        border-color: #bfdbfe;
    }

    .custom-dropdown-item.is-selected .item-badge {
        background: #dbeafe;
        color: #1e40af;
        border-color: #bfdbfe;
    }

    .item-description {
        margin: 0;
        font-size: 0.78rem;
        color: #64748b;
        line-height: 1.35;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .item-check {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #07095a;
        opacity: 0;
        transform: scale(0.6);
        transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
        flex-shrink: 0;
    }

    .custom-dropdown-item.is-selected .item-check {
        opacity: 1;
        transform: scale(1);
    }

    .item-check i,
    .item-check svg {
        width: 16px;
        height: 16px;
        stroke-width: 2.5;
    }

    .dropdown-empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 24px 16px;
        color: #94a3b8;
        font-size: 0.86rem;
        gap: 8px;
        text-align: center;
    }

    .dropdown-empty-state i {
        width: 28px;
        height: 28px;
    }

    /* Turnaround / Summary Card */
    .doc-turnaround-card {
        margin-top: 12px;
        padding: 14px 18px;
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 14px;
        transition: all 0.25s ease;
    }

    .doc-turnaround-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }

    .turnaround-icon {
        width: 38px;
        height: 38px;
        border-radius: 9px;
        background: #eef2ff;
        color: #07095a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .turnaround-icon i,
    .turnaround-icon svg {
        width: 19px;
        height: 19px;
    }

    .turnaround-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .turnaround-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
    }

    .turnaround-value {
        font-size: 0.96rem;
        font-weight: 800;
        color: #07095a;
        font-family: var(--font-heading, 'Montserrat', sans-serif);
    }

    .turnaround-subtext {
        font-size: 0.76rem;
        color: #64748b;
    }

    .doc-divider {
        height: 1px;
        background: #e0e4ec;
        margin: 30px 0 26px;
    }

    .schedule-grid {
        display: grid;
        grid-template-columns: minmax(280px, 1fr) minmax(220px, 0.82fr);
        gap: 30px;
        align-items: start;
    }

    .calendar-box {
        border: 1px solid #dce1eb;
        border-radius: 8px;
        padding: 20px;
    }

    .calendar-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #10183c;
        margin-bottom: 18px;
    }

    .calendar-head i {
        width: 18px;
        height: 18px;
    }

    .calendar-week,
    .calendar-days {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        text-align: center;
        gap: 10px;
    }

    .calendar-week {
        color: #617097;
        font-size: 0.68rem;
        font-weight: 800;
        margin-bottom: 14px;
        text-transform: uppercase;
    }

    .calendar-days span {
        color: #10183c;
        min-height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .calendar-days span.muted {
        color: #9aa3b7;
    }

    .calendar-days span.selected {
        background: #0b2b78;
        color: #ffffff;
        box-shadow: 0 7px 16px rgba(11, 43, 120, 0.24);
    }

    .time-slots {
        border-left: 1px solid #dde2ec;
        padding-left: 30px;
        display: grid;
        gap: 10px;
    }

    .time-slots > strong {
        color: #10183c;
        font-size: 0.88rem;
        margin: 4px 0 8px;
    }

    .time-slot {
        min-height: 46px;
        border: 1px solid #dce1eb;
        border-radius: 8px;
        color: #59637d;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0 14px;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
    }

    .time-slot input {
        accent-color: #0b2b78;
    }

    .time-slot.active {
        border-color: #3b82f6;
        background: #f4f8ff;
        color: #1d54c9;
        box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.45);
    }

    .doc-info-strip {
        margin: 22px 0 18px;
        border: 1px solid #d5e6ff;
        border-radius: 7px;
        background: #eef6ff;
        color: #0b4ed0;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    .doc-info-strip i {
        width: 18px;
        height: 18px;
    }

    .doc-actions {
        border-top: 1px solid #e0e4ec;
        padding-top: 22px;
        display: flex;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .cancel-btn,
    .submit-btn {
        min-height: 54px;
        min-width: 142px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        font-weight: 800;
        font-size: 0.95rem;
        text-decoration: none;
    }

    .cancel-btn {
        background: #ffffff;
        border: 1px solid #d7dde9;
        color: #10183c;
    }

    .submit-btn {
        border: 0;
        background: #062765;
        color: #ffffff;
        cursor: pointer;
        padding: 0 24px;
    }

    .submit-btn i {
        width: 22px;
        height: 22px;
    }

    .doc-side {
        display: grid;
        gap: 28px;
    }

    .doc-status-card,
    .claim-card {
        padding: 30px;
    }

    .doc-status-card h2,
    .claim-card h3,
    .request-history-card h2 {
        color: #081a60;
        font-size: 1.1rem;
        font-weight: 800;
        margin: 0;
    }

    .timeline {
        margin-top: 28px;
        display: grid;
        gap: 0;
    }

    .timeline-step {
        display: grid;
        grid-template-columns: 42px 1fr;
        gap: 14px;
        min-height: 126px;
        position: relative;
    }

    .timeline-step:not(:last-child)::before {
        content: '';
        position: absolute;
        left: 19px;
        top: 38px;
        bottom: 0;
        border-left: 2px dashed #d4d9e4;
    }

    .timeline-step.done:not(:last-child)::before,
    .timeline-step.current:not(:last-child)::before {
        border-left-style: solid;
        border-left-color: #0b2b78;
    }

    .timeline-dot {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #d9dce2;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        z-index: 1;
    }

    .timeline-step.done .timeline-dot {
        background: #0b2b78;
    }

    .timeline-step.current .timeline-dot {
        background: #2e7bf6;
        border: 4px solid #ffffff;
        box-shadow: 0 0 0 3px #2e7bf6;
    }

    .timeline-dot i {
        width: 20px;
        height: 20px;
    }

    .timeline-step strong {
        color: #6f7892;
        display: block;
        font-size: 1rem;
        margin: 7px 0 6px;
    }

    .timeline-step.done strong,
    .timeline-step.current strong {
        color: #0b4ed0;
    }

    .timeline-step p {
        color: #4d5875;
        font-size: 0.84rem;
        line-height: 1.35;
        margin: 0 0 8px;
    }

    .timeline-step small {
        color: #5b6886;
        font-size: 0.8rem;
    }

    .claim-card {
        border-color: #9bc4ff;
        background: linear-gradient(135deg, #f8fbff, #eef6ff);
    }

    .claim-date-row {
        display: flex;
        gap: 18px;
        align-items: center;
        margin: 24px 0;
    }

    .claim-date-row > span {
        width: 66px;
        height: 66px;
        border-radius: 50%;
        border: 1px solid #c7dcff;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #0b2b78;
        background: #f8fbff;
    }

    .claim-date-row i {
        width: 32px;
        height: 32px;
    }

    .claim-date-row strong {
        color: #081a60;
        display: block;
        font-size: 1.65rem;
        line-height: 1.05;
    }

    .claim-date-row p {
        color: #0b4ed0;
        font-size: 1rem;
        margin: 6px 0 0;
    }

    .claim-note {
        border-top: 1px solid #c7dcff;
        color: #0b2b78;
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding-top: 18px;
        font-size: 0.86rem;
        font-weight: 600;
        line-height: 1.45;
    }

    .claim-note i {
        width: 18px;
        height: 18px;
        flex: 0 0 auto;
    }

    .request-history-card {
        padding: 24px;
    }

    .history-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
    }

    .muted-text {
        color: #98a1b4;
        font-size: 0.8em;
    }

    .paid,
    .unpaid {
        font-size: 0.72rem;
        font-weight: 800;
        margin-left: 4px;
    }

    .paid { color: var(--success); }
    .unpaid { color: var(--error); }

    .status-pill {
        border-radius: 999px;
        display: inline-flex;
        padding: 4px 9px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
    }

    .status-pending { background: #fff7df; color: #b77904; }
    .status-processing { background: #eaf3ff; color: #0b4ed0; }
    .status-ready { background: #f1e8ff; color: #7c3aed; }
    .status-released { background: #e8f8ee; color: #07833a; }
    .status-rejected { background: #ffecec; color: #d32121; }

    .empty-docs {
        background: #f8f9fb;
        border-radius: 9px;
        color: #8a94aa;
        display: grid;
        justify-items: center;
        gap: 8px;
        padding: 34px;
        text-align: center;
    }

    .empty-docs i {
        width: 36px;
        height: 36px;
    }

    .empty-docs p {
        margin: 0;
    }

    .student-picker {
        min-height: 44px;
        border: 1px solid #d9dee8;
        border-radius: 8px;
        color: #10183c;
        font-weight: 700;
        padding: 0 12px;
        background: #ffffff;
    }

    /* Student View-Only Enhancements */
    .doc-policy-alert {
        background: linear-gradient(135deg, #f0f6ff 0%, #e8f0fe 100%);
        border: 1px solid #bfdbfe;
        border-left: 5px solid #2563eb;
        border-radius: 12px;
        padding: 18px 22px;
        display: flex;
        align-items: flex-start;
        gap: 16px;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.06);
    }

    .doc-policy-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #2563eb;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .doc-policy-icon i {
        width: 20px;
        height: 20px;
    }

    .doc-policy-content h4 {
        margin: 0 0 4px 0;
        font-size: 0.95rem;
        font-weight: 700;
        color: #1e3a8a;
    }

    .doc-policy-content p {
        margin: 0;
        font-size: 0.86rem;
        color: #3b4a6b;
        line-height: 1.45;
    }

    .doc-student-meta {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }

    .doc-student-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        background: #f1f4fa;
        border: 1px solid #d9e0ee;
        border-radius: 8px;
        font-size: 0.82rem;
        font-weight: 600;
        color: #1a2744;
    }

    .doc-student-badge i {
        width: 14px;
        height: 14px;
        color: #2563eb;
    }

    .doc-view-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.4fr) minmax(320px, 1fr);
        gap: 24px;
        align-items: start;
    }

    .doc-catalog-card {
        background: #ffffff;
        border: 1px solid #e4e8f1;
        border-radius: 12px;
        box-shadow: 0 10px 28px rgba(12, 27, 77, 0.08);
        padding: 24px;
    }

    .doc-catalog-card h2 {
        color: #081a60;
        font-size: 1.1rem;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .doc-catalog-card .catalog-subtitle {
        color: #58617e;
        font-size: 0.85rem;
        margin: 0 0 18px 0;
    }

    .doc-catalog-table {
        width: 100%;
        border-collapse: collapse;
    }

    .doc-catalog-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 10px 14px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }

    .doc-catalog-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
        color: #1e293b;
        vertical-align: middle;
    }

    .doc-catalog-table tr:last-child td {
        border-bottom: none;
    }

    .doc-fee-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.76rem;
        font-weight: 700;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .doc-fee-pill.free {
        background: #f0fdf4;
        color: #15803d;
    }

    .doc-days-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.76rem;
        font-weight: 600;
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }

    .pickup-details-list {
        display: grid;
        gap: 12px;
        margin-top: 18px;
    }

    .pickup-item {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        padding: 10px 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }

    .pickup-item i {
        width: 18px;
        height: 18px;
        color: #2563eb;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .pickup-item-text strong {
        display: block;
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 2px;
    }

    .pickup-item-text span {
        display: block;
        font-size: 0.79rem;
        color: #64748b;
        line-height: 1.35;
    }

    .active-request-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 12px;
        padding-bottom: 16px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 18px;
    }

    .active-request-header h3 {
        font-size: 1.1rem;
        font-weight: 800;
        color: #081a60;
        margin: 0 0 4px;
    }

    .active-request-header p {
        font-size: 0.82rem;
        color: #64748b;
        margin: 0;
    }

    .remarks-box {
        margin-top: 16px;
        padding: 12px 14px;
        background: #fffbeb;
        border: 1px solid #fef3c7;
        border-radius: 8px;
        font-size: 0.82rem;
        color: #92400e;
    }

    .remarks-box strong {
        display: block;
        margin-bottom: 3px;
    }

    @media (max-width: 1180px) {
        .doc-workspace,
        .doc-view-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 760px) {
        .doc-form-card,
        .doc-status-card,
        .claim-card,
        .request-history-card,
        .doc-catalog-card {
            padding: 20px;
        }

        .doc-policy-alert {
            flex-direction: column;
            padding: 16px;
        }

        .schedule-grid {
            grid-template-columns: 1fr;
        }

        .time-slots {
            border-left: 0;
            border-top: 1px solid #dde2ec;
            padding-left: 0;
            padding-top: 22px;
        }

        .doc-actions {
            display: grid;
        }

        .cancel-btn,
        .submit-btn {
            width: 100%;
        }
    }
</style>
