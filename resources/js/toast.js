/**
 * Christ Centered Academy — Modern Toast Notification System
 * Bespoke Glassmorphism, Micro-animations, and Universal Compatibility
 */

class CcaToastManager {
    constructor() {
        this.container = null;
        this.toasts = new Map();
        this.defaultTimeout = 4500;
        this.initContainer();
    }

    /**
     * Ensure the floating toast container exists in the DOM
     */
    initContainer() {
        if (typeof document === 'undefined') return;

        let existing = document.getElementById('cca-toast-container');
        if (!existing) {
            existing = document.createElement('div');
            existing.id = 'cca-toast-container';
            existing.className = 'cca-toast-container';
            document.body.appendChild(existing);
        }
        this.container = existing;
    }

    /**
     * SVGs for icons matching Lucide style
     */
    getIconSvg(type) {
        switch (type) {
            case 'success':
                return `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>`;
            case 'error':
            case 'danger':
                return `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`;
            case 'warning':
                return `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
            case 'question':
                return `<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
            case 'logout':
                return `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>`;
            case 'info':
            default:
                return `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>`;
        }
    }

    /**
     * Show a toast message
     */
    show(options = {}) {
        this.initContainer();

        // Standardize parameters
        let type = options.type || options.color || 'info';
        if (type === 'green') type = 'success';
        if (type === 'red') type = 'error';
        if (type === 'yellow') type = 'warning';
        if (type === 'blue') type = 'info';

        const title = options.title || '';
        const message = options.message || '';
        const timeout = options.timeout !== undefined ? options.timeout : (type === 'error' ? 6000 : this.defaultTimeout);
        const showProgress = options.progressBar !== false;
        const id = 'toast_' + Math.random().toString(36).substring(2, 11);

        const toastEl = document.createElement('div');
        toastEl.className = `cca-toast cca-toast-${type}`;
        toastEl.id = id;
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'polite');

        const iconSvg = this.getIconSvg(type);

        toastEl.innerHTML = `
            <div class="cca-toast-content">
                <div class="cca-toast-icon">
                    ${iconSvg}
                </div>
                <div class="cca-toast-body">
                    ${title ? `<h5 class="cca-toast-title">${escapeHtml(title)}</h5>` : ''}
                    <p class="cca-toast-message">${escapeHtml(message)}</p>
                </div>
                <button type="button" class="cca-toast-close" aria-label="Dismiss notification">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            ${showProgress && timeout > 0 ? `<div class="cca-toast-progress"><div class="cca-toast-progress-bar" style="animation-duration: ${timeout}ms;"></div></div>` : ''}
        `;

        // Prepend to show newest at the top
        this.container.appendChild(toastEl);

        // Entrance animation
        requestAnimationFrame(() => {
            toastEl.classList.add('cca-toast-show');
        });

