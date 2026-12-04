(function () {
  'use strict';

  const API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/newsletter_model.php')
    : 'models/newsletter_model.php';

  const ESTADO_SUB = { pendiente: 'Pendiente', activo: 'Activo', baja: 'Baja' };
  const ESTADO_CAMP = {
    borrador: 'Borrador',
    enviando: 'Enviando',
    enviada: 'Enviada',
    cancelada: 'Cancelada',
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

  function csrf() {
    return window.NL_CSRF
      || document.querySelector('#form-nl-camp input[name="csrf_token"]')?.value
      || '';
  }

  function showMsg(text, ok) {
    const el = document.getElementById('nl-message');
    if (!el) return;
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'ok' : 'err');
    el.style.display = 'block';
  }

  function emptyRow(cols, msg) {
    return (typeof AdminEmptyState !== 'undefined')
      ? AdminEmptyState.tableRow(cols, { icon: 'fa-newspaper', message: msg })
      : '<tr><td colspan="' + cols + '" style="text-align:center;">' + esc(msg) + '</td></tr>';
  }

  async function fetchJSON(url, options) {
    const res = await fetch(url, { credentials: 'same-origin', ...(options || {}) });
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch (e) {
      console.error(text);
      throw new Error('Respuesta inválida');
    }
  }

  let subPage = 1;
  let subPerPage = 15;
  let subOrden = { col: 'fecha_alta', dir: 'DESC' };
  let subFiltros = { busqueda: '', estado: '' };
  let campPage = 1;

  function showTab(tab) {
    const subs = document.getElementById('panel-nl-subs');
    const camp = document.getElementById('panel-nl-camp');
    const form = document.getElementById('panel-nl-form-camp');
    if (subs) subs.style.display = tab === 'subs' ? '' : 'none';
    if (camp) camp.style.display = tab === 'camp' ? '' : 'none';
    if (form) form.style.display = tab === 'form' ? '' : 'none';
    document.getElementById('nl-tab-subs')?.classList.toggle('primary', tab === 'subs');
    document.getElementById('nl-tab-subs')?.classList.toggle('secondary', tab !== 'subs');
    document.getElementById('nl-tab-camp')?.classList.toggle('primary', tab === 'camp' || tab === 'form');
    document.getElementById('nl-tab-camp')?.classList.toggle('secondary', tab !== 'camp' && tab !== 'form');
  }

  async function cargarSubs() {
    const q = new URLSearchParams({
      action: 'list_suscriptores',
      page: String(subPage),
      per_page: String(subPerPage),
      sort: subOrden.col,
      dir: subOrden.dir,
      busqueda: subFiltros.busqueda,
      estado: subFiltros.estado,
    });
    const data = await fetchJSON(API + '?' + q.toString());
    const tbody = document.querySelector('#tabla-nl-subs tbody');
    if (!tbody) return;
    if (!data.ok || !data.items || !data.items.length) {
      tbody.innerHTML = emptyRow(5, 'Sin suscriptores');
    } else {
      tbody.innerHTML = data.items.map((r) => {
        const fecha = r.fecha_alta ? String(r.fecha_alta).replace(' ', ' · ') : '—';
        const conf = r.fecha_confirmacion || '—';
        return '<tr>'
          + '<td>' + esc(fecha) + '</td>'
          + '<td>' + esc(r.email) + '</td>'
          + '<td>' + esc(ESTADO_SUB[r.estado] || r.estado) + '</td>'
          + '<td>' + esc(conf) + '</td>'
          + '<td style="text-align:center;">'
          + (r.estado !== 'baja'
            ? '<button type="button" class="btn secondary small nl-baja" data-id="' + esc(r.id_suscriptor) + '">Baja</button>'
            : '—')
          + '</td></tr>';
      }).join('');
    }
    const box = document.getElementById('pagination-subs');
    if (box && typeof AdminPagination !== 'undefined') {
      AdminPagination.render(box, {
        currentPage: data.page || 1,
        totalPages: data.total_pages || 1,
        totalItems: data.total_items || 0,
        perPage: data.per_page || subPerPage,
        perPageOptions: [15, 25, 50, 100],
        onPageChange: (p) => { subPage = p; cargarSubs(); },
        onPerPageChange: (pp) => { subPerPage = pp; subPage = 1; cargarSubs(); },
      });
    }
  }

  async function cargarCamp() {
    const q = new URLSearchParams({ action: 'list_campanas', page: String(campPage), per_page: '15' });
    const data = await fetchJSON(API + '?' + q.toString());
    const tbody = document.querySelector('#tabla-nl-camp tbody');
    if (!tbody) return;
    if (!data.ok || !data.items || !data.items.length) {
      tbody.innerHTML = emptyRow(5, 'Sin campañas');
    } else {
      tbody.innerHTML = data.items.map((r) => {
        const fecha = r.fecha_creacion || '—';
        const prog = (r.enviados || 0) + ' / ' + (r.fallidos || 0)
          + (r.total_destinatarios ? ' (de ' + r.total_destinatarios + ')' : '');
        let acciones = '';
        if (r.estado === 'borrador') {
          acciones = '<button type="button" class="btn secondary small nl-edit-camp" data-id="' + esc(r.id_campana) + '">Editar</button> '
            + '<button type="button" class="btn primary small nl-send-camp" data-id="' + esc(r.id_campana) + '">Enviar</button>';
        } else if (r.estado === 'enviando') {
          acciones = '<button type="button" class="btn primary small nl-send-camp" data-id="' + esc(r.id_campana) + '">Continuar</button>';
        } else {
          acciones = '—';
        }
        return '<tr>'
          + '<td>' + esc(fecha) + '</td>'
          + '<td>' + esc(r.asunto) + '</td>'
          + '<td>' + esc(ESTADO_CAMP[r.estado] || r.estado) + '</td>'
          + '<td>' + esc(prog) + '</td>'
          + '<td style="text-align:center;">' + acciones + '</td></tr>';
      }).join('');
    }
    const box = document.getElementById('pagination-camp');
    if (box && typeof AdminPagination !== 'undefined') {
      AdminPagination.render(box, {
        currentPage: data.page || 1,
        totalPages: data.total_pages || 1,
        totalItems: data.total_items || 0,
        perPage: data.per_page || 15,
        onPageChange: (p) => { campPage = p; cargarCamp(); },
      });
    }
  }

  function abrirFormCamp(data) {
    showTab('form');
    document.getElementById('nl-form-camp-title').textContent = data ? 'Editar campaña' : 'Nueva campaña';
    document.getElementById('nl-camp-id').value = data ? data.id_campana : '';
    document.getElementById('nl-camp-asunto').value = data ? (data.asunto || '') : '';
    document.getElementById('nl-camp-html').value = data ? (data.cuerpo_html || '') : '';
    document.getElementById('nl-envio-progreso').style.display = 'none';
  }

  async function guardarCampana() {
    const fd = new FormData(document.getElementById('form-nl-camp'));
    fd.set('action', 'guardar_campana');
    fd.set('csrf_token', csrf());
    const json = await fetchJSON(API, { method: 'POST', body: fd });
    showMsg(json.msg || (json.ok ? 'Guardado' : 'Error'), !!json.ok);
    if (json.ok && json.id_campana) {
      document.getElementById('nl-camp-id').value = json.id_campana;
    }
    return json;
  }

  async function enviarLotes(idCampana) {
    const prog = document.getElementById('nl-envio-progreso');
    if (prog) {
      prog.style.display = 'block';
      prog.textContent = 'Enviando…';
    }
    let done = false;
    let guard = 0;
    let lastJson = null;
    while (!done && guard < 500) {
      guard++;
      const fd = new FormData();
      fd.set('action', 'enviar_lote');
      fd.set('id_campana', String(idCampana));
      fd.set('csrf_token', csrf());
      const json = await fetchJSON(API, { method: 'POST', body: fd });
      lastJson = json;
      if (!json.ok) {
        showMsg(json.msg || 'Error al enviar', false);
        if (prog) prog.textContent = json.msg || 'Error al enviar';
        showTab('camp');
        cargarCamp();
        return;
      }
      const c = json.campana || {};
      if (prog) {
        prog.textContent = 'Progreso: ' + (c.enviados || 0) + ' enviados, '
          + (c.fallidos || 0) + ' fallidos'
          + (c.total_destinatarios ? ' / ' + c.total_destinatarios : '')
          + (json.done ? ' — completado' : '…');
      }
      done = !!json.done;
    }
    const c = (lastJson && lastJson.campana) || {};
    const enviados = Number(c.enviados || 0);
    const fallidos = Number(c.fallidos || 0);
    if (enviados <= 0 && fallidos > 0) {
      showMsg(lastJson?.msg || 'No se pudo enviar la campaña. Revisa SMTP.', false);
    } else if (fallidos > 0) {
      showMsg('Campaña enviada con ' + fallidos + ' fallos.', true);
    } else {
      showMsg('Campaña enviada.', true);
    }
    showTab('camp');
    cargarCamp();
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('nl-tab-subs')?.addEventListener('click', () => {
      showTab('subs');
      cargarSubs();
    });
    document.getElementById('nl-tab-camp')?.addEventListener('click', () => {
      showTab('camp');
      cargarCamp();
    });
    document.getElementById('nl-btn-refresh-subs')?.addEventListener('click', () => cargarSubs());
    document.getElementById('nl-btn-filtrar')?.addEventListener('click', () => {
      subFiltros = {
        busqueda: document.getElementById('nl-f-busqueda')?.value?.trim() || '',
        estado: document.getElementById('nl-f-estado')?.value || '',
      };
      subPage = 1;
      cargarSubs();
    });
    document.getElementById('nl-btn-limpiar')?.addEventListener('click', () => {
      const b = document.getElementById('nl-f-busqueda');
      const e = document.getElementById('nl-f-estado');
      if (b) b.value = '';
      if (e) e.value = '';
      subFiltros = { busqueda: '', estado: '' };
      subPage = 1;
      cargarSubs();
    });
    document.getElementById('nl-btn-export')?.addEventListener('click', (ev) => {
      ev.preventDefault();
      const est = document.getElementById('nl-f-estado')?.value || '';
      window.location.href = API + '?action=export_csv&estado=' + encodeURIComponent(est);
    });

    document.querySelector('#tabla-nl-subs')?.addEventListener('click', async (ev) => {
      const btn = ev.target.closest('.nl-baja');
      if (!btn) return;
      if (!confirm('¿Dar de baja a este suscriptor?')) return;
      const fd = new FormData();
      fd.set('action', 'baja_manual');
      fd.set('id_suscriptor', btn.getAttribute('data-id'));
      fd.set('csrf_token', csrf());
      const json = await fetchJSON(API, { method: 'POST', body: fd });
      showMsg(json.msg || '', !!json.ok);
      if (json.ok) cargarSubs();
    });

    document.querySelector('#tabla-nl-subs thead')?.addEventListener('click', (ev) => {
      const th = ev.target.closest('th.sortable');
      if (!th) return;
      const col = th.dataset.sort;
      if (!col) return;
      if (subOrden.col === col) {
        subOrden.dir = subOrden.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        subOrden = { col: col, dir: 'DESC' };
      }
      document.querySelectorAll('#tabla-nl-subs th.sortable').forEach((el) => {
        el.classList.remove('asc', 'desc');
        if (el.dataset.sort === subOrden.col) el.classList.add(subOrden.dir.toLowerCase());
      });
      cargarSubs();
    });

    document.getElementById('nl-btn-nueva-camp')?.addEventListener('click', () => abrirFormCamp(null));
    document.getElementById('nl-btn-cancel-camp')?.addEventListener('click', () => {
      showTab('camp');
      cargarCamp();
    });

    document.getElementById('form-nl-camp')?.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      await guardarCampana();
    });

    document.getElementById('nl-btn-guardar-enviar')?.addEventListener('click', async () => {
      const json = await guardarCampana();
      if (!json.ok || !json.id_campana) return;
      if (!confirm('¿Enviar esta campaña a todos los suscriptores activos?')) return;
      await enviarLotes(json.id_campana);
    });

    document.querySelector('#tabla-nl-camp')?.addEventListener('click', async (ev) => {
      const edit = ev.target.closest('.nl-edit-camp');
      const send = ev.target.closest('.nl-send-camp');
      if (edit) {
        const id = edit.getAttribute('data-id');
        const json = await fetchJSON(API + '?action=obtener_campana&id_campana=' + encodeURIComponent(id));
        if (json.ok) abrirFormCamp(json.data);
        else showMsg(json.msg || 'Error', false);
      }
      if (send) {
        const id = send.getAttribute('data-id');
        if (!confirm('¿Continuar / iniciar el envío de esta campaña?')) return;
        showTab('form');
        document.getElementById('nl-camp-id').value = id;
        await enviarLotes(id);
      }
    });

    showTab('subs');
    cargarSubs();
  });
})();
