(function () {
    'use strict';

    const API = (typeof adminModuleUrl === 'function')
        ? adminModuleUrl('models/publicidad_model.php')
        : 'models/publicidad_model.php';
    const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

    let pubPage = 1;
    let pubPerPage = 15;
    let bannersData = [];
    let pubFiltros = { ubicacion: '', estado: '' };
    let ordenActual = { col: 'orden', dir: 'ASC' };
    let moduleFilters = null;

    const UBICACION_LABELS = {
        principal: 'Banner Portada Carrusel',
        ofertas: 'Banner Ofertas',
        pie_pagina: 'Banner en Pie de Página',
        cuenta_usuario: 'Banner en Cuenta del Usuario',
        login: 'Banner en Login',
        noticias_sidebar: 'Noticias (sidebar)',
        perfil_afiliado: 'Banner Perfil Afiliado',
    };

    function esc(str) {
        if (typeof escapeHtml === 'function') return escapeHtml(str);
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function adminEmptyRow(cols, icon, message) {
        return (typeof AdminEmptyState !== 'undefined')
            ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
            : '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
    }

    function leerFiltros() {
        return {
            ubicacion: document.getElementById('pub-f-ubicacion')?.value ?? '',
            estado: document.getElementById('pub-f-estado')?.value ?? '',
        };
    }

    function paintPublicidadPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') {
            return;
        }
        AdminPagination.render(container, {
            currentPage: data.page ?? data.current ?? pubPage,
            totalPages: data.total_pages ?? data.pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? data.limit ?? pubPerPage,
            allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
            onPageChange: (p) => {
                pubPage = p;
                cargarBanners();
            },
            onPerPageChange: (n) => {
                pubPerPage = n;
                pubPage = 1;
                cargarBanners();
            },
        });
    }

    function actualizarIconosOrden() {
        document.querySelectorAll('#tabla-banners th.sortable').forEach((th) => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === ordenActual.col) {
                th.classList.add(ordenActual.dir.toLowerCase());
            }
        });
    }

    async function cargarBanners() {
        const tbody = document.querySelector('#tabla-banners tbody');
        const pagBox = document.getElementById('pagination-container');
        tbody.innerHTML = '<tr><td colspan="6">Cargando...</td></tr>';
        if (pagBox) {
            pagBox.innerHTML = '';
        }

        try {
            const params = new URLSearchParams({
                action: 'list',
                page: String(pubPage),
                per_page: String(pubPerPage),
                sort: ordenActual.col,
                dir: ordenActual.dir,
            });
            if (pubFiltros.ubicacion) params.set('ubicacion', pubFiltros.ubicacion);
            if (pubFiltros.estado) params.set('estado', pubFiltros.estado);

            const res = await fetch(API + '?' + params.toString(), { credentials: 'same-origin' });
            const json = await res.json();

            if (!json.ok) throw new Error('Error API');

            pubPerPage = json.per_page ?? json.limit ?? pubPerPage;

            actualizarIconosOrden();

            bannersData = json.data || [];

            tbody.innerHTML = '';
            if (bannersData.length === 0) {
                tbody.innerHTML = adminEmptyRow(6, 'fas fa-folder-open', 'No se encontraron banners en este rango.');
                paintPublicidadPagination(json);
                return;
            }

            bannersData.forEach((b) => {
                const tr = document.createElement('tr');
                const estadoClass = b.estado === 'activo' ? 'badge-success' : 'badge-danger';
                const ubicacionLabel = UBICACION_LABELS[b.ubicacion] || b.ubicacion;

                tr.innerHTML = `
                    <td>
                        <img src="../../../${esc(b.url_imagen)}" alt="" style="height:50px; border-radius:4px; object-fit:cover;">
                    </td>
                    <td>${esc(b.titulo)}</td>
                    <td>${esc(ubicacionLabel)}</td>
                    <td>
                        <div style="display:flex; gap:5px; align-items:center; flex-wrap:nowrap;">
                            <span style="min-width:24px; font-weight:600;">${esc(b.orden)}</span>
                            <button type="button" class="btn small secondary" data-banner-action="move-up" data-id="${esc(b.id_banner)}" title="Subir"><i class="fas fa-arrow-up"></i></button>
                            <button type="button" class="btn small secondary" data-banner-action="move-down" data-id="${esc(b.id_banner)}" title="Bajar"><i class="fas fa-arrow-down"></i></button>
                        </div>
                    </td>
                    <td><span class="badge ${estadoClass}">${esc(b.estado)}</span></td>
                    <td>
                        <div style="display:flex; gap:5px;">
                            <button type="button" class="btn small secondary" data-banner-action="edit" data-id="${esc(b.id_banner)}" title="Editar"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn small danger" data-banner-action="delete" data-id="${esc(b.id_banner)}" title="Eliminar"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                `;
                tbody.appendChild(tr);
            });

            paintPublicidadPagination(json);

        } catch (e) {
            tbody.innerHTML = adminEmptyRow(6, 'fas fa-circle-exclamation', 'Error al cargar datos.');
            console.error(e);
        }
    }

    async function moverBannerOrden(id, direction) {
        const fd = new FormData();
        fd.append('action', 'move_orden');
        fd.append('id_banner', String(id));
        fd.append('direction', direction);

        try {
            const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
            const json = await res.json();
            if (!json.ok) {
                alert(json.msg || 'No se pudo cambiar el orden.');
                return;
            }
            cargarBanners();
        } catch (e) {
            console.error(e);
            alert('Error de conexión al cambiar el orden.');
        }
    }

    function getBannerMediaTile() {
        return document.querySelector('[data-ban-media] .admin-media-tile');
    }

    function updateBannerImagePreview(path, opts = {}) {
        const tile = getBannerMediaTile();
        const img = document.getElementById('ban-preview');
        const clearBtn = document.getElementById('ban-imagen-clear');
        if (!tile || !img) return;

        const raw = String(path || '').trim();
        const isObjectUrl = !!opts.isObjectUrl || /^blob:/i.test(raw);
        const isDataUrl = /^data:/i.test(raw);
        let url = raw;
        if (raw && !isObjectUrl && !isDataUrl && !/^https?:\/\//i.test(raw)) {
            url = '../../../' + raw.replace(/^\/+/, '');
        }
        const has = !!url;

        img.hidden = !has;
        img.src = has ? url : '';
        if (!isObjectUrl && !isDataUrl) {
            img.setAttribute('data-image-path', has ? raw : '');
        }
        tile.classList.toggle('has-image', has);
        if (clearBtn) clearBtn.hidden = !has;

        const eliminar = document.getElementById('ban-eliminar-imagen');
        if (eliminar && has && !opts.keepDelete) {
            eliminar.value = '0';
        }
    }

    function clearBannerImage() {
        const file = document.getElementById('ban-imagen');
        const img = document.getElementById('ban-preview');
        const eliminar = document.getElementById('ban-eliminar-imagen');
        const hadSaved = !!(img && (img.getAttribute('data-image-path') || '').trim());

        if (file) file.value = '';
        if (img) {
            img.src = '';
            img.hidden = true;
            img.setAttribute('data-image-path', '');
        }

        const tile = getBannerMediaTile();
        if (tile) tile.classList.remove('has-image');

        const clearBtn = document.getElementById('ban-imagen-clear');
        if (clearBtn) clearBtn.hidden = true;
        if (eliminar) eliminar.value = hadSaved ? '1' : '0';
    }

    function editar(b) {
        document.getElementById('ban-id').value = b.id_banner;
        document.getElementById('ban-titulo').value = b.titulo;
        document.getElementById('ban-url').value = b.url_seccion || '';
        document.getElementById('ban-ubicacion').value = b.ubicacion;
        document.getElementById('ban-orden').value = b.orden;
        document.getElementById('ban-estado').value = b.estado;

        updateBannerImagePreview(b.url_imagen || '');

        document.getElementById('form-title').textContent = 'Editar Banner';

        const panel = document.getElementById('panel-form-banner');
        panel.style.display = 'block';
        panel.scrollIntoView({ behavior: 'smooth' });
    }

    async function eliminarBanner(id) {
        if (!confirm('¿Seguro de eliminar este banner? Se borrará la imagen del servidor.')) return;

        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id_banner', id);

        try {
            const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
            const json = await res.json();
            if (json.ok) {
                cargarBanners();
            } else {
                alert(json.msg);
            }
        } catch (e) {
            alert('Error de conexión');
        }
    }

    function resetForm() {
        document.getElementById('form-banner').reset();
        document.getElementById('ban-id').value = '';

        const urlInput = document.getElementById('ban-url');
        if (urlInput) urlInput.value = '';

        clearBannerImage();
        const eliminar = document.getElementById('ban-eliminar-imagen');
        if (eliminar) eliminar.value = '0';

        document.getElementById('form-title').textContent = 'Registrar Banner';
    }

    document.addEventListener('DOMContentLoaded', () => {
        const filtersRoot = document.querySelector('[data-admin-filters]');
        moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
            ? filtersRoot._adminFiltersInstance
            : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

        pubFiltros = leerFiltros();
        cargarBanners();

        document.getElementById('pub-btn-filtrar')?.addEventListener('click', () => {
            pubFiltros = leerFiltros();
            pubPage = 1;
            cargarBanners();
            moduleFilters?.refreshBadge();
        });

        document.getElementById('pub-btn-limpiar')?.addEventListener('click', () => {
            const fUbicacion = document.getElementById('pub-f-ubicacion');
            const fEstado = document.getElementById('pub-f-estado');
            if (fUbicacion) fUbicacion.value = '';
            if (fEstado) fEstado.value = '';
            pubFiltros = leerFiltros();
            pubPage = 1;
            cargarBanners();
            moduleFilters?.refreshBadge();
        });

        const btnNuevo = document.getElementById('btn-nuevo-banner');
        const formPanel = document.getElementById('panel-form-banner');
        const btnCancel = document.getElementById('btn-cancelar');
        const form = document.getElementById('form-banner');
        const imgInput = document.getElementById('ban-imagen');
        const imgClear = document.getElementById('ban-imagen-clear');

        btnNuevo?.addEventListener('click', () => {
            resetForm();
            formPanel.style.display = 'block';
            formPanel.scrollIntoView({ behavior: 'smooth' });
        });

        btnCancel?.addEventListener('click', () => {
            formPanel.style.display = 'none';
            resetForm();
        });

        imgInput?.addEventListener('change', (e) => {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const eliminar = document.getElementById('ban-eliminar-imagen');
            if (eliminar) eliminar.value = '0';
            updateBannerImagePreview(URL.createObjectURL(file), { isObjectUrl: true });
        });

        imgClear?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            clearBannerImage();
        });

        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            formData.append('action', 'save');

            try {
                const res = await fetch(API, { method: 'POST', body: formData, credentials: 'same-origin' });
                const json = await res.json();

                if (json.ok) {
                    alert(json.msg);
                    formPanel.style.display = 'none';
                    resetForm();
                    cargarBanners();
                } else {
                    alert(json.msg);
                }
            } catch (error) {
                console.error(error);
                alert('Error al guardar. Revise la consola.');
            }
        });

        document.getElementById('tabla-banners')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-banner-action]');
            if (!btn) return;

            const action = btn.getAttribute('data-banner-action');
            const id = parseInt(btn.getAttribute('data-id') || '0', 10);
            if (!id) return;

            if (action === 'edit') {
                const banner = bannersData.find((b) => b.id_banner == id);
                if (banner) editar(banner);
            } else if (action === 'move-up') {
                moverBannerOrden(id, 'up');
            } else if (action === 'move-down') {
                moverBannerOrden(id, 'down');
            } else if (action === 'delete') {
                eliminarBanner(id);
            }
        });

        document.querySelectorAll('#tabla-banners th.sortable').forEach((th) => {
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (ordenActual.col === col) {
                    ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
                } else {
                    ordenActual.col = col;
                    ordenActual.dir = 'ASC';
                }
                pubPage = 1;
                cargarBanners();
            });
        });
    });
})();