        // Close button click handler
        const closeBtn = toastEl.querySelector('.cca-toast-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.dismiss(toastEl, options);
            });
        }

        // Timer handling with hover pause
        let timer = null;
        let remaining = timeout;
        let startTime = Date.now();
        const progressBar = toastEl.querySelector('.cca-toast-progress-bar');

        const startTimer = () => {
            if (timeout <= 0) return;
            startTime = Date.now();
            if (progressBar) {
                progressBar.style.animationPlayState = 'running';
            }
            timer = setTimeout(() => {
                this.dismiss(toastEl, options);
            }, remaining);
        };

        const pauseTimer = () => {
            if (timer) {
                clearTimeout(timer);
                remaining -= Date.now() - startTime;
                if (progressBar) {
                    progressBar.style.animationPlayState = 'paused';
                }
            }
        };

        toastEl.addEventListener('mouseenter', pauseTimer);
        toastEl.addEventListener('mouseleave', startTimer);

        if (options.closeOnClick !== false) {
            toastEl.addEventListener('click', () => {
                this.dismiss(toastEl, options);
            });
        }

        startTimer();
        this.toasts.set(id, { element: toastEl, timer });

        // Limit concurrent toasts
        const allToasts = this.container.querySelectorAll('.cca-toast');
        if (allToasts.length > 5) {
            this.dismiss(allToasts[0]);
        }

        return id;
    }

    /**
     * Dismiss a toast with smooth slide & fade animation
     */
    dismiss(toastEl, options = {}) {
        if (!toastEl || toastEl.classList.contains('cca-toast-hiding')) return;

        if (typeof options.onClosing === 'function') {
            options.onClosing(this, toastEl);
        }

        toastEl.classList.remove('cca-toast-show');
        toastEl.classList.add('cca-toast-hiding');

        setTimeout(() => {
            if (toastEl.id && this.toasts.has(toastEl.id)) {
                const data = this.toasts.get(toastEl.id);
                if (data && data.timer) clearTimeout(data.timer);
                this.toasts.delete(toastEl.id);
            }
            if (toastEl.parentNode) {
                toastEl.parentNode.removeChild(toastEl);
            }
            if (typeof options.onClosed === 'function') {
                options.onClosed(this, toastEl);
            }
        }, 300);
    }

    success(optsOrMsg, title, extra = {}) {
        const opts = typeof optsOrMsg === 'object' ? optsOrMsg : { message: optsOrMsg, title, ...extra };
        opts.type = 'success';
        return this.show(opts);
    }

    error(optsOrMsg, title, extra = {}) {
        const opts = typeof optsOrMsg === 'object' ? optsOrMsg : { message: optsOrMsg, title, ...extra };
        opts.type = 'error';
        return this.show(opts);
    }

    warning(optsOrMsg, title, extra = {}) {
        const opts = typeof optsOrMsg === 'object' ? optsOrMsg : { message: optsOrMsg, title, ...extra };
        opts.type = 'warning';
        return this.show(opts);
    }

    info(optsOrMsg, title, extra = {}) {
        const opts = typeof optsOrMsg === 'object' ? optsOrMsg : { message: optsOrMsg, title, ...extra };
        opts.type = 'info';
        return this.show(opts);
    }

    /**
     * Question / Confirmation Modal (100% replacement for iziToast.question)
     */
    question(options = {}) {
        const title = options.title || 'Are you sure?';
        const message = options.message || '';
        const iconType = options.type || options.iconType || 'question';
        const iconSvg = options.icon || this.getIconSvg(iconType);
        const iconClass = (iconType === 'logout' || iconType === 'error' || iconType === 'danger') ? 'cca-confirm-icon-wrapper danger' : 'cca-confirm-icon-wrapper';

        // Create modal overlay
        const overlay = document.createElement('div');
        overlay.className = 'cca-modal-overlay';
        overlay.id = options.id || 'cca-confirm-modal';

        const modal = document.createElement('div');
        modal.className = 'cca-confirm-card';
        modal.innerHTML = `
            <div class="${iconClass}">
                ${iconSvg}
            </div>
            <h4 class="cca-confirm-title">${escapeHtml(title)}</h4>
            <p class="cca-confirm-message">${escapeHtml(message)}</p>
            <div class="cca-confirm-actions" id="cca-confirm-btn-container"></div>
        `;

        overlay.appendChild(modal);
        document.body.appendChild(overlay);

        // Entrance
        requestAnimationFrame(() => {
            overlay.classList.add('cca-modal-show');
        });

        const closeConfirm = () => {
            overlay.classList.remove('cca-modal-show');
            overlay.classList.add('cca-modal-hide');
            setTimeout(() => {
                if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
            }, 250);
        };

        const btnContainer = modal.querySelector('#cca-confirm-btn-container');

        if (Array.isArray(options.buttons) && options.buttons.length > 0) {
            options.buttons.forEach(([btnHtml, callback, isPrimary]) => {
                const btnWrapper = document.createElement('div');
                btnWrapper.innerHTML = btnHtml;
                const btn = btnWrapper.firstElementChild || document.createElement('button');

                const existingClass = btn.className || '';
                if (existingClass.includes('danger')) {
                    btn.className = 'cca-btn-confirm-action danger';
                } else if (existingClass.includes('cancel')) {
                    btn.className = 'cca-btn-confirm-action cancel';
                } else if (!existingClass || existingClass.includes('cca-btn-confirm-action')) {
                    btn.className = isPrimary ? 'btn btn-navy cca-btn-confirm-action' : 'btn btn-outline-navy cca-btn-confirm-action';
                }

                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (typeof callback === 'function') {
                        callback({ hide: closeConfirm }, modal);
                    } else {
                        closeConfirm();
                    }
                });
                btnContainer.appendChild(btn);
            });
        } else {
            // Default buttons
            const yesBtn = document.createElement('button');
            yesBtn.className = 'btn btn-navy cca-btn-confirm-action';
            yesBtn.textContent = 'Yes, Proceed';
            yesBtn.addEventListener('click', () => {
                if (typeof options.onConfirm === 'function') options.onConfirm();
                closeConfirm();
            });

            const cancelBtn = document.createElement('button');
            cancelBtn.className = 'btn btn-outline-navy cca-btn-confirm-action';
            cancelBtn.textContent = 'Cancel';
            cancelBtn.addEventListener('click', () => {
                if (typeof options.onCancel === 'function') options.onCancel();
                closeConfirm();
            });

            btnContainer.appendChild(yesBtn);
            btnContainer.appendChild(cancelBtn);
        }

        // Overlay click outside dismissal
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                closeConfirm();
            }
        });

        // Escape key dismissal
        const handleKeyDown = (e) => {
            if (e.key === 'Escape') {
                closeConfirm();
                document.removeEventListener('keydown', handleKeyDown);
            }
        };
        document.addEventListener('keydown', handleKeyDown);
    }

    settings(opts) {
        if (opts.timeout) this.defaultTimeout = opts.timeout;
    }

    hide(instance, toastEl) {
        if (toastEl) this.dismiss(toastEl);
    }

    destroy() {
        if (this.container) {
            this.container.innerHTML = '';
        }
    }
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

const Toast = new CcaToastManager();

export default Toast;
