/* ============================================
   MAIN APPLICATION JAVASCRIPT
   ============================================ */

import './anti-inspect.js'; // Public site protection — compiled + obfuscated via build pipeline
import './chatbot.js';
import './portal-tour.js';
import Toast from './toast.js';

document.addEventListener('DOMContentLoaded', () => {
    initNavbar();
    initMobileMenu();
    initScrollReveal();
    initCounters();
    initSmoothScroll();
    initToasts();
    initDoubleSubmitGuard();
    initActionConfirmation();
    initLogoutConfirmation();
});

/* --- Modern Flash Toast & Error Highlighting Engine --- */
function initToasts() {
    const body = document.body;
    if (!body) return;

    const success = body.dataset.flashSuccess;
    const error   = body.dataset.flashError;
    const warning = body.dataset.flashWarning;
    const info    = body.dataset.flashInfo;
    const errorsCount = parseInt(body.dataset.errorsCount || '0', 10);
    const errorFieldsRaw = body.dataset.errorsFields;

    if (success && success.trim()) {
        Toast.success({
            title: 'Success',
            message: success.trim(),
        });
    }

    if (error && error.trim()) {
        const errorTitle = errorsCount > 1 ? `Validation Error (${errorsCount} issues)` : 'Action Required';
        Toast.error({
            title: errorTitle,
            message: error.trim(),
            timeout: 7500,
        });

        // Automatically highlight invalid input fields and smooth-scroll to the first error
        try {
            if (errorFieldsRaw) {
                const errorFields = JSON.parse(errorFieldsRaw);
                let firstInvalidEl = null;

                if (Array.isArray(errorFields)) {
                    errorFields.forEach(fieldName => {
                        const selector = `[name="${fieldName}"], [name="${fieldName}[]"], #${fieldName}`;
                        const matchedEls = document.querySelectorAll(selector);

                        matchedEls.forEach(el => {
                            el.classList.add('is-invalid');
                            if (!firstInvalidEl && typeof el.focus === 'function') {
                                firstInvalidEl = el;
                            }

                            // Dismiss error highlight as soon as user types or modifies
                            const clearHandler = () => el.classList.remove('is-invalid');
                            el.addEventListener('input', clearHandler, { once: true });
                            el.addEventListener('change', clearHandler, { once: true });
                        });
                    });

                    if (firstInvalidEl) {
                        setTimeout(() => {
                            firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            firstInvalidEl.focus();
                        }, 250);
                    }
                }
            }
        } catch (_) {}
    }

    if (warning && warning.trim()) {
        Toast.warning({
            title: 'Notice',
            message: warning.trim(),
        });
    }
    if (info && info.trim()) {
        Toast.info({
            title: 'Information',
            message: info.trim(),
        });
    }
}

// Expose Toast & iziToast compatibility globally
window.Toast = Toast;
window.iziToast = Toast;

/* --- Global Accessible Action Confirmation Modal --- */
window.ccaConfirmAction = function (options) {
    const title = options.title || 'Confirm Action';
    const message = options.message || 'Are you sure you want to proceed?';
    const confirmText = options.confirmText || 'Yes, Proceed';
    const isDanger = options.confirmStyle === 'danger' || options.danger === true;
    const onConfirm = options.onConfirm;

    if (window.Toast && typeof window.Toast.question === 'function') {
        const btnClass = isDanger ? 'cca-btn-confirm-action danger' : 'btn btn-navy cca-btn-confirm-action';
        window.Toast.question({
            title,
            message,
            timeout: 0,
            close: false,
            overlay: true,
            position: 'center',
            zindex: 99999,
            buttons: [
                [`<button type="button" class="${btnClass}"><b>${confirmText}</b></button>`, (instance) => {
                    if (instance && typeof instance.hide === 'function') instance.hide();
                    if (typeof onConfirm === 'function') onConfirm();
                }, true],
                ['<button type="button" class="cca-btn-confirm-action cancel">Cancel</button>', (instance) => {
                    if (instance && typeof instance.hide === 'function') instance.hide();
                    if (typeof options.onCancel === 'function') options.onCancel();
                }],
            ],
        });
        return;
    }

    // Native browser fallback if Toast is unavailable
    if (window.confirm(message)) {
        if (typeof onConfirm === 'function') onConfirm();
    }
};

/* --- Global Form Action Confirmation via [data-confirm] --- */
export function initActionConfirmation() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form || !(form instanceof HTMLFormElement)) return;
        const confirmMsg = form.dataset.confirm;
        if (confirmMsg && form.dataset.ccaActionConfirmed !== 'true') {
            e.preventDefault();
            e.stopImmediatePropagation();
            window.ccaConfirmAction({
                title: form.dataset.confirmTitle || 'Confirm Action',
                message: confirmMsg,
                confirmText: form.dataset.confirmBtn || 'Yes, Proceed',
                confirmStyle: form.dataset.confirmType || 'primary',
                onConfirm: () => {
                    form.dataset.ccaActionConfirmed = 'true';
                    form.submit();
                }
            });
        }
    }, true);
}

