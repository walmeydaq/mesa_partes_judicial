// js/sorteos.js
let sorteosTabActiva = 'activos';
let sorteosPage = 1;
let sorteosPerPage = 15;

const SORTEOS_PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [15, 25, 50, 100];

document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const tabFromUrl = String(urlParams.get('tab') || '').toLowerCase();
    if (tabFromUrl === 'finalizados' || tabFromUrl === 'activos') {
        sorteosTabActiva = tabFromUrl;
    }
    const pageFromUrl = parseInt(urlParams.get('page') || '1', 10);
    if (pageFromUrl > 1) sorteosPage = pageFromUrl;
    const perFromUrl = parseInt(urlParams.get('per_page') || '0', 10);
    if (perFromUrl && SORTEOS_PER_PAGE_OPTIONS.indexOf(perFromUrl) !== -1) {
        sorteosPerPage = perFromUrl;
    }

    syncSorteosTabsUi();
    cargarListadoSorteos();
    cargarGanadoresAleatorios();
    bindSorteosTabs();
});

function fmtSorteoFechaFin(fechaFin) {
    const d = new Date(String(fechaFin).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return String(fechaFin || '');
    return d.toLocaleString('es-PE', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    });
}

function isSorteoFinalizado(s) {
    const now = Date.now();
    const end = new Date(String(s.fecha_fin || '').replace(' ', 'T')).getTime();
    return s.estado === 'finalizado' || (!Number.isNaN(end) && end <= now);
}

function syncSorteosTabsUi() {
    document.querySelectorAll('[data-sorteos-tab]').forEach((b) => {
        const active = b.getAttribute('data-sorteos-tab') === sorteosTabActiva;
        b.classList.toggle('active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    const panel = document.getElementById('sorteos-grid');
    if (panel) {
        panel.setAttribute(
            'aria-labelledby',
            sorteosTabActiva === 'finalizados' ? 'sorteos-tab-finalizados' : 'sorteos-tab-activos'
        );
    }
}

function bindSorteosTabs() {
    document.querySelectorAll('[data-sorteos-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tab = String(btn.getAttribute('data-sorteos-tab') || 'activos');
            if (tab === sorteosTabActiva) return;
            sorteosTabActiva = tab;
            sorteosPage = 1;
            syncSorteosTabsUi();
            cargarListadoSorteos();
        });
    });
}

function syncSorteosUrl() {
    const params = new URLSearchParams();
    if (sorteosTabActiva === 'finalizados') params.set('tab', 'finalizados');
    if (sorteosPage > 1) params.set('page', String(sorteosPage));
    if (sorteosPerPage && sorteosPerPage !== (SORTEOS_PER_PAGE_OPTIONS[0] || 15)) {
        params.set('per_page', String(sorteosPerPage));
    }
    const qs = params.toString();
    const next = window.location.pathname + (qs ? '?' + qs : '');
    window.history.replaceState({}, '', next);
}

