{{-- CCA Floating Explore Launcher & Collapsible Popover Dock --}}
@once
<style>
    html {
        scroll-behavior: smooth;
    }

    /* Target Section Scroll Margins (clearing 80px fixed navbar + breathing room) */
    [id] {
        scroll-margin-top: 96px;
    }

    /* Small Landscape Oval Launcher Button (Positioned to the left side of Chatbot) */
    .cca-explore-launcher {
        position: fixed;
        bottom: 34px; /* Centered vertically with 64px chatbot (24px bottom + (64 - 44)/2) */
        right: 100px; /* Positioned comfortably to the left side of Chatbot */
        height: 44px;
        padding: 0 16px 0 14px;
        border-radius: 9999px; /* True landscape oval / pill shape */
        background: #07095a;
        border: 2px solid var(--cca-gold, #ffde1b);
        color: #ffde1b;
        cursor: pointer;
        box-shadow: 0 10px 26px rgba(20, 58, 145, 0.28), 0 4px 12px rgba(184, 146, 46, 0.32);
        z-index: 950;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: transform 0.28s cubic-bezier(0.34, 1.4, 0.64, 1), 
                    box-shadow 0.28s ease, 
                    background-color 0.25s ease, 
                    border-color 0.25s ease;
        outline: none;
        user-select: none;
        white-space: nowrap;
    }

    .cca-explore-launcher:hover {
        transform: scale(1.05) translateY(-2px);
        background: #143a91;
        border-color: #ffe653;
        box-shadow: 0 14px 32px rgba(20, 58, 145, 0.38), 0 6px 18px rgba(184, 146, 46, 0.45);
        color: #ffffff;
    }

    .cca-explore-launcher:active {
        transform: scale(0.96);
    }

    .cca-explore-launcher.is-active {
        background: #143a91;
        border-color: #ffffff;
        box-shadow: 0 0 0 3px rgba(255, 222, 27, 0.45), 0 12px 28px rgba(20, 58, 145, 0.35);
        color: #ffffff;
    }

    .cca-explore-launcher .launcher-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: transform 0.3s ease;
    }

    .cca-explore-launcher:hover .launcher-icon,
    .cca-explore-launcher.is-active .launcher-icon {
        transform: rotate(45deg);
    }

    .cca-explore-launcher .launcher-text {
        font-family: 'Outfit', sans-serif;
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        line-height: 1;
        color: currentColor;
    }

    .cca-explore-launcher .launcher-arrow {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        opacity: 0.85;
        transition: transform 0.25s ease;
    }

    .cca-explore-launcher.is-active .launcher-arrow {
        transform: rotate(180deg);
    }

    .cca-explore-launcher .launcher-pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        animation: pulseGreen 2s infinite;
        flex-shrink: 0;
    }

    @keyframes pulseGreen {
        0% {
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        }
        70% {
            box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
        }
    }

    /* Floating Menu Popover */
    .cca-side-dock {
        position: fixed;
        right: 24px;
        bottom: 98px;
        z-index: 950;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 2px solid rgba(7, 9, 90, 0.14);
        border-radius: 20px;
        padding: 12px 10px;
        box-shadow: 0 20px 48px rgba(7, 9, 90, 0.22), 0 4px 12px rgba(7, 9, 90, 0.08);
        display: flex;
        flex-direction: column;
        gap: 6px;
        width: 220px;
        transform-origin: bottom right;
        transition: transform 0.3s cubic-bezier(0.34, 1.4, 0.64, 1), 
                    opacity 0.25s ease,
                    visibility 0.25s ease;
        user-select: none;
    }

    .cca-side-dock:hover {
        box-shadow: 0 24px 54px rgba(7, 9, 90, 0.26);
    }

    .cca-side-dock.is-collapsed {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: scale(0.85) translateY(16px);
    }

    /* Header & Close Button */
    .side-dock-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 6px 8px 8px;
        border-bottom: 1.5px solid rgba(7, 9, 90, 0.08);
        margin-bottom: 2px;
    }

    .side-dock-title {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #07095a;
    }

    .side-dock-toggle-btn {
        width: 24px;
        height: 24px;
        border-radius: 8px;
        border: 1px solid rgba(7, 9, 90, 0.12);
        background: #f1f5f9;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        padding: 0;
    }

    .side-dock-toggle-btn:hover {
        background: #fee2e2;
        color: #cf0707;
        border-color: #cf0707;
        transform: scale(1.08);
    }

    /* Content & Buttons */
    .side-dock-content {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .side-dock-buttons {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .side-dock-btn {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px 8px 8px;
        border-radius: 14px;
        background: transparent;
        border: 1.5px solid transparent;
        color: #07095a;
        font-family: 'Outfit', 'Montserrat', sans-serif;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        text-align: left;
        white-space: nowrap;
        outline: none;
        width: 100%;
        box-sizing: border-box;
    }

    .side-dock-btn:hover {
        background: #f1f5f9;
        border-color: rgba(7, 9, 90, 0.1);
        transform: translateX(-2px);
    }

    .dock-btn-icon {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: transform 0.22s ease, background 0.22s ease;
    }

    .dock-btn-icon.icon-navy {
        background: #e0e7ff;
        color: #07095a;
    }

    .dock-btn-icon.icon-red {
        background: #fee2e2;
        color: #cf0707;
    }

    .dock-btn-icon.icon-yellow {
        background: #fef3c7;
        color: #b45309;
    }

    .dock-btn-icon.icon-top {
        background: #f1f5f9;
        color: #07095a;
    }

    .side-dock-btn:hover .dock-btn-icon {
        transform: scale(1.1);
    }

    .dock-btn-label {
        font-weight: 800;
        letter-spacing: -0.01em;
        line-height: 1;
    }

    .side-dock-btn.active {
        background: #07095a;
        color: #ffffff;
        border-color: #07095a;
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.25);
    }

    .side-dock-btn.active .dock-btn-icon.icon-navy {
        background: #143a91;
        color: #ffde1b;
    }

    .side-dock-btn.active .dock-btn-icon.icon-red {
        background: #cf0707;
        color: #ffffff;
    }

    .side-dock-btn.active .dock-btn-icon.icon-yellow {
        background: #f59e0b;
        color: #ffffff;
    }

    .side-dock-divider {
        height: 1px;
        background: rgba(7, 9, 90, 0.08);
        margin: 2px 4px;
    }

    .side-dock-btn.dock-btn-top {
        color: #64748b;
        padding: 6px 12px 6px 8px;
    }

    .side-dock-btn.dock-btn-top:hover {
        color: #07095a;
        background: #f8fafc;
    }

    /* Mobile / Responsive behavior */
    @media (max-width: 768px) {
        .cca-explore-launcher {
            height: 38px;
            padding: 0 12px 0 10px;
            right: 84px;
            bottom: calc(64px + env(safe-area-inset-bottom, 0px) + 12px);
            gap: 6px;
        }

        .cca-explore-launcher .launcher-icon svg {
            width: 15px !important;
            height: 15px !important;
        }

        .cca-explore-launcher .launcher-text {
            font-size: 0.74rem;
        }

        .cca-explore-launcher .launcher-arrow svg {
            width: 12px !important;
            height: 12px !important;
        }

        .cca-side-dock {
            right: 18px;
            bottom: calc(64px + env(safe-area-inset-bottom, 0px) + 12px + 52px);
            width: calc(100vw - 36px);
            max-width: 240px;
        }
    }
</style>
@endonce

<!-- Small Landscape Oval Explore Launcher (Positioned to the left side of Chatbot) -->
<button type="button" class="cca-explore-launcher" id="ccaExploreLauncher" aria-label="Explore page sections" aria-expanded="false" title="Explore sections on this page">
    <span class="launcher-pulse-dot" title="Active navigation"></span>
    <i data-lucide="compass" class="launcher-icon" style="width:17px;height:17px;stroke-width:2.2;"></i>
    <span class="launcher-text">Explore</span>
    <i data-lucide="chevron-up" class="launcher-arrow" style="width:13px;height:13px;stroke-width:2.5;"></i>
</button>

<!-- Optional Collapsible Section Popover Dock -->
<aside class="cca-side-dock is-collapsed" id="ccaSideDock" aria-label="Explore page sections" aria-hidden="true">
    <!-- Header with Close Toggle Button -->
    <div class="side-dock-header">
        <div class="side-dock-title">
            <i data-lucide="compass" style="width:15px;height:15px;"></i>
            <span>Quick Explore</span>
        </div>
        <button type="button" class="side-dock-toggle-btn" id="sideDockToggleBtn" aria-label="Close Explore menu" title="Close Explore menu">
            <i data-lucide="x" style="width:14px;height:14px;"></i>
        </button>
    </div>

    <!-- Choices Content -->
    <div class="side-dock-content" id="sideDockContent">
        <div class="side-dock-buttons">
            @foreach($sections as $section)
                <button type="button" class="side-dock-btn" data-target="{{ $section['id'] }}" title="{{ $section['title'] ?? 'Go to ' . $section['label'] }}">
                    <span class="dock-btn-icon {{ $section['color'] ?? 'icon-navy' }}">
                        <i data-lucide="{{ $section['icon'] ?? 'bookmark' }}" style="width:16px;height:16px;"></i>
                    </span>
                    <span class="dock-btn-label">{{ $section['label'] }}</span>
                </button>
            @endforeach
        </div>

        <div class="side-dock-divider"></div>

        <button type="button" class="side-dock-btn dock-btn-top" id="sideDockTopBtn" title="Back to Top">
            <span class="dock-btn-icon icon-top">
                <i data-lucide="arrow-up" style="width:15px;height:15px;"></i>
            </span>
            <span class="dock-btn-label">Back to Top</span>
        </button>
    </div>
</aside>

@once
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const sideDock = document.getElementById('ccaSideDock');
        const exploreLauncher = document.getElementById('ccaExploreLauncher');
        const dockToggleBtn = document.getElementById('sideDockToggleBtn');
        const dockButtons = document.querySelectorAll('.cca-side-dock .side-dock-btn[data-target]');
        const dockTopBtn = document.getElementById('sideDockTopBtn');

        if (!sideDock || !exploreLauncher) return;

        const sectionIds = Array.from(dockButtons).map(b => b.getAttribute('data-target')).filter(Boolean);
        const sectionElements = sectionIds.map(id => document.getElementById(id)).filter(Boolean);

        function openExploreDock() {
            sideDock.classList.remove('is-collapsed');
            sideDock.setAttribute('aria-hidden', 'false');
            exploreLauncher.classList.add('is-active');
            exploreLauncher.setAttribute('aria-expanded', 'true');
        }

        function closeExploreDock() {
            sideDock.classList.add('is-collapsed');
            sideDock.setAttribute('aria-hidden', 'true');
            exploreLauncher.classList.remove('is-active');
            exploreLauncher.setAttribute('aria-expanded', 'false');
        }

        function toggleExploreDock() {
            if (sideDock.classList.contains('is-collapsed')) {
                openExploreDock();
            } else {
                closeExploreDock();
            }
        }

        // Circular Launcher click toggles the popover dock
        exploreLauncher.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleExploreDock();
        });

        // Close 'X' button inside popover header
        if (dockToggleBtn) {
            dockToggleBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                closeExploreDock();
            });
        }

        // Smooth Jump on Click for users who don't want to scroll manually
        dockButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const targetId = btn.getAttribute('data-target');
                const targetEl = document.getElementById(targetId);
                if (!targetEl) return;

                // Fixed navbar is 80px, give 14px comfortable breathing room
                const offset = 94;
                const targetTop = targetEl.getBoundingClientRect().top + window.pageYOffset - offset;

                window.scrollTo({
                    top: Math.max(0, targetTop),
                    behavior: 'smooth'
                });

                setActiveDock(targetId);
                if (history.pushState) {
                    history.pushState(null, '', `#${targetId}`);
                }

                // Smoothly collapse menu after selection
                setTimeout(() => {
                    closeExploreDock();
                }, 350);
            });
        });

        // Close when clicking outside both the dock and launcher
        document.addEventListener('click', (e) => {
            if (!sideDock.classList.contains('is-collapsed')) {
                const clickedInsideDock = sideDock.contains(e.target);
                const clickedLauncher = exploreLauncher && exploreLauncher.contains(e.target);
                if (!clickedInsideDock && !clickedLauncher) {
                    closeExploreDock();
                }
            }
        });

        function setActiveDock(activeId) {
            dockButtons.forEach(btn => {
                const target = btn.getAttribute('data-target');
                if (target === activeId) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });
        }

        // Section ScrollSpy using IntersectionObserver
        if ('IntersectionObserver' in window && sectionElements.length > 0) {
            const observerOptions = {
                root: null,
                rootMargin: '-100px 0px -50% 0px',
                threshold: [0, 0.2]
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        setActiveDock(entry.target.id);
                    }
                });
            }, observerOptions);

            sectionElements.forEach(sec => observer.observe(sec));
        }

        // Back to Top button inside the side dock
        if (dockTopBtn) {
            dockTopBtn.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
                dockButtons.forEach(btn => btn.classList.remove('active'));
                setTimeout(() => {
                    closeExploreDock();
                }, 350);
            });
        }

        // Re-generate Lucide icons if available
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    });
</script>
@endonce
