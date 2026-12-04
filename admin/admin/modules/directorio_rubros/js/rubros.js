(function () {
  'use strict';

  const API_RUBROS = 'models/rubros_model.php';
  const panelListado = document.getElementById('panel-listado');
  const panelForm = document.getElementById('panel-form-rubro');
  const panelListadoGrupos = document.getElementById('panel-listado-grupos');
  const panelFormGrupo = document.getElementById('panel-form-grupo');
  const btnNuevo = document.getElementById('btn-nuevo-rubro');
  const btnCancelar = document.getElementById('btn-rubro-cancelar');
  const btnNuevoGrupo = document.getElementById('btn-nuevo-grupo');
  const btnCancelarGrupo = document.getElementById('btn-grupo-cancelar');
  const form = document.getElementById('form-rubro');
  const formGrupo = document.getElementById('form-grupo');
  const slugWrap = document.getElementById('rubro-slug-wrap');
  const slugInput = document.getElementById('rubro-slug');
  const nombreInput = document.getElementById('rubro-nombre');
  const iconoInput = document.getElementById('rubro-icono');
  const iconoPreview = document.getElementById('rubro-icono-preview');
  const grupoSlugWrap = document.getElementById('grupo-slug-wrap');
  const grupoSlugInput = document.getElementById('grupo-slug');
  const grupoNombreInput = document.getElementById('grupo-nombre');
  const grupoIconoInput = document.getElementById('grupo-icono');
  const grupoIconoPreview = document.getElementById('grupo-icono-preview');
  const rubroGrupoSelect = document.getElementById('rubro-id-grupo');

  let ordenActual = { col: 'orden', dir: 'ASC' };
  let ordenGrupoActual = { col: 'orden', dir: 'ASC' };
  const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  let rubroPage = 1;
  let rubroPerPage = 15;
  let grupoPage = 1;
  let grupoPerPage = 15;
  let filtrosActuales = { q: '', estado: '' };
  let filtrosGrupoActuales = { q: '', estado: '' };
  let gruposOptionsCache = [];

  function esc(s) {
    return typeof escapeHtml === 'function'
      ? escapeHtml(s)
      : String(s ?? '').replace(/[&<>"']/g, function (c) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
  }

  function renderOrdenCell(id, orden, tipo) {
    return '<div style="display:flex;gap:5px;align-items:center;flex-wrap:nowrap;">' +
      '<span style="min-width:24px;font-weight:600;">' + esc(orden) + '</span>' +
      '<button type="button" class="btn small secondary btn-move-orden" data-tipo="' + esc(tipo) + '" data-id="' + esc(id) + '" data-direction="up" title="Subir" aria-label="Subir orden"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>' +
      '<button type="button" class="btn small secondary btn-move-orden" data-tipo="' + esc(tipo) + '" data-id="' + esc(id) + '" data-direction="down" title="Bajar" aria-label="Bajar orden"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>' +
    '</div>';
  }

  async function moverOrden(tipo, id, direction) {
    var formData = new FormData();
    formData.append('action', tipo === 'grupo' ? 'grupo_move_orden' : 'move_orden');
    if (tipo === 'grupo') {
      formData.append('id_grupo', String(id));
      if (filtrosGrupoActuales.q) formData.append('q', filtrosGrupoActuales.q);
      if (filtrosGrupoActuales.estado) formData.append('estado', filtrosGrupoActuales.estado);
    } else {
      formData.append('id_rubro', String(id));
      if (filtrosActuales.q) formData.append('q', filtrosActuales.q);
      if (filtrosActuales.estado) formData.append('estado', filtrosActuales.estado);
    }
    formData.append('direction', direction);
    try {
      var data = await fetchJSON(API_RUBROS, { method: 'POST', body: formData });
      if (!data.ok) throw new Error(data.msg || 'No se pudo cambiar el orden');
      if (tipo === 'grupo') {
        cargarGrupos();
      } else {
        cargarRubros();
      }
    } catch (err) {
      alert(err.message);
    }
  }

  function adminEmptyRow(cols, icon, message) {
    return (typeof AdminEmptyState !== 'undefined')
      ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
      : '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(message) + '</td></tr>';
  }

  async function fetchJSON(url, options) {
    options = options || {};
    options.credentials = options.credentials || 'same-origin';
    if (String(options.method || 'GET').toUpperCase() === 'POST' && options.body instanceof FormData) {
      var token = window.ADMIN_CSRF || '';
      if (token && !options.body.has('csrf_token')) {
        options.body.append('csrf_token', token);
      }
    }
    const res = await fetch(url, options);
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch (err) {
      console.error('Respuesta no es JSON', text);
      throw new Error('Respuesta no válida del servidor');
    }
  }

  function slugify(valor) {
    return String(valor || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  function normalizarIconoClase(raw) {
    var icon = String(raw || 'fa-store').trim();
    icon = icon.replace(/^(fa[srlbd]?|fa-solid|fa-regular|fa-brands|fa-light|fa-thin)\s+/i, '');
    if (!/^fa-[a-z0-9-]+$/i.test(icon)) {
      icon = 'fa-store';
    }
    return icon;
  }

  function actualizarPreviewIcono() {
    if (!iconoPreview) return;
    var icon = normalizarIconoClase(iconoInput ? iconoInput.value : 'fa-store');
    iconoPreview.className = 'fa-solid ' + icon;
  }

  function actualizarPreviewIconoGrupo() {
    if (!grupoIconoPreview) return;
    var icon = normalizarIconoClase(grupoIconoInput ? grupoIconoInput.value : 'fa-layer-group');
    grupoIconoPreview.className = 'fa-solid ' + icon;
  }

  function mostrarFormulario(mostrar) {
    if (mostrar) {
      panelForm.style.display = 'block';
      setTimeout(function () {
        panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    } else {
      panelForm.style.display = 'none';
      panelListado.scrollIntoView({ behavior: 'smooth', block: 'start' });
      resetFormRubro();
    }
  }

  function mostrarFormularioGrupo(mostrar) {
    if (mostrar) {
      panelFormGrupo.style.display = 'block';
      setTimeout(function () {
        panelFormGrupo.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    } else {
      panelFormGrupo.style.display = 'none';
      panelListadoGrupos.scrollIntoView({ behavior: 'smooth', block: 'start' });
      resetFormGrupo();
    }
  }

  function resetFormRubro() {
    form.reset();
    document.getElementById('rubro-id').value = '';
    document.getElementById('rubro-estado').value = 'activo';
    document.getElementById('rubro-orden').value = '0';
    document.getElementById('rubro-icono').value = 'fa-store';
    document.getElementById('rubro-form-title').textContent = 'Registrar rubro';
    if (slugInput) slugInput.value = '';
    if (slugWrap) slugWrap.style.display = 'none';
    actualizarPreviewIcono();
    poblarSelectGrupos();
    var msg = document.getElementById('rubro-message');
    if (msg) msg.style.display = 'none';
  }

  function resetFormGrupo() {
    formGrupo.reset();
    document.getElementById('grupo-id').value = '';
    document.getElementById('grupo-estado').value = 'activo';
    document.getElementById('grupo-orden').value = '0';
    document.getElementById('grupo-icono').value = 'fa-layer-group';
    var portadaChk = document.getElementById('grupo-mostrar-portada');
    if (portadaChk) portadaChk.checked = true;
    document.getElementById('grupo-form-title').textContent = 'Registrar grupo';
    if (grupoSlugInput) grupoSlugInput.value = '';
    if (grupoSlugWrap) grupoSlugWrap.style.display = 'none';
    actualizarPreviewIconoGrupo();
    var msg = document.getElementById('rubro-message');
    if (msg) msg.style.display = 'none';
  }

  function paintRubrosPagination(data) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
      currentPage: data.page ?? data.current ?? rubroPage,
      totalPages: data.total_pages ?? data.pages ?? 1,
      totalItems: data.total_items ?? 0,
      perPage: data.per_page ?? data.limit ?? rubroPerPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        rubroPage = p;
        cargarRubros();
      },
      onPerPageChange: function (n) {
        rubroPerPage = n;
        rubroPage = 1;
        cargarRubros();
      },
    });
  }

  function paintGruposPagination(data) {
    var container = document.getElementById('pagination-container-grupos');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
      currentPage: data.page ?? data.current ?? grupoPage,
      totalPages: data.total_pages ?? data.pages ?? 1,
      totalItems: data.total_items ?? 0,
      perPage: data.per_page ?? data.limit ?? grupoPerPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        grupoPage = p;
        cargarGrupos();
      },
      onPerPageChange: function (n) {
        grupoPerPage = n;
        grupoPage = 1;
        cargarGrupos();
      },
    });
  }

  async function cargarGruposOptions() {
    try {
      var data = await fetchJSON(API_RUBROS + '?action=grupo_options');
      if (!data.ok) return;
      gruposOptionsCache = data.items || [];
      poblarSelectGrupos();
    } catch (err) {
      console.error(err);
    }
  }

  function poblarSelectGrupos(selectedId) {
    if (!rubroGrupoSelect) return;
    var current = selectedId != null ? String(selectedId) : rubroGrupoSelect.value;
    rubroGrupoSelect.innerHTML = '<option value="">Seleccione grupo...</option>';
    gruposOptionsCache.forEach(function (g) {
      var opt = document.createElement('option');
      opt.value = g.id_grupo;
      opt.textContent = g.nombre;
      if (String(g.id_grupo) === String(current)) {
        opt.selected = true;
      }
      rubroGrupoSelect.appendChild(opt);
    });
  }

  function renderCountBadge(count, label) {
    var n = Number(count) || 0;
    return '<span class="badge" style="background:#eff6ff;color:#1d4ed8;padding:2px 8px;border-radius:4px;font-size:0.8rem;font-weight:600;" title="' + esc(label) + '">' + esc(n) + '</span>';
  }

  async function cargarRubros() {
    var tbody = document.querySelector('#tabla-rubros tbody');
    var msg = document.getElementById('rubro-message');
    var pagBox = document.getElementById('pagination-container');

    if (msg) msg.style.display = 'none';
    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    var params = new URLSearchParams();
    params.append('action', 'list');
    params.append('sort', ordenActual.col);
    params.append('dir', ordenActual.dir);
    params.append('page', String(rubroPage));
    params.append('per_page', String(rubroPerPage));
    if (filtrosActuales.q) params.append('q', filtrosActuales.q);
    if (filtrosActuales.estado) params.append('estado', filtrosActuales.estado);

    try {
      var data = await fetchJSON(API_RUBROS + '?' + params.toString());
      if (!data.ok) throw new Error(data.msg || 'Error al cargar rubros');

      rubroPerPage = data.per_page ?? data.limit ?? rubroPerPage;
      tbody.innerHTML = '';

      if (!data.rubros || data.rubros.length === 0) {
        tbody.innerHTML = adminEmptyRow(9, 'fas fa-folder-open', 'No hay rubros registrados.');
        paintRubrosPagination(data);
        return;
      }

      data.rubros.forEach(function (rub) {
        var tr = document.createElement('tr');
        var icon = normalizarIconoClase(rub.icono);
        var estadoHtml = rub.estado === 'activo'
          ? '<span class="badge" style="background:#d1fae5;color:#065f46;padding:2px 6px;border-radius:4px;font-size:0.75rem;">Activo</span>'
          : '<span class="badge" style="background:#fee2e2;color:#991b1b;padding:2px 6px;border-radius:4px;font-size:0.75rem;">Inactivo</span>';

        tr.innerHTML =
          '<td>' + esc(rub.id_rubro) + '</td>' +
          '<td style="text-align:center;font-size:1.25rem;"><i class="fa-solid ' + esc(icon) + '" aria-hidden="true"></i></td>' +
          '<td>' + renderOrdenCell(rub.id_rubro, rub.orden, 'rubro') + '</td>' +
          '<td>' + esc(rub.nombre) + '</td>' +
          '<td><code style="font-size:0.85rem;">' + esc(rub.slug) + '</code></td>' +
          '<td>' + esc(rub.grupo_nombre || '—') + '</td>' +
          '<td style="text-align:center;">' + renderCountBadge(rub.total_afiliados, 'Afiliados en este rubro') + '</td>' +
          '<td>' + estadoHtml + '</td>' +
          '<td>' +
            '<div style="display:flex;gap:5px;align-items:center;flex-wrap:wrap;">' +
              '<button type="button" class="btn small secondary" title="Editar rubro" data-accion="editar" data-id="' + esc(rub.id_rubro) + '"><i class="fas fa-edit" aria-hidden="true"></i></button>' +
              '<button type="button" class="btn small danger" title="Desactivar rubro" data-accion="eliminar" data-id="' + esc(rub.id_rubro) + '"><i class="fas fa-trash" aria-hidden="true"></i></button>' +
            '</div>' +
          '</td>';

        tr.dataset.json = JSON.stringify(rub);
        tbody.appendChild(tr);
      });

      paintRubrosPagination(data);
    } catch (err) {
      console.error(err);
      tbody.innerHTML = adminEmptyRow(9, 'fas fa-circle-exclamation', 'Error al cargar rubros');
    }
  }

  async function cargarGrupos() {
    var tbody = document.querySelector('#tabla-grupos tbody');
    var msg = document.getElementById('rubro-message');
    var pagBox = document.getElementById('pagination-container-grupos');

    if (!tbody) return;
    if (msg) msg.style.display = 'none';
    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Cargando...</td></tr>';
    if (pagBox) pagBox.innerHTML = '';

    var params = new URLSearchParams();
    params.append('action', 'grupo_list');
    params.append('sort', ordenGrupoActual.col);
    params.append('dir', ordenGrupoActual.dir);
    params.append('page', String(grupoPage));
    params.append('per_page', String(grupoPerPage));
    if (filtrosGrupoActuales.q) params.append('q', filtrosGrupoActuales.q);
    if (filtrosGrupoActuales.estado) params.append('estado', filtrosGrupoActuales.estado);

    try {
      var data = await fetchJSON(API_RUBROS + '?' + params.toString());
      if (!data.ok) throw new Error(data.msg || 'Error al cargar grupos');

      grupoPerPage = data.per_page ?? data.limit ?? grupoPerPage;
      tbody.innerHTML = '';

      if (!data.grupos || data.grupos.length === 0) {
        tbody.innerHTML = adminEmptyRow(9, 'fas fa-folder-open', 'No hay grupos registrados.');
        paintGruposPagination(data);
        return;
      }

      data.grupos.forEach(function (gr) {
        var tr = document.createElement('tr');
        var icon = normalizarIconoClase(gr.icono || 'fa-layer-group');
        var estadoHtml = gr.estado === 'activo'
          ? '<span class="badge" style="background:#d1fae5;color:#065f46;padding:2px 6px;border-radius:4px;font-size:0.75rem;">Activo</span>'
          : '<span class="badge" style="background:#fee2e2;color:#991b1b;padding:2px 6px;border-radius:4px;font-size:0.75rem;">Inactivo</span>';
        var portadaHtml = Number(gr.mostrar_portada) === 1
          ? '<span class="badge" style="background:#fef3c7;color:#92400e;padding:2px 6px;border-radius:4px;font-size:0.75rem;"><i class="fas fa-check" aria-hidden="true"></i> Sí</span>'
          : '<span class="badge" style="background:#f3f4f6;color:#6b7280;padding:2px 6px;border-radius:4px;font-size:0.75rem;">No</span>';

        tr.innerHTML =
          '<td>' + esc(gr.id_grupo) + '</td>' +
          '<td style="text-align:center;font-size:1.25rem;"><i class="fa-solid ' + esc(icon) + '" aria-hidden="true"></i></td>' +
          '<td>' + renderOrdenCell(gr.id_grupo, gr.orden, 'grupo') + '</td>' +
          '<td>' + esc(gr.nombre) + '</td>' +
          '<td><code style="font-size:0.85rem;">' + esc(gr.slug) + '</code></td>' +
          '<td style="text-align:center;">' + renderCountBadge(gr.total_rubros, 'Rubros en este grupo') + '</td>' +
          '<td>' + estadoHtml + '</td>' +
          '<td style="text-align:center;">' + portadaHtml + '</td>' +
          '<td>' +
            '<div style="display:flex;gap:5px;align-items:center;flex-wrap:wrap;">' +
              '<button type="button" class="btn small secondary" title="Editar grupo" data-accion="editar-grupo" data-id="' + esc(gr.id_grupo) + '"><i class="fas fa-edit" aria-hidden="true"></i></button>' +
              '<button type="button" class="btn small danger" title="Desactivar grupo" data-accion="eliminar-grupo" data-id="' + esc(gr.id_grupo) + '"><i class="fas fa-trash" aria-hidden="true"></i></button>' +
            '</div>' +
          '</td>';

        tr.dataset.json = JSON.stringify(gr);
        tbody.appendChild(tr);
      });

      paintGruposPagination(data);
    } catch (err) {
      console.error(err);
      tbody.innerHTML = adminEmptyRow(9, 'fas fa-circle-exclamation', 'Error al cargar grupos');
    }
  }

  async function guardarRubro(ev) {
    ev.preventDefault();
    var msg = document.getElementById('rubro-message');
    var formData = new FormData(form);
    if (slugInput && !document.getElementById('rubro-id').value) {
      formData.set('slug', slugify(nombreInput ? nombreInput.value : ''));
    }
    formData.set('icono', normalizarIconoClase(iconoInput ? iconoInput.value : 'fa-store'));
    formData.append('action', 'save');

    try {
      var data = await fetchJSON(API_RUBROS, { method: 'POST', body: formData });
      if (!data.ok) throw new Error(data.msg || 'No se pudo guardar');

      alert(data.msg || 'Rubro guardado correctamente');
      mostrarFormulario(false);
      cargarRubros();
    } catch (err) {
      console.error(err);
      if (msg) {
        msg.textContent = err.message;
        msg.className = 'admin-message error';
        msg.style.display = 'block';
        msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }
  }

  async function guardarGrupo(ev) {
    ev.preventDefault();
    var msg = document.getElementById('rubro-message');
    var formData = new FormData(formGrupo);
    if (grupoSlugInput && !document.getElementById('grupo-id').value) {
      formData.set('slug', slugify(grupoNombreInput ? grupoNombreInput.value : ''));
    }
    formData.set('icono', normalizarIconoClase(grupoIconoInput ? grupoIconoInput.value : 'fa-layer-group'));
    var portadaChk = document.getElementById('grupo-mostrar-portada');
    if (portadaChk && !portadaChk.checked) {
      formData.delete('mostrar_portada');
    }
    formData.append('action', 'grupo_save');

    try {
      var data = await fetchJSON(API_RUBROS, { method: 'POST', body: formData });
      if (!data.ok) throw new Error(data.msg || 'No se pudo guardar');

      alert(data.msg || 'Grupo guardado correctamente');
      mostrarFormularioGrupo(false);
      cargarGrupos();
      cargarGruposOptions();
    } catch (err) {
      console.error(err);
      if (msg) {
        msg.textContent = err.message;
        msg.className = 'admin-message error';
        msg.style.display = 'block';
        msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }
  }

  async function eliminarRubro(id) {
    if (!confirm('¿Seguro que deseas desactivar este rubro?')) return;
    var formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id_rubro', id);

    try {
      var data = await fetchJSON(API_RUBROS, { method: 'POST', body: formData });
      if (!data.ok) throw new Error(data.msg || 'No se pudo desactivar');
      alert(data.msg || 'Rubro desactivado');
      cargarRubros();
    } catch (err) {
      alert(err.message);
    }
  }

  async function eliminarGrupo(id) {
    if (!confirm('¿Seguro que deseas desactivar este grupo?')) return;
    var formData = new FormData();
    formData.append('action', 'grupo_delete');
    formData.append('id_grupo', id);

    try {
      var data = await fetchJSON(API_RUBROS, { method: 'POST', body: formData });
      if (!data.ok) throw new Error(data.msg || 'No se pudo desactivar');
      alert(data.msg || 'Grupo desactivado');
      cargarGrupos();
      cargarGruposOptions();
    } catch (err) {
      alert(err.message);
    }
  }

  function aplicarFiltros() {
    filtrosActuales.q = (document.getElementById('rubro-filtro-q') || {}).value.trim();
    filtrosActuales.estado = (document.getElementById('rubro-filtro-estado') || {}).value || '';
    rubroPage = 1;
    cargarRubros();
  }

  function limpiarFiltros() {
    var q = document.getElementById('rubro-filtro-q');
    var est = document.getElementById('rubro-filtro-estado');
    if (q) q.value = '';
    if (est) est.value = '';
    filtrosActuales = { q: '', estado: '' };
    rubroPage = 1;
    cargarRubros();
  }

  function aplicarFiltrosGrupo() {
    filtrosGrupoActuales.q = (document.getElementById('grupo-filtro-q') || {}).value.trim();
    filtrosGrupoActuales.estado = (document.getElementById('grupo-filtro-estado') || {}).value || '';
    grupoPage = 1;
    cargarGrupos();
  }

  function limpiarFiltrosGrupo() {
    var q = document.getElementById('grupo-filtro-q');
    var est = document.getElementById('grupo-filtro-estado');
    if (q) q.value = '';
    if (est) est.value = '';
    filtrosGrupoActuales = { q: '', estado: '' };
    grupoPage = 1;
    cargarGrupos();
  }

  function activarTab(tab) {
    document.querySelectorAll('.rubros-tab').forEach(function (btn) {
      var active = btn.dataset.tab === tab;
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('.rubros-tab-panel').forEach(function (panel) {
      panel.classList.toggle('active', panel.id === 'tab-panel-' + tab);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof AdminIconPicker !== 'undefined') {
      AdminIconPicker.bind({
        input: 'rubro-icono',
        preview: 'rubro-icono-preview',
        trigger: 'btn-rubro-icono-picker',
        fallback: 'fa-store',
      });
      AdminIconPicker.bind({
        input: 'grupo-icono',
        preview: 'grupo-icono-preview',
        trigger: 'btn-grupo-icono-picker',
        fallback: 'fa-layer-group',
      });
    }

    cargarGrupos();
    cargarGruposOptions();
    cargarRubros();

    document.querySelectorAll('.rubros-tab').forEach(function (btn) {
      btn.addEventListener('click', function () {
        activarTab(btn.dataset.tab);
      });
    });

    if (btnNuevo) {
      btnNuevo.addEventListener('click', function () {
        resetFormRubro();
        mostrarFormulario(true);
        setTimeout(function () { if (nombreInput) nombreInput.focus(); }, 100);
      });
    }

    if (btnCancelar) btnCancelar.addEventListener('click', function () { mostrarFormulario(false); });
    if (form) form.addEventListener('submit', guardarRubro);

    if (btnNuevoGrupo) {
      btnNuevoGrupo.addEventListener('click', function () {
        resetFormGrupo();
        mostrarFormularioGrupo(true);
        setTimeout(function () { if (grupoNombreInput) grupoNombreInput.focus(); }, 100);
      });
    }

    if (btnCancelarGrupo) btnCancelarGrupo.addEventListener('click', function () { mostrarFormularioGrupo(false); });
    if (formGrupo) formGrupo.addEventListener('submit', guardarGrupo);

    if (nombreInput && slugInput) {
      nombreInput.addEventListener('input', function () {
        if (!document.getElementById('rubro-id').value) {
          slugInput.value = slugify(nombreInput.value);
        }
      });
    }

    if (grupoNombreInput && grupoSlugInput) {
      grupoNombreInput.addEventListener('input', function () {
        if (!document.getElementById('grupo-id').value) {
          grupoSlugInput.value = slugify(grupoNombreInput.value);
        }
      });
    }

    if (iconoInput) iconoInput.addEventListener('input', actualizarPreviewIcono);
    if (grupoIconoInput) grupoIconoInput.addEventListener('input', actualizarPreviewIconoGrupo);

    document.querySelectorAll('#tabla-rubros th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.dataset.sort;
        if (ordenActual.col === col) {
          ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenActual.col = col;
          ordenActual.dir = 'ASC';
        }
        rubroPage = 1;
        cargarRubros();
      });
    });

    document.querySelectorAll('#tabla-grupos th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.dataset.sort;
        if (ordenGrupoActual.col === col) {
          ordenGrupoActual.dir = ordenGrupoActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenGrupoActual.col = col;
          ordenGrupoActual.dir = 'ASC';
        }
        grupoPage = 1;
        cargarGrupos();
      });
    });

    var tbodyRubros = document.querySelector('#tabla-rubros tbody');
    if (tbodyRubros) {
      tbodyRubros.addEventListener('click', function (ev) {
        var moveBtn = ev.target.closest('.btn-move-orden');
        if (moveBtn) {
          moverOrden(moveBtn.dataset.tipo, parseInt(moveBtn.dataset.id, 10), moveBtn.dataset.direction);
          return;
        }
        var btn = ev.target.closest('button');
        if (!btn) return;
        var id = btn.dataset.id;
        var accion = btn.dataset.accion;

        if (accion === 'editar') {
          var tr = btn.closest('tr');
          var rub = {};
          try { rub = JSON.parse(tr.dataset.json); } catch (e) { return; }

          document.getElementById('rubro-id').value = rub.id_rubro;
          document.getElementById('rubro-nombre').value = rub.nombre || '';
          document.getElementById('rubro-orden').value = rub.orden || 0;
          document.getElementById('rubro-estado').value = rub.estado || 'activo';
          document.getElementById('rubro-icono').value = normalizarIconoClase(rub.icono);
          document.getElementById('rubro-form-title').textContent = 'Editar rubro';
          if (slugInput) slugInput.value = rub.slug || '';
          if (slugWrap) slugWrap.style.display = 'block';
          poblarSelectGrupos(rub.id_grupo);
          actualizarPreviewIcono();
          activarTab('rubros');
          mostrarFormulario(true);
        } else if (accion === 'eliminar') {
          eliminarRubro(id);
        }
      });
    }

    var tbodyGrupos = document.querySelector('#tabla-grupos tbody');
    if (tbodyGrupos) {
      tbodyGrupos.addEventListener('click', function (ev) {
        var moveBtn = ev.target.closest('.btn-move-orden');
        if (moveBtn) {
          moverOrden(moveBtn.dataset.tipo, parseInt(moveBtn.dataset.id, 10), moveBtn.dataset.direction);
          return;
        }
        var btn = ev.target.closest('button');
        if (!btn) return;
        var id = btn.dataset.id;
        var accion = btn.dataset.accion;

        if (accion === 'editar-grupo') {
          var tr = btn.closest('tr');
          var gr = {};
          try { gr = JSON.parse(tr.dataset.json); } catch (e) { return; }

          document.getElementById('grupo-id').value = gr.id_grupo;
          document.getElementById('grupo-nombre').value = gr.nombre || '';
          document.getElementById('grupo-orden').value = gr.orden || 0;
          document.getElementById('grupo-estado').value = gr.estado || 'activo';
          var portadaChk = document.getElementById('grupo-mostrar-portada');
          if (portadaChk) portadaChk.checked = Number(gr.mostrar_portada) === 1;
          document.getElementById('grupo-icono').value = normalizarIconoClase(gr.icono || 'fa-layer-group');
          document.getElementById('grupo-form-title').textContent = 'Editar grupo';
          if (grupoSlugInput) grupoSlugInput.value = gr.slug || '';
          if (grupoSlugWrap) grupoSlugWrap.style.display = 'block';
          actualizarPreviewIconoGrupo();
          mostrarFormularioGrupo(true);
        } else if (accion === 'eliminar-grupo') {
          eliminarGrupo(id);
        }
      });
    }

    var btnFiltrar = document.getElementById('rubro-btn-filtrar');
    var btnLimpiar = document.getElementById('rubro-btn-limpiar');
    if (btnFiltrar) btnFiltrar.addEventListener('click', aplicarFiltros);
    if (btnLimpiar) btnLimpiar.addEventListener('click', limpiarFiltros);

    var btnFiltrarGrupo = document.getElementById('grupo-btn-filtrar');
    var btnLimpiarGrupo = document.getElementById('grupo-btn-limpiar');
    if (btnFiltrarGrupo) btnFiltrarGrupo.addEventListener('click', aplicarFiltrosGrupo);
    if (btnLimpiarGrupo) btnLimpiarGrupo.addEventListener('click', limpiarFiltrosGrupo);

    var filtroQ = document.getElementById('rubro-filtro-q');
    if (filtroQ) {
      filtroQ.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter') {
          ev.preventDefault();
          aplicarFiltros();
        }
      });
    }

    var filtroQGrupo = document.getElementById('grupo-filtro-q');
    if (filtroQGrupo) {
      filtroQGrupo.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter') {
          ev.preventDefault();
          aplicarFiltrosGrupo();
        }
      });
    }
  });
})();