function renderSorteosPagination(pag) {
    const pagEl = document.getElementById('pagination-container');
    if (!pagEl) return;
    if (!pag || !(Number(pag.total_items) > 0) || typeof window.AdminPagination === 'undefined') {
        pagEl.innerHTML = '';
        return;
    }
    if (typeof window.AdminPagination.renderFromResponse === 'function') {
        const meta = window.AdminPagination.renderFromResponse(pagEl, pag, {
            fallbackPerPage: sorteosPerPage,
            onPageChange: function (p) {
                sorteosPage = p;
                cargarListadoSorteos();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },
            onPerPageChange: function (n) {
                sorteosPerPage = n;
                sorteosPage = 1;
                cargarListadoSorteos();
            },
        });
        if (meta) {
            sorteosPage = meta.currentPage;
            sorteosPerPage = meta.perPage;
        }
        return;
    }
    window.AdminPagination.render(pagEl, {
        currentPage: Number(pag.page || sorteosPage),
        totalPages: Number(pag.total_pages || 1),
        totalItems: Number(pag.total_items || 0),
        perPage: Number(pag.per_page || sorteosPerPage),
        allowedPerPage: SORTEOS_PER_PAGE_OPTIONS,
        onPageChange: function (p) {
            sorteosPage = p;
            cargarListadoSorteos();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        onPerPageChange: function (n) {
            sorteosPerPage = n;
            sorteosPage = 1;
            cargarListadoSorteos();
        },
    });
}

function cargarListadoSorteos() {
    const grid = document.getElementById('sorteos-grid');
    if (!grid) return;

    const params = new URLSearchParams({
        tab: sorteosTabActiva,
        page: String(sorteosPage),
        per_page: String(sorteosPerPage),
    });

    grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
        ? buildSectionEmptyBlock('Cargando sorteos...', 'fa-solid fa-spinner')
        : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">Cargando sorteos...</p></div>';

    fetch('/models/sorteos_listar.php?' + params.toString())
        .then((res) => res.json())
        .then((data) => {
            if (!data.ok) {
                grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
                    ? buildSectionEmptyBlock('No se pudieron cargar los sorteos.', 'fa-solid fa-triangle-exclamation')
                    : '<p>No se pudieron cargar los sorteos.</p>';
                renderSorteosPagination(null);
                return;
            }
            const items = data.data || [];
            renderSorteosItems(items);
            renderSorteosPagination(data.pagination || null);
            syncSorteosUrl();
        })
        .catch((err) => {
            console.error('Error cargando sorteos:', err);
            if (grid) {
                grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
                    ? buildSectionEmptyBlock('No se pudieron cargar los sorteos.', 'fa-solid fa-wifi')
                    : '<p>No se pudieron cargar los sorteos.</p>';
            }
            renderSorteosPagination(null);
        });
}

function renderSorteoCard(s, isFinished) {
    const fechaFinISO = String(s.fecha_fin || '').replace(' ', 'T');
    const linkUrl = isFinished
        ? `/ver_ganadores?token=${encodeURIComponent(s.token_unico || '')}`
        : `/sorteo_detalle?token=${encodeURIComponent(s.token_unico || '')}`;
    const btnText = isFinished ? 'Ver ganadores' : 'Participar';
    const btnClass = isFinished ? 'btn btn-secondary' : 'btn';
    const dateBadge = isFinished
        ? `Finalizó el ${fmtSorteoFechaFin(s.fecha_fin)}`
        : `Finaliza el ${fmtSorteoFechaFin(s.fecha_fin)}`;
    const countdownHtml = isFinished
        ? '<div class="mini-finished">Finalizado</div>'
        : `<div class="mini-countdown" data-end="${fechaFinISO}">
            <div class="mini-box"><span class="d">00</span><small>D</small></div>
            <div class="mini-separator">:</div>
            <div class="mini-box"><span class="h">00</span><small>H</small></div>
            <div class="mini-separator">:</div>
            <div class="mini-box"><span class="m">00</span><small>M</small></div>
            <div class="mini-separator">:</div>
            <div class="mini-box"><span class="s">00</span><small>S</small></div>
          </div>`;

    return `
    <a href="${linkUrl}" class="sorteo-card${isFinished ? ' sorteo-card--finished' : ''}">
      <div class="sorteo-img-wrap">
        <img src="${escapeHtml(s.url_imagen_banner || '')}" alt="${escapeHtml(s.titulo || '')}">
        <div class="sorteo-date-badge${isFinished ? ' sorteo-date-badge--finished' : ''}">${dateBadge}</div>
      </div>
      <div class="sorteo-body">
        <h3>${escapeHtml(s.titulo || '')}</h3>
        ${countdownHtml}
        <span class="${btnClass}">${btnText}</span>
      </div>
    </a>`;
}

function renderSorteosItems(items) {
    const grid = document.getElementById('sorteos-grid');
    if (!grid) return;

    if (!items.length) {
        const msg = sorteosTabActiva === 'finalizados'
            ? 'No hay sorteos finalizados por el momento.'
            : 'No hay sorteos activos por el momento.';
        const icon = sorteosTabActiva === 'finalizados' ? 'fa-solid fa-flag-checkered' : 'fa-solid fa-ticket';
        grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock(msg, icon)
            : `<p>${msg}</p>`;
        return;
    }

    grid.innerHTML = items.map((s) => renderSorteoCard(s, isSorteoFinalizado(s))).join('');
    if (sorteosTabActiva === 'activos') {
        initGlobalCountdowns();
    }
}

function cargarGanadoresAleatorios() {
    const container = document.getElementById('carruselGanadoresRandom');
    const wrapper = document.getElementById('wrapper-ganadores-random');

    if (!container) return;

    fetch('/models/ganadores_aleatorios.php')
        .then((res) => res.json())
        .then((json) => {
            if (json.ok && json.data.length > 0) {
                let html = '';
                json.data.forEach((foto) => {
                    html += `
                    <div class="ganador-mini-item">
                        <img src="${escapeHtml(foto.url_foto || '')}" alt="Ganador">
                    </div>`;
                });

                container.innerHTML = html;
                wrapper.style.display = 'block';

                $(container).slick({
                    autoplay: true,
                    autoplaySpeed: 2000,
                    infinite: true,
                    slidesToShow: 1,
                    slidesToScroll: 1,
                    variableWidth: true,
                    centerMode: true,
                    arrows: false,
                    dots: false,
                    cssEase: 'linear',
                    pauseOnHover: false,
                    responsive: [
                        {
                            breakpoint: 768,
                            settings: {
                                slidesToShow: 1,
                                variableWidth: true,
                                centerMode: true,
                            },
                        },
                    ],
                });
            }
        })
        .catch((err) => console.error('Error cargando ganadores aleatorios:', err));
}

function initGlobalCountdowns() {
    const counters = document.querySelectorAll('.mini-countdown');

    const update = () => {
        const now = new Date().getTime();

        counters.forEach((c) => {
            const endDate = c.getAttribute('data-end');
            const end = new Date(endDate).getTime();
            const distance = end - now;

            if (distance < 0) {
                c.innerHTML = '<div class="mini-finished">Finalizado</div>';
                return;
            }

            const d = Math.floor(distance / (1000 * 60 * 60 * 24));
            const h = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const m = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const s = Math.floor((distance % (1000 * 60)) / 1000);

            const elD = c.querySelector('.d');
            const elH = c.querySelector('.h');
            const elM = c.querySelector('.m');
            const elS = c.querySelector('.s');

            if (elD) elD.innerText = d < 10 ? '0' + d : d;
            if (elH) elH.innerText = h < 10 ? '0' + h : h;
            if (elM) elM.innerText = m < 10 ? '0' + m : m;
            if (elS) elS.innerText = s < 10 ? '0' + s : s;
        });
    };

    update();
    setInterval(update, 1000);
}
