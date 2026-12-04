/**
 * portal_dom.js — utilidades DOM compatibles con CSP (portal público)
 */
(function (global) {
    'use strict';

    function closeModalById(id) {
        if (!id) return;
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    }

    function openModalById(id, display) {
        if (!id) return;
        const el = document.getElementById(id);
        if (el) el.style.display = display || 'flex';
    }

    function refreshCaptcha(imgId) {
        const img = document.getElementById(imgId);
        if (img) img.src = 'includes/captcha.php?v=' + Date.now();
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.body.addEventListener('click', (e) => {
            const closeEl = e.target.closest('[data-modal-close]');
            if (closeEl) {
                closeModalById(closeEl.getAttribute('data-modal-close'));
                return;
            }
            const openEl = e.target.closest('[data-modal-open]');
            if (openEl) {
                openModalById(openEl.getAttribute('data-modal-open'));
                return;
            }
            const capBtn = e.target.closest('[data-captcha-refresh]');
            if (capBtn) {
                refreshCaptcha(capBtn.getAttribute('data-captcha-refresh'));
                return;
            }
            const navLink = e.target.closest('[data-nav-href]');
            if (navLink) {
                const href = navLink.getAttribute('data-nav-href');
                if (href) global.location.href = href;
            }
        });
    });

    global.portalCloseModal = closeModalById;
    global.portalOpenModal = openModalById;
    global.portalRefreshCaptcha = refreshCaptcha;
})(window);
