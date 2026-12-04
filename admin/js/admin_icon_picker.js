/**
 * Selector modal de iconos Font Awesome (clase fa-* sin prefijo fas/fa-solid).
 * Uso: AdminIconPicker.bind({ input, preview, trigger, onChange })
 */
(function (global) {
    'use strict';

    const ICON_GROUPS = [
        {
            label: 'Rubros y oficios',
            icons: [
                'fa-store', 'fa-shop', 'fa-basket-shopping', 'fa-cart-shopping', 'fa-bag-shopping',
                'fa-utensils', 'fa-burger', 'fa-pizza-slice', 'fa-mug-hot', 'fa-mug-saucer',
                'fa-wine-glass', 'fa-beer-mug-empty', 'fa-martini-glass', 'fa-ice-cream', 'fa-bread-slice',
                'fa-fish', 'fa-drumstick-bite', 'fa-apple-whole', 'fa-lemon', 'fa-pepper-hot',
                'fa-car', 'fa-car-side', 'fa-motorcycle', 'fa-taxi', 'fa-bus', 'fa-truck',
                'fa-gas-pump', 'fa-oil-can', 'fa-gears', 'fa-wrench', 'fa-screwdriver-wrench',
                'fa-hammer', 'fa-helmet-safety', 'fa-paint-roller', 'fa-brush', 'fa-trowel',
                'fa-stethoscope', 'fa-user-doctor', 'fa-hospital', 'fa-pills', 'fa-kit-medical',
                'fa-tooth', 'fa-heart-pulse', 'fa-eye', 'fa-spa', 'fa-scissors',
                'fa-graduation-cap', 'fa-school', 'fa-chalkboard-user', 'fa-book', 'fa-book-open',
                'fa-shirt', 'fa-vest', 'fa-glasses', 'fa-ring', 'fa-gem',
                'fa-house', 'fa-building', 'fa-key', 'fa-bed', 'fa-couch', 'fa-warehouse',
                'fa-laptop', 'fa-computer', 'fa-mobile-screen', 'fa-print', 'fa-camera', 'fa-wifi',
                'fa-gavel', 'fa-scale-balanced', 'fa-briefcase', 'fa-handshake', 'fa-users',
                'fa-paw', 'fa-dog', 'fa-cat', 'fa-seedling', 'fa-leaf', 'fa-tree', 'fa-tractor',
                'fa-dumbbell', 'fa-futbol', 'fa-person-running', 'fa-bicycle',
                'fa-bolt', 'fa-plug', 'fa-faucet-drip', 'fa-fire-burner',
                'fa-box', 'fa-boxes-stacked', 'fa-industry', 'fa-recycle', 'fa-broom',
                'fa-music', 'fa-guitar', 'fa-film', 'fa-tv', 'fa-gamepad',
                'fa-hotel', 'fa-umbrella-beach', 'fa-plane', 'fa-ship',
                'fa-gift', 'fa-cake-candles', 'fa-baby', 'fa-child',
                'fa-church', 'fa-place-of-worship', 'fa-landmark',
            ],
        },
        {
            label: 'Cuenta y usuario',
            icons: [
                'fa-user', 'fa-user-cog', 'fa-user-secret', 'fa-user-slash', 'fa-id-card',
                'fa-envelope', 'fa-lock', 'fa-key', 'fa-shield-halved', 'fa-right-from-bracket',
            ],
        },
        {
            label: 'Comercio y pedidos',
            icons: [
                'fa-store', 'fa-shopping-bag', 'fa-shopping-cart', 'fa-bag-shopping', 'fa-wallet',
                'fa-coins', 'fa-credit-card', 'fa-receipt', 'fa-truck', 'fa-box', 'fa-box-open',
            ],
        },
        {
            label: 'Contenido y social',
            icons: [
                'fa-heart', 'fa-star', 'fa-newspaper', 'fa-comment', 'fa-comment-dots', 'fa-comments',
                'fa-thumbs-up', 'fa-share-nodes', 'fa-bookmark', 'fa-bell', 'fa-bullhorn',
            ],
        },
        {
            label: 'Directorio y guía',
            icons: [
                'fa-map', 'fa-map-location-dot', 'fa-location-dot', 'fa-map-marker-alt', 'fa-compass',
                'fa-landmark', 'fa-mountain-sun', 'fa-utensils', 'fa-hotel', 'fa-camera', 'fa-images',
            ],
        },
        {
            label: 'Eventos y sorteos',
            icons: [
                'fa-calendar', 'fa-calendar-alt', 'fa-calendar-days', 'fa-gift', 'fa-ticket',
                'fa-ticket-alt', 'fa-champagne-glasses', 'fa-music', 'fa-film',
            ],
        },
        {
            label: 'Trabajo y alertas',
            icons: [
                'fa-briefcase', 'fa-book-open', 'fa-rotate-left', 'fa-undo-alt', 'fa-triangle-exclamation',
                'fa-circle-exclamation', 'fa-circle-info', 'fa-clipboard-list', 'fa-list-check',
            ],
        },
        {
            label: 'General',
            icons: [
                'fa-house', 'fa-circle', 'fa-cog', 'fa-gear', 'fa-sliders', 'fa-chart-line',
                'fa-chart-pie', 'fa-database', 'fa-folder', 'fa-file', 'fa-link', 'fa-globe',
                'fa-phone', 'fa-mobile-screen', 'fa-wifi', 'fa-qrcode', 'fa-tag', 'fa-tags',
            ],
        },
    ];

    let modalEl = null;
    let searchEl = null;
    let gridEl = null;
    let activeInput = null;
    let activePreview = null;
    let activeOnChange = null;

    function normalizarIconoClase(raw, fallback) {
        var icon = String(raw || fallback || 'fa-circle').trim();
        icon = icon.replace(/^(fa[srlbd]?|fa-solid|fa-regular|fa-brands|fa-light|fa-thin)\s+/i, '');
        if (!/^fa-[a-z0-9-]+$/i.test(icon)) {
            icon = fallback || 'fa-circle';
        }
        return icon;
    }

    function allIcons() {
        var seen = {};
        var list = [];
        ICON_GROUPS.forEach(function (group) {
            group.icons.forEach(function (icon) {
                if (!seen[icon]) {
                    seen[icon] = true;
                    list.push(icon);
                }
            });
        });
        return list;
    }

    function actualizarPreview(previewEl, iconClass) {
        if (!previewEl) return;
        previewEl.className = 'fa-solid ' + normalizarIconoClase(iconClass);
    }

    function ensureModal() {
        if (modalEl) return;

        modalEl = document.createElement('div');
        modalEl.id = 'admin-icon-picker-modal';
        modalEl.className = 'modal';
        modalEl.setAttribute('role', 'dialog');
        modalEl.setAttribute('aria-modal', 'true');
        modalEl.setAttribute('aria-labelledby', 'admin-icon-picker-title');
        modalEl.innerHTML =
            '<div class="modal-content admin-icon-picker__dialog">' +
                '<div class="admin-icon-picker__header">' +
                    '<h3 id="admin-icon-picker-title">Seleccionar icono</h3>' +
                    '<button type="button" class="btn secondary small" data-icon-picker-close aria-label="Cerrar">Cerrar</button>' +
                '</div>' +
                '<p class="form-hint">Se guarda solo la clase <code>fa-nombre</code> (sin <code>fas</code> ni <code>fa-solid</code>).</p>' +
                '<input type="search" id="admin-icon-picker-search" class="filter-input" placeholder="Buscar icono (ej. user, map, cart)..." autocomplete="off">' +
                '<div id="admin-icon-picker-grid" class="admin-icon-picker__grid"></div>' +
            '</div>';

        document.body.appendChild(modalEl);
        searchEl = modalEl.querySelector('#admin-icon-picker-search');
        gridEl = modalEl.querySelector('#admin-icon-picker-grid');

        modalEl.addEventListener('click', function (e) {
            if (e.target === modalEl) {
                cerrarModal();
            }
        });

        modalEl.querySelector('[data-icon-picker-close]')?.addEventListener('click', cerrarModal);

        searchEl?.addEventListener('input', function () {
            renderGrid(searchEl.value);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modalEl.style.display === 'flex') {
                cerrarModal();
            }
        });

        renderGrid('');
    }

    function renderGrid(query) {
        if (!gridEl) return;

        var q = String(query || '').trim().toLowerCase();
        var html = '';

        ICON_GROUPS.forEach(function (group) {
            var groupMatch = q !== '' && group.label.toLowerCase().indexOf(q) !== -1;
            var icons = group.icons.filter(function (icon) {
                if (!q) return true;
                if (groupMatch) return true;
                return icon.toLowerCase().indexOf(q) !== -1;
            });
            if (icons.length === 0) return;

            html += '<div class="admin-icon-picker__group">';
            html += '<div class="admin-icon-picker__group-title">' + escapeHtml(group.label) + '</div>';
            html += '<div class="admin-icon-picker__group-grid">';
            icons.forEach(function (icon) {
                html += '<button type="button" class="admin-icon-picker__item" data-icon="' + escapeHtml(icon) + '" title="' + escapeHtml(icon) + '">' +
                    '<i class="fa-solid ' + escapeHtml(icon) + '" aria-hidden="true"></i>' +
                    '<span>' + escapeHtml(icon.replace(/^fa-/, '')) + '</span>' +
                '</button>';
            });
            html += '</div></div>';
        });

        if (!html) {
            html = '<p class="admin-icon-picker__empty">Sin coincidencias. Puede escribir la clase manualmente en el campo.</p>';
        }

        gridEl.innerHTML = html;

        gridEl.querySelectorAll('[data-icon]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                seleccionarIcono(btn.getAttribute('data-icon') || '');
            });
        });
    }

    function escapeHtml(str) {
        if (typeof global.escapeHtml === 'function') {
            return global.escapeHtml(str);
        }
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function seleccionarIcono(iconClass) {
        if (!activeInput) return;
        var icon = normalizarIconoClase(iconClass, 'fa-circle');
        activeInput.value = icon;
        actualizarPreview(activePreview, icon);
        if (typeof activeOnChange === 'function') {
            activeOnChange(icon);
        }
        activeInput.dispatchEvent(new Event('input', { bubbles: true }));
        activeInput.dispatchEvent(new Event('change', { bubbles: true }));
        cerrarModal();
    }

    function abrirModal(opts) {
        ensureModal();
        activeInput = opts.input || null;
        activePreview = opts.preview || null;
        activeOnChange = opts.onChange || null;

        if (!activeInput) return;

        if (searchEl) {
            searchEl.value = '';
        }
        renderGrid('');

        modalEl.style.display = 'flex';
        setTimeout(function () {
            searchEl?.focus();
        }, 50);
    }

    function cerrarModal() {
        if (!modalEl) return;
        modalEl.style.display = 'none';
        activeInput = null;
        activePreview = null;
        activeOnChange = null;
    }

    function bind(opts) {
        opts = opts || {};
        var input = typeof opts.input === 'string' ? document.getElementById(opts.input) : opts.input;
        var preview = typeof opts.preview === 'string' ? document.getElementById(opts.preview) : opts.preview;
        var trigger = typeof opts.trigger === 'string' ? document.getElementById(opts.trigger) : opts.trigger;
        var fallback = opts.fallback || 'fa-circle';

        if (!input) return;

        actualizarPreview(preview, input.value || fallback);

        input.addEventListener('input', function () {
            actualizarPreview(preview, input.value || fallback);
        });

        if (trigger) {
            trigger.addEventListener('click', function () {
                abrirModal({
                    input: input,
                    preview: preview,
                    onChange: opts.onChange,
                });
            });
        }

        return {
            open: function () {
                abrirModal({ input: input, preview: preview, onChange: opts.onChange });
            },
            refreshPreview: function () {
                actualizarPreview(preview, input.value || fallback);
            },
        };
    }

    global.AdminIconPicker = {
        bind: bind,
        open: abrirModal,
        close: cerrarModal,
        normalizar: normalizarIconoClase,
        icons: allIcons,
    };
})(typeof window !== 'undefined' ? window : this);
