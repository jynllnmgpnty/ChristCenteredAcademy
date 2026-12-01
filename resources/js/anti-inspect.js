/**
 * CCA Website — Anti-Inspect Guard
 *
 * Scope  : Public website visitors only.
 * Purpose: Deter casual inspection of source/styles by regular visitors.
 *          Bypassed entirely when:
 *          1. The user is a logged-in admin (role === 'admin' or admin_role set).
 *          2. The page is loaded inside an iframe / CMS preview (window.self !== window.top).
 *          3. The page URL includes ?cms_preview=1 or ?preview=1.
 *          4. The page is in an authenticated portal (dashboard.blade.php).
 *
 * Compiled + obfuscated by build-production.js (Terser + javascript-obfuscator).
 */
(function () {
    'use strict';

    /**
     * Determine if anti-inspect protection should be bypassed.
     * Returns true for logged-in administrators and embedded CMS preview contexts.
     */
    function shouldBypass() {
        // 1. Check window.__CCA_AUTH__ configuration object
        try {
            if (window.__CCA_AUTH__ && (window.__CCA_AUTH__.isAdmin === true || window.__CCA_AUTH__.role === 'admin')) {
                return true;
            }
        } catch (e) {}

        // 2. Check meta tags injected for authenticated admins
        try {
            var metaAdmin = document.querySelector('meta[name="cca-is-admin"][content="1"], meta[name="cca-user-role"][content="admin"]');
            if (metaAdmin) {
                return true;
            }
        } catch (e) {}

        // 3. Check body or root dataset
        try {
            if (document.body && (document.body.dataset.userRole === 'admin' || document.body.dataset.isAdmin === 'true')) {
                return true;
            }
            if (document.documentElement && (document.documentElement.dataset.userRole === 'admin' || document.documentElement.dataset.isAdmin === 'true')) {
                return true;
            }
        } catch (e) {}

        // 4. Check if running inside an iframe (e.g. CMS Full Page Preview)
        try {
            if (window.self !== window.top) {
                return true;
            }
        } catch (e) {
            // Cross-origin iframe frame-ancestor exception; bypass guard
            return true;
        }

        // 5. Check URL query string for CMS preview flags
        try {
            if (window.location && window.location.search) {
                var params = new URLSearchParams(window.location.search);
                if (params.has('cms_preview') || params.has('preview')) {
                    return true;
                }
            }
        } catch (e) {}

        return false;
    }

    // If already confirmed admin or preview, do not attach any guards
    if (shouldBypass()) {
        return;
    }

    /* ─── 1. Disable Right-Click Context Menu ─────────────────────────────── */
    document.addEventListener('contextmenu', function (e) {
        if (shouldBypass()) return true;
        e.preventDefault();
        return false;
    });

    /* ─── 2. Disable Text Selection ──────────────────────────────────────── */
    document.addEventListener('selectstart', function (e) {
        if (shouldBypass()) return true;
        // Allow selection inside inputs, textareas, and contenteditable
        var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || (e.target && e.target.isContentEditable)) {
            return true;
        }
        e.preventDefault();
        return false;
    });

    /* ─── 3. Keyboard Shortcut Blocks ────────────────────────────────────── */
    document.addEventListener('keydown', function (e) {
        if (shouldBypass()) return true;
        var ctrl  = e.ctrlKey || e.metaKey;   // Windows Ctrl / Mac Cmd
        var shift = e.shiftKey;
        var key   = (e.key || '').toUpperCase();
        var code  = e.keyCode || e.which;

        // F12
        if (code === 123) {
            e.preventDefault();
            return false;
        }

        // Ctrl+Shift+I  (Elements / Inspector)
        // Ctrl+Shift+J  (Console)
        // Ctrl+Shift+C  (Pick element)
        if (ctrl && shift && (key === 'I' || key === 'J' || key === 'C')) {
            e.preventDefault();
            return false;
        }

        // Ctrl+U  (View Page Source)
        if (ctrl && key === 'U') {
            e.preventDefault();
            return false;
        }

        // Ctrl+S  (Save page / source)
        if (ctrl && key === 'S') {
            e.preventDefault();
            return false;
        }

        // Ctrl+P  (Print — exposes markup)
        if (ctrl && key === 'P') {
            e.preventDefault();
            return false;
        }
    });

    /* ─── 4. Disable image drag ──────────────────────────────────────────── */
    document.addEventListener('dragstart', function (e) {
        if (shouldBypass()) return true;
        if (e.target && e.target.tagName === 'IMG') {
            e.preventDefault();
            return false;
        }
    });

}());
