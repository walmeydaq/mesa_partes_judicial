(function () {
  'use strict';

  const API_HORARIOS = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/repartidores_horarios_model.php')
    : 'models/repartidores_horarios_model.php';
  const ES_ADMIN = !!(window.REP_HORARIOS_CTX && window.REP_HORARIOS_CTX.esAdmin);
  const COLS_TABLA = ES_ADMIN ? 5 : 4;
  const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];

  let horPage = 1;
  let horPerPage = 15;
  let filtrosHorarios = { id_repartidor: '', dia_semana: '', hora_desde: '', hora_hasta: '', estado: 'activo' };
  let ordenActual = { col: 'dia_semana', dir: 'ASC' };
  let moduleFilters = null;
  let horariosCache = {};

  const horariosMaestros = {
    esAdmin: true,
    soloPropio: false,
    repartidores: [],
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

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-horarios th.sortable').forEach((th) => {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function paintHorariosPagination(data) {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') {
      return;
    }
    AdminPagination.render(container, {
      currentPage: data.page ?? data.current ?? horPage,
      totalPages: data.total_pages ?? data.pages ?? 1,
      totalItems: data.total_items ?? 0,
      perPage: data.per_page ?? data.limit ?? horPerPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: (p) => {
        horPage = p;
        cargarHorarios();
      },
      onPerPageChange: (n) => {
        horPerPage = n;
        horPage = 1;
        cargarHorarios();
      },
    });
  }

  function renderRepartidorOptions(selectedId = '') {
    const fieldRep = document.getElementById('hor-repartidor');
    if (!fieldRep || fieldRep.tagName !== 'SELECT') return;

    const optRep = horariosMaestros.repartidores
      .map((r) => `<option value="${esc(String(r.id_repartidor))}">${esc(r.nombre_repartidor)}</option>`)
      .join('');
    fieldRep.innerHTML = '<option value="">Seleccione Repartidor...</option>' + optRep;

    if (selectedId) {
      fieldRep.value = String(selectedId);
    }
  }

  function applyRepartidorFieldMode(selectedId = '') {
    const fieldRep = document.getElementById('hor-repartidor');
    if (!fieldRep || horariosMaestros.repartidores.length === 0) return;

    const idDefault = selectedId || String(horariosMaestros.repartidores[0].id_repartidor);

    if (fieldRep.tagName === 'SELECT') {
      renderRepartidorOptions(selectedId);
      fieldRep.disabled = false;
      if (selectedId) fieldRep.value = String(selectedId);
      return;
    }

    fieldRep.value = idDefault;
  }

  function leerFiltrosHorarios() {
    const fRep = document.getElementById('f-repartidor');
    const fDia = document.getElementById('f-dia');
    const fDesde = document.getElementById('f-hora-desde');
    const fHasta = document.getElementById('f-hora-hasta');
    const fEstado = document.getElementById('f-estado');
    return {
      id_repartidor: fRep ? fRep.value : '',
      dia_semana: fDia ? fDia.value : '',
      hora_desde: fDesde ? fDesde.value : '',
      hora_hasta: fHasta ? fHasta.value : '',
      estado: fEstado ? fEstado.value : '',
    };
  }

  function poblarFiltroRepartidores() {
    const sel = document.getElementById('f-repartidor');
    if (!sel) return;
    const valorActual = sel.value;
    sel.innerHTML =
      '<option value="">Todos</option>' +
      horariosMaestros.repartidores
        .map((r) => `<option value="${esc(String(r.id_repartidor))}">${esc(r.nombre_repartidor)}</option>`)
        .join('');
    if (valorActual) sel.value = valorActual;
  }

  async function cargarHorarios() {
    const pagBox = document.getElementById('pagination-container');
    if (pagBox) {
      pagBox.innerHTML = '';
    }
    const params = new URLSearchParams({
      action: 'list',
      page: String(horPage),
      per_page: String(horPerPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
    });
    if (filtrosHorarios.id_repartidor) params.append('id_repartidor', filtrosHorarios.id_repartidor);
    if (filtrosHorarios.dia_semana) params.append('dia_semana', filtrosHorarios.dia_semana);
    if (filtrosHorarios.hora_desde) params.append('hora_desde', filtrosHorarios.hora_desde);
    if (filtrosHorarios.hora_hasta) params.append('hora_hasta', filtrosHorarios.hora_hasta);
    if (filtrosHorarios.estado) params.append('estado', filtrosHorarios.estado);
    const res = await fetch(`${API_HORARIOS}?${params.toString()}`, { credentials: 'same-origin' }).then((r) => r.json());
    const tbody = document.querySelector('#tabla-horarios tbody');
    if (!tbody) return;
    if (res.ok) {
      horPerPage = res.per_page ?? res.limit ?? horPerPage;
      horariosCache = {};
      actualizarIconosOrden();
      if (!res.data || res.data.length === 0) {
        tbody.innerHTML = adminEmptyRow(COLS_TABLA, 'fas fa-clock', 'No hay horarios en esta página.');
        paintHorariosPagination(res);
        return;
      }
      tbody.innerHTML = res.data
        .map((h) => {
          horariosCache[h.id_horario] = h;
          const horaIni = esc(String(h.hora_inicio || '').substring(0, 5));
          const horaFin = esc(String(h.hora_fin || '').substring(0, 5));
          const badgeClass = h.estado === 'activo' ? 'bg-success' : 'bg-danger';
          return `
            <tr>
                ${ES_ADMIN ? `<td><strong>${esc(h.nombre_repartidor)}</strong></td>` : ''}
                <td>${esc(h.dia_semana)}</td>
                <td><i class="far fa-clock"></i> ${horaIni} - ${horaFin}</td>
                <td><span class="badge ${badgeClass}">${esc(String(h.estado || '').toUpperCase())}</span></td>
                <td>
                    <div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap;">
                        <button type="button" class="btn small secondary" title="Editar horario" data-horario-action="edit" data-id="${esc(String(h.id_horario))}"><i class="fas fa-edit"></i></button>
                        <button type="button" class="btn small danger" title="Eliminar horario" data-horario-action="delete" data-id="${esc(String(h.id_horario))}"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
        `;
        })
        .join('');
      paintHorariosPagination(res);
    } else {
      tbody.innerHTML = adminEmptyRow(COLS_TABLA, 'fas fa-circle-exclamation', res.msg || 'No se pudo cargar el listado.');
    }
  }

  async function cargarMaestros() {
    const res = await fetch(`${API_HORARIOS}?action=get_maestros`, { credentials: 'same-origin' }).then((r) => r.json());
    if (!res.ok) return;

    horariosMaestros.esAdmin = window.REP_HORARIOS_CTX?.esAdmin ?? !res.solo_propio;
    horariosMaestros.soloPropio = !!res.solo_propio;
    horariosMaestros.repartidores = Array.isArray(res.repartidores) ? res.repartidores : [];

    poblarFiltroRepartidores();
    applyRepartidorFieldMode();
  }

  function editHorario(h) {
    document.getElementById('panel-form-horario').style.display = 'block';
    document.getElementById('hor-id').value = h.id_horario;
    document.getElementById('hor-dia').value = h.dia_semana;
    document.getElementById('hor-inicio').value = h.hora_inicio;
    document.getElementById('hor-fin').value = h.hora_fin;
    document.getElementById('hor-estado').value = h.estado;
    document.getElementById('hor-form-title').textContent = 'Editar Horario';

    applyRepartidorFieldMode(String(h.id_repartidor));

    setTimeout(() => document.getElementById('panel-form-horario').scrollIntoView({ behavior: 'smooth' }), 50);
  }

  async function deleteHorario(id) {
    if (!confirm('¿Eliminar esta programación de horario?')) return;
    const fd = new FormData();
    fd.append('id_horario', id);
    fd.append('action', 'delete');
    const res = await fetch(API_HORARIOS, { method: 'POST', body: fd, credentials: 'same-origin' }).then((r) => r.json());
    if (res.ok) cargarHorarios();
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    if (window.REP_HORARIOS_CTX) {
      horariosMaestros.esAdmin = !!window.REP_HORARIOS_CTX.esAdmin;
    }
    filtrosHorarios = leerFiltrosHorarios();

    document.getElementById('form-horario').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fieldRep = document.getElementById('hor-repartidor');
      const wasDisabled = fieldRep?.tagName === 'SELECT' && fieldRep.disabled;
      if (wasDisabled) fieldRep.disabled = false;
      const fd = new FormData(e.target);
      if (wasDisabled) fieldRep.disabled = true;
      if (fieldRep?.tagName === 'HIDDEN' && !fieldRep.value && horariosMaestros.repartidores.length > 0) {
        fieldRep.value = String(horariosMaestros.repartidores[0].id_repartidor);
      }
      fd.append('action', 'save');
      const res = await fetch(API_HORARIOS, { method: 'POST', body: fd, credentials: 'same-origin' }).then((r) => r.json());
      if (res.ok) {
        alert(res.msg);
        document.getElementById('panel-form-horario').style.display = 'none';
        document.getElementById('form-horario').reset();
        document.getElementById('hor-id').value = '';
        horPage = 1;
        cargarHorarios();
      } else {
        alert('Error: ' + res.msg);
      }
    });

    document.getElementById('btn-nuevo-horario').addEventListener('click', () => {
      document.getElementById('form-horario').reset();
      document.getElementById('hor-id').value = '';
      document.getElementById('hor-form-title').textContent = 'Programar Nuevo Horario';
      applyRepartidorFieldMode();
      document.getElementById('panel-form-horario').style.display = 'block';
      setTimeout(() => document.getElementById('panel-form-horario').scrollIntoView({ behavior: 'smooth' }), 50);
    });

    document.getElementById('btn-hor-cancelar').addEventListener('click', () => {
      document.getElementById('panel-form-horario').style.display = 'none';
      document.getElementById('panel-listado').scrollIntoView({ behavior: 'smooth' });
    });

    document.getElementById('btn-filtrar')?.addEventListener('click', () => {
      filtrosHorarios = leerFiltrosHorarios();
      horPage = 1;
      cargarHorarios();
      moduleFilters?.refreshBadge();
    });

    document.getElementById('btn-limpiar')?.addEventListener('click', () => {
      const fRep = document.getElementById('f-repartidor');
      const fDia = document.getElementById('f-dia');
      const fDesde = document.getElementById('f-hora-desde');
      const fHasta = document.getElementById('f-hora-hasta');
      const fEstado = document.getElementById('f-estado');
      if (fRep) fRep.value = '';
      if (fDia) fDia.value = '';
      if (fDesde) fDesde.value = '';
      if (fHasta) fHasta.value = '';
      if (fEstado) fEstado.value = 'activo';
      filtrosHorarios = leerFiltrosHorarios();
      horPage = 1;
      cargarHorarios();
      moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-horarios th.sortable').forEach((th) => {
      th.addEventListener('click', () => {
        const col = th.dataset.sort;
        if (!col) return;
        if (ordenActual.col === col) {
          ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenActual.col = col;
          ordenActual.dir = 'ASC';
        }
        horPage = 1;
        cargarHorarios();
      });
    });

    document.getElementById('tabla-horarios')?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-horario-action]');
      if (!btn) return;

      const action = btn.getAttribute('data-horario-action');
      const id = parseInt(btn.getAttribute('data-id') || '0', 10);
      if (!id) return;

      if (action === 'edit') {
        const h = horariosCache[id];
        if (h) editHorario(h);
      } else if (action === 'delete') {
        deleteHorario(id);
      }
    });

    await cargarMaestros();
    cargarHorarios();
  });
})();
