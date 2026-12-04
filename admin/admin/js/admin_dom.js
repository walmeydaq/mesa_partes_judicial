/**
 * admin_dom.js — utilidades DOM compatibles con CSP (sin handlers inline)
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
            }
        });
    });

    global.adminCloseModal = closeModalById;
    global.adminOpenModal = openModalById;
})(window);