/* --- Universal Double-Submit & Doherty Spinner Guard --- */
export function initDoubleSubmitGuard() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form || !(form instanceof HTMLFormElement)) return;

        // Skip GET filter or search forms
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') return;

        // Skip forms explicitly opted out
        if (form.hasAttribute('data-no-disable')) return;

        // Block duplicate submissions
        if (form.dataset.submitting === 'true') {
            e.preventDefault();
            e.stopImmediatePropagation();
            return false;
        }

        if (e.defaultPrevented) return;

        const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitBtn && !submitBtn.disabled) {
            form.dataset.submitting = 'true';

            setTimeout(() => {
                submitBtn.disabled = true;
                submitBtn.classList.add('btn-loading');

                const origWidth = submitBtn.offsetWidth;
                if (origWidth > 0) {
                    submitBtn.style.minWidth = `${origWidth}px`;
                }

                if (!submitBtn.querySelector('.cca-spinner-inline')) {
                    const spinner = document.createElement('span');
                    spinner.className = 'cca-spinner-inline';
                    spinner.setAttribute('role', 'status');
                    spinner.setAttribute('aria-hidden', 'true');
                    submitBtn.prepend(spinner);
                }
            }, 20);
        }
    }, false);

    // Reset forms and buttons if user navigates back using browser Back button (BFCache)
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-submitting="true"]').forEach(f => {
            delete f.dataset.submitting;
            const btn = f.querySelector('button[type="submit"].btn-loading, input[type="submit"].btn-loading');
            if (btn) {
                btn.disabled = false;
                btn.classList.remove('btn-loading');
                const spinner = btn.querySelector('.cca-spinner-inline');
                if (spinner) spinner.remove();
            }
        });
    });
}

/* --- Navbar Scroll Effect --- */
function initNavbar() {
    const navbar = document.querySelector('.navbar');
    if (!navbar) return;

    const updateNavbar = () => {
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    };

    window.addEventListener('scroll', updateNavbar, { passive: true });
    updateNavbar();
}

/* --- Mobile Menu Toggle --- */
function initMobileMenu() {
    const toggle = document.querySelector('.nav-toggle');
    const navLinks = document.querySelector('.nav-links');
    const backdrop = document.querySelector('.nav-backdrop');
    const closeBtn = document.getElementById('nav-drawer-close');

    if (!toggle || !navLinks) return;
    if (toggle.dataset.drawerBound === 'true') return;
    toggle.dataset.drawerBound = 'true';

    function openMenu() {
        toggle.classList.add('active');
        toggle.setAttribute('aria-expanded', 'true');
        navLinks.classList.add('active');
        navLinks.setAttribute('aria-hidden', 'false');
        if (backdrop) {
            backdrop.classList.add('active');
            backdrop.setAttribute('aria-hidden', 'false');
        }
        document.body.classList.add('menu-open', 'nav-drawer-open');

        // Accessibility: set focus inside drawer
        if (closeBtn) {
            setTimeout(() => closeBtn.focus(), 50);
        }
    }

    function closeMenu() {
        toggle.classList.remove('active');
        toggle.setAttribute('aria-expanded', 'false');
        navLinks.classList.remove('active');
        navLinks.setAttribute('aria-hidden', 'true');
        if (backdrop) {
            backdrop.classList.remove('active');
            backdrop.setAttribute('aria-hidden', 'true');
        }
        document.body.classList.remove('menu-open', 'nav-drawer-open');

        // Restore focus to toggle button
        toggle.focus();
    }

    toggle.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopImmediatePropagation();
        if (navLinks.classList.contains('active')) {
            closeMenu();
        } else {
            openMenu();
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopImmediatePropagation();
            closeMenu();
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', (e) => {
            e.preventDefault();
            closeMenu();
        });
    }

    // Close menu on link click
    navLinks.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => {
            closeMenu();
        });
    });

    // Close menu on outside click
    document.addEventListener('click', (e) => {
        if (!toggle.contains(e.target) && !navLinks.contains(e.target)) {
            if (navLinks.classList.contains('active')) {
                closeMenu();
            }
        }
    });

    // Close menu on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && navLinks.classList.contains('active')) {
            closeMenu();
        }
    });
}

/* --- Scroll Reveal Animation --- */
function initScrollReveal() {
    const elements = document.querySelectorAll('.reveal');
    if (elements.length === 0) return;

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.classList.add('visible');
                    }, index * 100);
                    observer.unobserve(entry.target);
                }
            });
        },
        {
            threshold: 0.15,
            rootMargin: '0px 0px -50px 0px',
        }
    );

    elements.forEach(el => observer.observe(el));
}

/* --- Animated Counters --- */
function initCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    if (counters.length === 0) return;

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.5 }
    );

    counters.forEach(counter => observer.observe(counter));
}

function animateCounter(el) {
    const target = parseInt(el.dataset.counter);
    const suffix = el.dataset.suffix || '';
    const duration = 2000;
    const step = target / (duration / 16);
    let current = 0;

    const update = () => {
        current += step;
        if (current >= target) {
            el.textContent = target + suffix;
            return;
        }
        el.textContent = Math.floor(current) + suffix;
        requestAnimationFrame(update);
    };

    requestAnimationFrame(update);
}

