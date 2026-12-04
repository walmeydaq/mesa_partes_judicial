(function () {
  'use strict';
  const API = typeof adminModuleUrl === 'function'
    ? adminModuleUrl('models/encuestas_model.php')
    : 'models/encuestas_model.php';

  const $ = (id) => document.getElementById(id);
  let ambitoTab = '';
  let page = 1;
  let perPage = 15;
  let filtros = { q: '', estado: '' };
  let lockedPreguntas = false;

  function csrf() {
    return window.ENC_CSRF || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  }

  function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function msg(text, ok) {
    const el = $('enc-message');
    if (!el) return;
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'ok' : 'err');
    el.style.display = 'block';
    setTimeout(() => { el.style.display = 'none'; }, 4500);
  }

  function toLocalInput(dt) {
    if (!dt) return '';
    const s = String(dt).replace(' ', 'T').slice(0, 16);
    return s;
  }

  function fromLocalInput(v) {
    if (!v) return '';
    return String(v).replace('T', ' ') + (String(v).length === 16 ? ':00' : '');
  }

  function mostrarForm(show) {
    const form = $('panel-enc-form');
    const list = $('panel-enc-list');
    const res = $('panel-enc-resultados');
    if (res) res.style.display = 'none';
    if (!form) return;
    form.style.display = show ? 'block' : 'none';
    if (show) setTimeout(() => form.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
    else list?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function mostrarResultados(show) {
    const panel = $('panel-enc-resultados');
    if (!panel) return;
    panel.style.display = show ? 'block' : 'none';
    if (show) setTimeout(() => panel.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
  }

  function opcionHtml(op) {
    const data = (typeof op === 'string')
      ? { texto: op, url_imagen: '' }
      : { texto: (op && op.texto) || '', url_imagen: (op && op.url_imagen) || '' };
    const uid = 'enc-op-img-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7);
    const has = !!(data.url_imagen && String(data.url_imagen).trim());
    return `<div class="enc-op-row" data-url-imagen="${esc(data.url_imagen || '')}">
      <input type="text" class="enc-op-input filter-input" value="${esc(data.texto || '')}" placeholder="Texto de la opción" ${lockedPreguntas ? 'disabled' : ''}>
      <div class="admin-media enc-op-media" data-admin-media data-op-media>
        <label class="admin-media-tile${has ? ' has-image' : ''}" for="${uid}" title="Foto de la opción (opcional)">
          <input type="file" id="${uid}" class="admin-media-tile__input enc-op-img" accept="image/jpeg,image/png,image/webp,image/gif" ${lockedPreguntas ? 'disabled' : ''}>
          <span class="admin-media-tile__plus" aria-hidden="true"><i class="fas fa-plus"></i></span>
          <img src="${has ? esc('/' + String(data.url_imagen).replace(/^\/+/, '')) : ''}" alt="" class="admin-media-tile__img" ${has ? '' : 'hidden'} data-image-path="${esc(data.url_imagen || '')}">
        </label>
        <button type="button" class="admin-media-clear" ${has ? '' : 'hidden'} aria-label="Quitar imagen" title="Quitar">&times;</button>
      </div>
      ${lockedPreguntas ? '' : '<button type="button" class="btn small danger enc-op-del" title="Quitar opción"><i class="fas fa-times"></i></button>'}
    </div>`;
  }

  function preguntaMediaHtml(urlImagen, idx) {
    const uid = 'enc-p-img-' + idx + '-' + Date.now();
    const has = !!(urlImagen && String(urlImagen).trim());
    return `<div class="enc-pregunta__media">
      <label>Imagen de la pregunta (opcional)</label>
      <small style="display:block;color:#6b7280;font-size:0.75rem;margin-bottom:6px;">JPG, PNG o WEBP — máx. 5 MB.</small>
      <div class="admin-media" data-admin-media data-q-media>
        <label class="admin-media-tile${has ? ' has-image' : ''}" for="${uid}" title="Agregar o cambiar imagen">
          <input type="file" id="${uid}" class="admin-media-tile__input enc-p-img" accept="image/jpeg,image/png,image/webp,image/gif" ${lockedPreguntas ? 'disabled' : ''}>
          <span class="admin-media-tile__plus" aria-hidden="true"><i class="fas fa-plus"></i></span>
          <img src="${has ? esc('/' + String(urlImagen).replace(/^\/+/, '')) : ''}" alt="" class="admin-media-tile__img" ${has ? '' : 'hidden'} data-image-path="${esc(urlImagen || '')}">
        </label>
        <button type="button" class="admin-media-clear enc-p-img-clear" ${has ? '' : 'hidden'} aria-label="Quitar imagen" title="Quitar">&times;</button>
      </div>
    </div>`;
  }

  function preguntaHtml(p, idx) {
    const tipo = p.tipo || 'opcion_unica';
    const tipos = window.ENC_TIPOS || {};
    const opts = Object.keys(tipos).map((k) =>
      `<option value="${esc(k)}" ${k === tipo ? 'selected' : ''}>${esc(tipos[k])}</option>`
    ).join('');
    const conOps = tipo === 'opcion_unica' || tipo === 'opcion_multiple';
    const meta = p.meta || {};
    let opsList = (p.opciones || []).map((o) => (typeof o === 'string' ? { texto: o, url_imagen: '' } : {
      texto: o.texto || '',
      url_imagen: o.url_imagen || '',
    }));
    if (conOps && !opsList.length) opsList = [{ texto: '', url_imagen: '' }, { texto: '', url_imagen: '' }];
    const urlImg = p.url_imagen || '';
    return `<div class="enc-pregunta" data-idx="${idx}" data-url-imagen="${esc(urlImg)}">
      <div class="form-row">
        <div class="form-group"><label>Tipo</label>
          <select class="enc-p-tipo filter-input" ${lockedPreguntas ? 'disabled' : ''}>${opts}</select>
        </div>
        <div class="form-group" style="flex:2"><label>Enunciado</label>
          <input type="text" class="enc-p-enun filter-input" value="${esc(p.enunciado || '')}" maxlength="500" ${lockedPreguntas ? 'disabled' : ''}>
        </div>
        <div class="form-group"><label><input type="checkbox" class="enc-p-obl" ${p.obligatoria === 0 || p.obligatoria === false ? '' : 'checked'} ${lockedPreguntas ? 'disabled' : ''}> Obligatoria</label></div>
        <div class="form-group">${lockedPreguntas ? '' : `<button type="button" class="btn small danger enc-p-del" title="Quitar"><i class="fas fa-trash"></i></button>`}</div>
      </div>
      <div class="enc-p-escala form-row" style="${tipo === 'escala' ? '' : 'display:none'}">
        <div class="form-group"><label>Mín</label><input type="number" class="enc-p-min filter-input" value="${esc(meta.min != null ? meta.min : 1)}" ${lockedPreguntas ? 'disabled' : ''}></div>
        <div class="form-group"><label>Máx</label><input type="number" class="enc-p-max filter-input" value="${esc(meta.max != null ? meta.max : 5)}" ${lockedPreguntas ? 'disabled' : ''}></div>
      </div>
      ${preguntaMediaHtml(urlImg, idx)}
      <div class="enc-pregunta__ops" style="${conOps ? '' : 'display:none'}">
        <label>Opciones <small style="font-weight:400;color:#6b7280;">(texto + foto opcional)</small></label>
        <div class="enc-ops-list">${opsList.map((t) => opcionHtml(t)).join('')}</div>
        ${lockedPreguntas ? '' : '<button type="button" class="btn secondary small enc-add-op">+ Opción</button>'}
      </div>
    </div>`;
  }

  function bindOpcionMedia(row) {
    if (!row || typeof AdminMediaTile === 'undefined') return;
    const media = row.querySelector('[data-op-media]');
    if (!media || media.dataset.mediaTileBound === '1') return;
    AdminMediaTile.bind(media, {
      onChange: function (file, input, container) {
        if (file && file.size > 5 * 1024 * 1024) {
          alert('La imagen no debe superar 5 MB.');
          AdminMediaTile.clear(container);
          return;
        }
        row.dataset.urlImagen = '';
      },
      onClear: function () {
        row.dataset.urlImagen = '';
      },
    });
  }

  function bindPreguntaMedia(card) {
    if (!card || typeof AdminMediaTile === 'undefined') return;
    const media = card.querySelector('[data-q-media]');
    if (!media || media.dataset.mediaTileBound === '1') return;
    AdminMediaTile.bind(media, {
      onChange: function (file, input, container) {
        if (file && file.size > 5 * 1024 * 1024) {
          alert('La imagen no debe superar 5 MB.');
          AdminMediaTile.clear(container);
          return;
        }
        card.dataset.urlImagen = '';
      },
      onClear: function () {
        card.dataset.urlImagen = '';
      },
    });
  }

  function renderPreguntas(list) {
    const box = $('enc-preguntas');
    if (!box) return;
    if (!list || !list.length) {
      box.innerHTML = lockedPreguntas ? '<p>Sin preguntas.</p>' : '';
      if (!lockedPreguntas) addPregunta();
      return;
    }
    box.innerHTML = list.map((p, i) => preguntaHtml(p, i)).join('');
    bindPreguntaEvents();
  }

  function bindPreguntaEvents() {
    const box = $('enc-preguntas');
    if (!box) return;
    box.querySelectorAll('.enc-p-tipo').forEach((sel) => {
      sel.addEventListener('change', () => {
        const card = sel.closest('.enc-pregunta');
        const t = sel.value;
        const ops = card.querySelector('.enc-pregunta__ops');
        const escEl = card.querySelector('.enc-p-escala');
        if (ops) ops.style.display = (t === 'opcion_unica' || t === 'opcion_multiple') ? '' : 'none';
        if (escEl) escEl.style.display = t === 'escala' ? '' : 'none';
      });
    });
    box.querySelectorAll('.enc-p-del').forEach((btn) => {
      btn.addEventListener('click', () => {
        btn.closest('.enc-pregunta')?.remove();
      });
    });
    box.querySelectorAll('.enc-add-op').forEach((btn) => {
      btn.addEventListener('click', () => {
        const list = btn.parentElement.querySelector('.enc-ops-list');
        if (list) {
          list.insertAdjacentHTML('beforeend', opcionHtml({ texto: '', url_imagen: '' }));
          const row = list.querySelector('.enc-op-row:last-child');
          if (row) {
            bindOpcionMedia(row);
            row.querySelector('.enc-op-del')?.addEventListener('click', () => row.remove());
          }
        }
      });
    });
    box.querySelectorAll('.enc-op-del').forEach((btn) => {
      btn.addEventListener('click', () => btn.closest('.enc-op-row')?.remove());
    });
    box.querySelectorAll('.enc-pregunta').forEach((card) => {
      bindPreguntaMedia(card);
      card.querySelectorAll('.enc-op-row').forEach((row) => bindOpcionMedia(row));
    });
  }

  function addPregunta(p) {
    const box = $('enc-preguntas');
    if (!box || lockedPreguntas) return;
    const idx = box.querySelectorAll('.enc-pregunta').length;
    box.insertAdjacentHTML('beforeend', preguntaHtml(p || {
      tipo: 'opcion_unica',
      enunciado: '',
      obligatoria: 1,
      opciones: [{ texto: '', url_imagen: '' }, { texto: '', url_imagen: '' }],
      url_imagen: '',
    }, idx));
    bindPreguntaEvents();
  }

  function collectPreguntas(fd) {
    const out = [];
    let i = 0;
    document.querySelectorAll('#enc-preguntas .enc-pregunta').forEach((card) => {
      const tipo = card.querySelector('.enc-p-tipo')?.value || 'opcion_unica';
      const enunciado = card.querySelector('.enc-p-enun')?.value?.trim() || '';
      if (!enunciado) return;
      const obligatoria = card.querySelector('.enc-p-obl')?.checked ? 1 : 0;
      const item = {
        tipo,
        enunciado,
        obligatoria,
        url_imagen: card.dataset.urlImagen || '',
      };
      if (tipo === 'escala') {
        item.meta = {
          min: Number(card.querySelector('.enc-p-min')?.value || 1),
          max: Number(card.querySelector('.enc-p-max')?.value || 5),
        };
      }
      if (tipo === 'opcion_unica' || tipo === 'opcion_multiple') {
        const opciones = [];
        let oi = 0;
        card.querySelectorAll('.enc-op-row').forEach((row) => {
          const texto = row.querySelector('.enc-op-input')?.value?.trim() || '';
          if (!texto) return;
          const url_imagen = row.dataset.urlImagen || '';
          const fileInput = row.querySelector('.enc-op-img');
          if (fd && fileInput && fileInput.files && fileInput.files[0]) {
            fd.append('opcion_imagen_' + i + '_' + oi, fileInput.files[0]);
          }
          opciones.push({ texto, url_imagen });
          oi += 1;
        });
        item.opciones = opciones;
      }
      const fileInput = card.querySelector('.enc-p-img');
      if (fd && fileInput && fileInput.files && fileInput.files[0]) {
        fd.append('pregunta_imagen_' + i, fileInput.files[0]);
      }
      out.push(item);
      i += 1;
    });
    return out;
  }

  function bindEncuestaMedia() {
    const media = $('enc-imagen-media');
    if (!media || typeof AdminMediaTile === 'undefined') return;
    if (media.dataset.mediaTileBound === '1') return;
    AdminMediaTile.bind(media, {
      onChange: function (file, input, container) {
        if (file && file.size > 5 * 1024 * 1024) {
          alert('La imagen no debe superar 5 MB.');
          AdminMediaTile.clear(container);
          return;
        }
        if ($('enc-quitar-imagen')) $('enc-quitar-imagen').value = '0';
      },
      onClear: function () {
        if ($('enc-quitar-imagen')) $('enc-quitar-imagen').value = '1';
      },
    });
  }

  function setEncuestaImagen(path) {
    const media = $('enc-imagen-media');
    if (!media || typeof AdminMediaTile === 'undefined') return;
    bindEncuestaMedia();
    if (path) {
      AdminMediaTile.update(media, path, { urlPrefix: '../../../' });
      if ($('enc-quitar-imagen')) $('enc-quitar-imagen').value = '0';
    } else {
      AdminMediaTile.clear(media);
      if ($('enc-quitar-imagen')) $('enc-quitar-imagen').value = '0';
    }
  }

  function resetForm() {
    $('enc-id').value = '0';
    $('enc-form-title').textContent = 'Nueva encuesta';
    $('enc-ambito').value = ambitoTab || 'publico';
    $('enc-estado').value = 'borrador';
    $('enc-titulo').value = '';
    $('enc-slug').value = '';
    $('enc-desc').value = '';
    $('enc-fi').value = '';
    $('enc-ff').value = '';
    $('enc-mostrar').checked = false;
    $('enc-login').checked = true;
    lockedPreguntas = false;
    $('enc-lock-msg').style.display = 'none';
    $('enc-add-pregunta').style.display = '';
    setEncuestaImagen('');
    renderPreguntas([]);
  }

  async function cargar() {
    const tbody = document.querySelector('#tabla-encuestas tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando…</td></tr>';
    const params = new URLSearchParams({
      action: 'list',
      page: String(page),
      per_page: String(perPage),
      q: filtros.q,
      estado: filtros.estado,
    });
    if (ambitoTab) params.set('ambito', ambitoTab);
    try {
      const r = await fetch(API + '?' + params.toString(), { credentials: 'same-origin' });
      const j = await r.json();
      if (!j.ok) {
        tbody.innerHTML = (typeof AdminEmptyState !== 'undefined')
          ? AdminEmptyState.tableRow(6, { icon: 'fas fa-circle-exclamation', message: 'Error' })
          : '<tr><td colspan="6" style="text-align:center;">Error</td></tr>';
        return;
      }
      if (!j.data.length) {
        tbody.innerHTML = (typeof AdminEmptyState !== 'undefined')
          ? AdminEmptyState.tableRow(6, { icon: 'fas fa-poll', message: 'Sin encuestas.' })
          : '<tr><td colspan="6" style="text-align:center;">Sin encuestas.</td></tr>';
      } else {
        tbody.innerHTML = j.data.map((row) => {
          const vig = [row.fecha_inicio || '—', row.fecha_fin || '—'].join(' / ');
          return `<tr>
            <td><strong>${esc(row.titulo)}</strong><br><small>${esc(row.slug)}</small></td>
            <td><span class="enc-badge enc-badge--${esc(row.ambito)}">${esc(row.ambito)}</span></td>
            <td><span class="enc-badge enc-badge--${esc(row.estado)}">${esc(row.estado)}</span></td>
            <td><small>${esc(vig)}</small></td>
            <td>${esc(row.total_respuestas)}</td>
            <td>
              <button type="button" class="btn small secondary" data-act="edit" data-id="${row.id_encuesta}" title="Editar"><i class="fas fa-edit"></i></button>
              <button type="button" class="btn small secondary" data-act="res" data-id="${row.id_encuesta}" title="Resultados"><i class="fas fa-chart-bar"></i></button>
              ${row.estado !== 'activa' ? `<button type="button" class="btn small secondary" data-act="activar" data-id="${row.id_encuesta}" title="Activar"><i class="fas fa-play"></i></button>` : `<button type="button" class="btn small secondary" data-act="cerrar" data-id="${row.id_encuesta}" title="Cerrar"><i class="fas fa-stop"></i></button>`}
              <button type="button" class="btn small danger" data-act="del" data-id="${row.id_encuesta}" title="Eliminar"><i class="fas fa-trash"></i></button>
            </td>
          </tr>`;
        }).join('');
        tbody.querySelectorAll('[data-act]').forEach((btn) => {
          btn.addEventListener('click', () => onAct(btn.getAttribute('data-act'), Number(btn.getAttribute('data-id'))));
        });
      }
      if (typeof AdminPagination !== 'undefined') {
        AdminPagination.render($('pagination-container'), {
          currentPage: j.page, totalPages: j.total_pages, totalItems: j.total_items, perPage: j.per_page,
          allowedPerPage: [15, 25, 50, 100],
          onPageChange: (p) => { page = p; cargar(); },
          onPerPageChange: (n) => { perPage = n; page = 1; cargar(); },
        });
      }
    } catch (e) {
      tbody.innerHTML = (typeof AdminEmptyState !== 'undefined')
        ? AdminEmptyState.tableRow(6, { icon: 'fas fa-wifi', message: 'Error de conexión' })
        : '<tr><td colspan="6" style="text-align:center;">Error de conexión</td></tr>';
    }
  }

  async function onAct(act, id) {
    if (act === 'edit') {
      const r = await fetch(API + '?action=obtener&id=' + id, { credentials: 'same-origin' });
      const j = await r.json();
      if (!j.ok) { msg(j.msg || 'Error', false); return; }
      const d = j.data;
      $('enc-id').value = String(d.id_encuesta);
      $('enc-form-title').textContent = 'Editar encuesta';
      $('enc-ambito').value = d.ambito;
      $('enc-estado').value = d.estado;
      $('enc-titulo').value = d.titulo || '';
      $('enc-slug').value = d.slug || '';
      $('enc-desc').value = d.descripcion || '';
      $('enc-fi').value = toLocalInput(d.fecha_inicio);
      $('enc-ff').value = toLocalInput(d.fecha_fin);
      $('enc-mostrar').checked = Number(d.mostrar_resultados) === 1;
      $('enc-login').checked = Number(d.exige_login) !== 0;
      lockedPreguntas = Number(d.total_respuestas) > 0;
      $('enc-lock-msg').style.display = lockedPreguntas ? 'block' : 'none';
      $('enc-add-pregunta').style.display = lockedPreguntas ? 'none' : '';
      const plist = (d.preguntas || []).map((p) => ({
        tipo: p.tipo,
        enunciado: p.enunciado,
        obligatoria: Number(p.obligatoria),
        meta: p.meta || {},
        opciones: (p.opciones || []).map((o) => ({
          texto: o.texto || '',
          url_imagen: o.url_imagen || '',
        })),
        url_imagen: p.url_imagen || '',
      }));
      renderPreguntas(plist);
      setEncuestaImagen(d.url_imagen || '');
      mostrarForm(true);
      return;
    }
    if (act === 'res') {
      const r = await fetch(API + '?action=resultados&id=' + id, { credentials: 'same-origin' });
      const j = await r.json();
      if (!j.ok) { msg(j.msg || 'Error', false); return; }
      $('enc-res-title').textContent = 'Resultados (' + (j.data.total_respuestas || 0) + ' respuestas)';
      $('enc-res-csv').href = API + '?action=export_csv&id=' + id;
      const body = $('enc-res-body');
      body.innerHTML = (j.data.preguntas || []).map((p) => {
        let inner = '';
        if (p.opciones && p.opciones.length) {
          inner = '<ul>' + p.opciones.map((o) =>
            `<li>${esc(o.texto)}: <strong>${o.votos}</strong> (${o.pct}%)</li>`
          ).join('') + '</ul>';
        } else if (p.tipo === 'escala') {
          inner = `<p>Promedio: <strong>${p.promedio != null ? p.promedio : '—'}</strong> (n=${p.n || 0})</p>`;
        } else if (p.tipo === 'si_no') {
          inner = `<p>Sí: <strong>${p.si}</strong> · No: <strong>${p.no}</strong></p>`;
        } else if (p.textos && p.textos.length) {
          inner = '<ul>' + p.textos.slice(0, 20).map((t) => `<li>${esc(t)}</li>`).join('') + '</ul>';
        } else {
          inner = '<p>Sin datos.</p>';
        }
        return `<div class="enc-result-block"><h3>${esc(p.enunciado)}</h3><small>${esc(p.tipo)}</small>${inner}</div>`;
      }).join('') || '<p>Sin preguntas.</p>';
      mostrarForm(false);
      mostrarResultados(true);
      return;
    }
    if (act === 'activar' || act === 'cerrar') {
      const estado = act === 'activar' ? 'activa' : 'cerrada';
      const fd = new FormData();
      fd.append('action', 'cambiar_estado');
      fd.append('csrf_token', csrf());
      fd.append('id_encuesta', String(id));
      fd.append('estado', estado);
      const r = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json();
      msg(j.msg || 'Error', !!j.ok);
      if (j.ok) cargar();
      return;
    }
    if (act === 'del') {
      if (!confirm('¿Eliminar esta encuesta y todas sus respuestas?')) return;
      const fd = new FormData();
      fd.append('action', 'eliminar');
      fd.append('csrf_token', csrf());
      fd.append('id_encuesta', String(id));
      const r = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json();
      msg(j.msg || 'Error', !!j.ok);
      if (j.ok) cargar();
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-admin-filters]');
    if (root && typeof AdminFilters !== 'undefined') AdminFilters.init(root);

    document.querySelectorAll('.enc-tab').forEach((t) => {
      t.addEventListener('click', () => {
        document.querySelectorAll('.enc-tab').forEach((x) => x.classList.remove('active'));
        t.classList.add('active');
        ambitoTab = t.getAttribute('data-ambito') || '';
        page = 1;
        cargar();
      });
    });

    $('btn-enc-nueva')?.addEventListener('click', () => {
      resetForm();
      mostrarForm(true);
    });
    $('enc-form-cancelar')?.addEventListener('click', () => mostrarForm(false));
    $('enc-res-cerrar')?.addEventListener('click', () => mostrarResultados(false));
    $('enc-add-pregunta')?.addEventListener('click', () => addPregunta());

    $('enc-btn-filtrar')?.addEventListener('click', () => {
      filtros = { q: $('enc-f-q')?.value || '', estado: $('enc-f-estado')?.value || '' };
      page = 1;
      cargar();
    });
    $('enc-btn-limpiar')?.addEventListener('click', () => {
      if ($('enc-f-q')) $('enc-f-q').value = '';
      if ($('enc-f-estado')) $('enc-f-estado').value = '';
      filtros = { q: '', estado: '' };
      page = 1;
      cargar();
    });

    $('enc-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData($('enc-form'));
      fd.set('action', 'guardar');
      fd.set('csrf_token', csrf());
      fd.set('fecha_inicio', fromLocalInput($('enc-fi').value));
      fd.set('fecha_fin', fromLocalInput($('enc-ff').value));
      if (!$('enc-mostrar').checked) fd.delete('mostrar_resultados');
      else fd.set('mostrar_resultados', '1');
      if (!$('enc-login').checked) fd.set('exige_login', '0');
      else fd.set('exige_login', '1');
      if (!lockedPreguntas) {
        fd.set('preguntas', JSON.stringify(collectPreguntas(fd)));
      } else {
        fd.set('preguntas', '[]');
      }
      const r = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json();
      msg(j.msg || 'Error', !!j.ok);
      if (j.ok) {
        mostrarForm(false);
        cargar();
      }
    });

    bindEncuestaMedia();
    cargar();
  });
})();
