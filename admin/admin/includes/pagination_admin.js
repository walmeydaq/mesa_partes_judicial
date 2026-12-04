/**
 * Paginación reutilizable para módulos admin.
 * Requiere estilos .admin-pagination* en admin.css.
 *
 * Contrato JSON sugerido: total_items, per_page, page, total_pages, data
 *
 * Ejemplo:
 *   <script src="../../includes/pagination_admin.js?v=..." defer></script>
 *   AdminPagination.render(document.getElementById('pagination-container'), {
 *     currentPage: res.page, totalPages: res.total_pages, totalItems: res.total_items, perPage: res.per_page,
 *     onPageChange: (p) => cargar(p), onPerPageChange: (n) => { perPage = n; cargar(1); }
 *   });
 */
(function (global) {
    'use strict';

    const DEFAULT_ALLOWED = [15, 25, 50, 100];

    /**
     * @param {number} current
     * @param {number} total
     * @param {number} delta
     * @returns {(number|string)[]}
     */
    function buildPageList(current, total, delta) {
        if (total <= 1) return [1];
        const range = [];
        for (let i = 1; i <= total; i++) {
            if (i === 1 || i === total || (i >= current - delta && i <= current + delta)) {
                range.push(i);
            }
        }
        const out = [];
        let l = 0;
        for (const i of range) {
            if (l) {
                if (i - l === 2) {
                    out.push(l + 1);
                } else if (i - l !== 1) {
                    out.push('ellipsis');
                }
            }
            out.push(i);
            l = i;
        }
        return out;
    }

    /**
     * @param {HTMLElement|null} container
     * @param {object} options
     * @param {number} options.currentPage
     * @param {number} options.totalPages
     * @param {number} options.totalItems
     * @param {number} options.perPage
     * @param {(page:number)=>void} options.onPageChange
     * @param {(perPage:number)=>void} [options.onPerPageChange]
     * @param {number[]} [options.allowedPerPage]
     * @param {number} [options.windowSize]
     */
    function render(container, options) {
        if (!container || !options || typeof options.onPageChange !== 'function') {
            return;
        }

        const currentPage = Math.max(1, parseInt(String(options.currentPage), 10) || 1);
        const totalPages = Math.max(1, parseInt(String(options.totalPages), 10) || 1);
        const totalItems = Math.max(0, parseInt(String(options.totalItems), 10) || 0);
        const perPage = Math.max(1, parseInt(String(options.perPage), 10) || 10);
        const allowed = Array.isArray(options.allowedPerPage) && options.allowedPerPage.length
            ? options.allowedPerPage.map((n) => parseInt(String(n), 10)).filter((n) => n > 0)
            : DEFAULT_ALLOWED;
        const windowSize = Math.max(0, parseInt(String(options.windowSize ?? 2), 10) || 2);
        const onPerPageChange = typeof options.onPerPageChange === 'function' ? options.onPerPageChange : null;

        container.innerHTML = '';
        container.classList.add('admin-pagination-root');

        if (totalItems === 0) {
            container.innerHTML = '';
            container.classList.remove('admin-pagination-root');
            return;
        }

        const bar = document.createElement('div');
        bar.className = 'pagination-area admin-pagination-bar';

        const left = document.createElement('div');
        left.className = 'admin-pagination-left';

        const info = document.createElement('div');
        info.className = 'pagination-info admin-pagination-info';
        const from = (currentPage - 1) * perPage + 1;
        const to = Math.min(totalItems, currentPage * perPage);
        info.innerHTML =
            'Mostrando <span>' +
            from +
            '</span>–<span>' +
            to +
            '</span> de <span>' +
            totalItems +
            '</span> registros';

        const perWrap = document.createElement('div');
        perWrap.className = 'admin-pagination-per-wrap';
        const perLabel = document.createElement('label');
        perLabel.className = 'admin-pagination-per-label';
        perLabel.setAttribute('for', 'admin-pagination-per-select');
        perLabel.textContent = 'Por página';
        const perSelect = document.createElement('select');
        perSelect.id = 'admin-pagination-per-select';
        perSelect.className = 'filter-input admin-pagination-per-select';
        allowed.forEach((n) => {
            const opt = document.createElement('option');
            opt.value = String(n);
            opt.textContent = String(n);
            if (n === perPage) opt.selected = true;
            perSelect.appendChild(opt);
        });
        perSelect.addEventListener('change', () => {
            const v = parseInt(perSelect.value, 10);
            if (onPerPageChange) onPerPageChange(v);
        });

        perWrap.appendChild(perLabel);
        perWrap.appendChild(perSelect);
        left.appendChild(info);
        left.appendChild(perWrap);

        const right = document.createElement('div');
        right.className = 'pagination-buttons admin-pagination-nav';

        const mkBtn = (label, iconClass, pageOrNull, disabled, isActive) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'admin-pagination-btn' + (isActive ? ' is-active' : '');
            btn.disabled = disabled;
            if (iconClass) {
                const i = document.createElement('i');
                i.className = iconClass;
                btn.appendChild(i);
                btn.title = label;
            } else {
                btn.textContent = label;
            }
            if (pageOrNull !== null && !disabled) {
                btn.addEventListener('click', () => options.onPageChange(pageOrNull));
            }
            return btn;
        };

        const firstDisabled = currentPage <= 1;
        const lastDisabled = currentPage >= totalPages;

        right.appendChild(mkBtn('Primera página', 'fas fa-angles-left', 1, firstDisabled, false));
        right.appendChild(mkBtn('Anterior', 'fas fa-angle-left', currentPage - 1, firstDisabled, false));

        const list = buildPageList(currentPage, totalPages, windowSize);
        list.forEach((item) => {
            if (item === 'ellipsis') {
                const span = document.createElement('span');
                span.className = 'admin-pagination-ellipsis';
                span.textContent = '…';
                span.setAttribute('aria-hidden', 'true');
                right.appendChild(span);
            } else {
                const p = item;
                right.appendChild(mkBtn(String(p), '', p, p === currentPage, p === currentPage));
            }
        });

        right.appendChild(mkBtn('Siguiente', 'fas fa-angle-right', currentPage + 1, lastDisabled, false));
        right.appendChild(mkBtn('Última página', 'fas fa-angles-right', totalPages, lastDisabled, false));

        bar.appendChild(left);
        bar.appendChild(right);
        container.appendChild(bar);
    }

    /**
     * @param {HTMLElement|null} container
     * @param {object} json Respuesta API: page, total_pages, total_items|total, per_page|limit
     * @param {object} handlers
     * @param {(page:number)=>void} handlers.onPageChange
     * @param {(perPage:number)=>void} handlers.onPerPageChange
     * @param {number} [handlers.fallbackPerPage]
     */
    function renderFromResponse(container, json, handlers) {
        if (!handlers || typeof handlers.onPageChange !== 'function') {
            return null;
        }
        const fallbackPerPage = Math.max(1, parseInt(String(handlers.fallbackPerPage ?? DEFAULT_ALLOWED[0]), 10) || DEFAULT_ALLOWED[0]);
        const totalItems = Math.max(0, parseInt(String(json.total_items ?? json.total ?? 0), 10) || 0);
        const perPage = Math.max(1, parseInt(String(json.per_page ?? json.limit ?? fallbackPerPage), 10) || fallbackPerPage);
        const totalPages = Math.max(1, parseInt(String(json.total_pages ?? (Math.ceil(totalItems / perPage) || 1)), 10) || 1);
        const currentPage = Math.max(1, parseInt(String(json.page ?? json.current ?? 1), 10) || 1);
        render(container, {
            currentPage,
            totalPages,
            totalItems,
            perPage,
            allowedPerPage: DEFAULT_ALLOWED,
            onPageChange: handlers.onPageChange,
            onPerPageChange: typeof handlers.onPerPageChange === 'function' ? handlers.onPerPageChange : null,
        });
        return { currentPage, perPage, totalPages, totalItems };
    }

    global.AdminPagination = { render, renderFromResponse, DEFAULT_ALLOWED };
})(typeof window !== 'undefined' ? window : globalThis);