/* --- Smooth Scroll --- */
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start',
                });
            }
        });
    });
}

/* ==========================================================================
   GLOBAL LOGOUT CONFIRMATION (RESPONSIVE ACROSS ALL SCREENS)
   Ensures the custom confirmation modal triggers and is completely visible
   on any screen device (desktop, tablet, mobile sheet, public navbar, portal topbar).
   ========================================================================== */
let isLoggingOut = false;

export function initLogoutConfirmation() {
    window.ccaConfirmLogout = function(targetForm) {
        if (isLoggingOut) return;

        // 1. Dismiss any mobile slide-up sheets, scrims, or navigation drawers
        document.body.classList.remove('portal-sheet-open', 'public-sheet-open', 'nav-drawer-open', 'menu-open');
        const portalSheet = document.getElementById('portalSheet');
        const portalScrim = document.getElementById('portalScrim');
        if (portalSheet) portalSheet.classList.remove('active');
        if (portalScrim) portalScrim.classList.remove('active');

        const publicSheet = document.getElementById('publicSheet');
        const publicScrim = document.getElementById('publicScrim');
        if (publicSheet) publicSheet.classList.remove('active');
        if (publicScrim) publicScrim.classList.remove('active');

        const navLinks = document.getElementById('nav-links');
        const navBackdrop = document.getElementById('nav-backdrop');
        const navToggle = document.getElementById('nav-toggle');
        if (navLinks) {
            navLinks.classList.remove('active');
            navLinks.setAttribute('aria-hidden', 'true');
        }
        if (navBackdrop) navBackdrop.classList.remove('active');
        if (navToggle) {
            navToggle.classList.remove('active');
            navToggle.setAttribute('aria-expanded', 'false');
        }

        const resolveForm = () => {
            if (targetForm && typeof targetForm.submit === 'function') return targetForm;
            return document.getElementById('logout-form') ||
                   document.getElementById('ccaPublicLogoutForm') ||
                   document.getElementById('navbar-logout-form') ||
                   document.querySelector('form[action*="/logout"]') ||
                   document.querySelector('form[action$="logout"]');
        };

        const doSubmit = () => {
            if (isLoggingOut) return;
            isLoggingOut = true;

            const form = resolveForm();
            if (form) {
                form.dataset.ccaConfirmed = 'true';
                HTMLFormElement.prototype.submit.call(form);
            } else {
                const fallbackForm = document.createElement('form');
                fallbackForm.method = 'POST';
                fallbackForm.action = '/logout';
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) {
                    const tokenInput = document.createElement('input');
                    tokenInput.type = 'hidden';
                    tokenInput.name = '_token';
                    tokenInput.value = csrfMeta.getAttribute('content') || '';
                    fallbackForm.appendChild(tokenInput);
                }
                document.body.appendChild(fallbackForm);
                HTMLFormElement.prototype.submit.call(fallbackForm);
            }
        };

        // Use custom CCA Toast question modal
        try {
            const toastApi = window.Toast || window.iziToast;
            if (toastApi && typeof toastApi.question === 'function') {
                toastApi.question({
                    id: 'cca-logout-confirm-modal',
                    type: 'logout',
                    title: 'Sign Out Confirmation',
                    message: 'Are you sure you want to end your current session and log out?',
                    buttons: [
                        ['<button type="button" class="cca-btn-confirm-action danger"><b>Yes, Log Out</b></button>', (instance) => {
                            if (instance && typeof instance.hide === 'function') instance.hide();
                            doSubmit();
                        }, true],
                        ['<button type="button" class="cca-btn-confirm-action cancel">Cancel</button>', (instance) => {
                            if (instance && typeof instance.hide === 'function') instance.hide();
                        }],
                    ],
                });
                return;
            }
        } catch (err) {
            console.warn('Toast confirmation error, falling back to confirm():', err);
        }

        // Native fallback
        if (window.confirm('Are you sure you want to log out of your session?')) {
            doSubmit();
        }
    };

    // Global listener for forms submitting to /logout
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form || !(form instanceof HTMLFormElement)) return;
        const action = form.getAttribute('action') || '';
        if (action.includes('/logout') || action.endsWith('logout')) {
            if (form.dataset.ccaConfirmed === 'true') {
                return;
            }
            e.preventDefault();
            e.stopImmediatePropagation();
            window.ccaConfirmLogout(form);
        }
    }, true);

    // Global click delegate for all logout buttons across any screen
    document.addEventListener('click', (e) => {
        const logoutTrigger = e.target.closest('#logout-btn, #portalSheetLogoutBtn, #ccaPublicLogoutBtn, .logout-btn, .portal-sheet-btn.danger, .cca-public-sheet-btn.danger, .btn-logout, [data-cca-logout]');
        if (logoutTrigger) {
            const parentForm = logoutTrigger.closest('form');
            if (parentForm && parentForm.dataset.ccaConfirmed === 'true') {
                return;
            }
            e.preventDefault();
            e.stopImmediatePropagation();
            window.ccaConfirmLogout(parentForm);
        }
    }, true);
}

