(function () {

  'use strict';



  var api = 'models/publicaciones_model.php';

  var page = 1;

  var perPage = 15;
  var ordenActual = { col: 'fecha_publicacion', dir: 'DESC' };

  var afiliadosOpciones = [];
  var esReportero = !!window.PUB_ES_REPORTERO;



  function csrf() {

    return window.ADMIN_CSRF || document.querySelector('meta[name="csrf-token"]')?.content || '';

  }



  function msg(text, ok) {

    var el = document.getElementById('pub-msg');

    if (!el) return;

    el.textContent = text;

    el.className = 'admin-message ' + (ok ? 'success' : 'error');

    el.style.display = 'block';

    setTimeout(function () { el.style.display = 'none'; }, 4000);

  }



  function fetchJSON(url, opts) {

    return fetch(url, opts || {}).then(function (r) { return r.text(); }).then(function (t) {

      try { return JSON.parse(t); } catch (e) { throw new Error(t || 'Error de servidor'); }

    });

  }



  function esc(s) {
    return typeof escapeHtml === 'function' ? escapeHtml(s) : String(s ?? '');
  }



  function trunc(s, n) {

    s = String(s || '');

    return s.length > n ? s.slice(0, n) + '…' : s;

  }



  function findAfiliado(id) {

    return afiliadosOpciones.find(function (a) {

      return String(a.id_afiliado) === String(id);

    }) || null;

  }



  function renderAvatar(af) {

    var wrap = document.getElementById('pub-avatar');

    if (!wrap) return;

    if (!af) {

      wrap.innerHTML = '<span class="cuenta-pub-composer__avatar cuenta-pub-composer__avatar--initial">N</span>';

      return;

    }

    if (af.logotipo_url) {

      wrap.innerHTML = '<img src="' + esc(af.logotipo_url) + '" alt="" class="cuenta-pub-composer__avatar">';

      return;

    }

    var initial = esc((af.nombre_comercial || 'N').charAt(0).toUpperCase());

    wrap.innerHTML = '<span class="cuenta-pub-composer__avatar cuenta-pub-composer__avatar--initial">' + initial + '</span>';

  }



  function updatePlaceholder(af) {

    var ta = document.getElementById('pub-form-contenido');

    if (!ta) return;

    ta.placeholder = af && af.nombre_comercial

      ? '¿Qué novedades de ' + af.nombre_comercial + ' quieres compartir?'

      : '¿Qué novedades quieres compartir?';

  }



  function isNoticiaMode() {
    var sel = document.getElementById('pub-form-tipo-contenido');
    if (esReportero) return true;
    return sel ? sel.value === 'noticia' : false;
  }

  function syncTipoContenidoUi() {
    var noticia = isNoticiaMode();
    var fields = document.getElementById('pub-noticia-fields');
    var afiliado = document.getElementById('pub-form-afiliado');
    var afiliadoLabel = document.getElementById('pub-form-afiliado-label');
    var titulo = document.getElementById('pub-form-titulo');
    var categoria = document.getElementById('pub-form-categoria');
    if (fields) fields.hidden = !noticia;
    if (afiliado) {
      afiliado.hidden = noticia;
      afiliado.required = !noticia;
      if (noticia) afiliado.removeAttribute('required');
    }
    if (afiliadoLabel) afiliadoLabel.hidden = noticia;
    if (titulo) titulo.required = noticia;
    if (categoria) categoria.required = noticia;
    var ta = document.getElementById('pub-form-contenido');
    if (ta) {
      ta.placeholder = noticia ? 'Escribe el cuerpo de la noticia…' : '¿Qué novedades quieres compartir?';
    }
    updateSubmitState();
  }

  function updateSubmitState() {

    var btn = document.getElementById('pub-submit');

    var ta = document.getElementById('pub-form-contenido');

    var sel = document.getElementById('pub-form-afiliado');

    if (!btn || !ta) return;

    var okContent = ta.value.trim() !== '';

    var ok = okContent;
    if (isNoticiaMode()) {
      var titulo = document.getElementById('pub-form-titulo');
      var categoria = document.getElementById('pub-form-categoria');
      ok = okContent
        && titulo && titulo.value.trim() !== ''
        && categoria && String(categoria.value || '') !== '';
    } else {
      var okAfiliado = !sel || String(sel.value || '') !== '';
      ok = okContent && okAfiliado;
    }

    btn.disabled = !ok;

  }



  var pubImagenMedia = null;

  function clearImagePreview() {

    var actual = document.getElementById('pub-imagen-actual');

    if (pubImagenMedia && typeof AdminMediaTile !== 'undefined') {

      AdminMediaTile.clear(pubImagenMedia);

    }

    if (actual) actual.value = '';

  }



  function setImagePreviewFromUrl(url) {

    if (!pubImagenMedia || !url || typeof AdminMediaTile === 'undefined') return;

    var raw = String(url).replace(/^\//, '');

    var actual = document.getElementById('pub-imagen-actual');

    if (actual) actual.value = raw;

    AdminMediaTile.update(pubImagenMedia, url, { urlPrefix: '/' });

  }



  function loadAfiliadosSelect() {
    if (esReportero) {
      return Promise.resolve();
    }

    return fetchJSON(api + '?action=afiliados_opciones').then(function (d) {

      if (!d.ok) return;

      afiliadosOpciones = d.data || [];

      var selFilter = document.getElementById('pub-afiliado');

      var selForm = document.getElementById('pub-form-afiliado');

      var html = '<option value="">Todos</option>';

      var htmlForm = '<option value="">Seleccione…</option>';

      afiliadosOpciones.forEach(function (a) {

        html += '<option value="' + a.id_afiliado + '">' + esc(a.nombre_comercial) + '</option>';

        htmlForm += '<option value="' + a.id_afiliado + '">' + esc(a.nombre_comercial) + '</option>';

      });

      if (selFilter) selFilter.innerHTML = html.replace('Seleccione…', 'Todos');

      if (selForm) selForm.innerHTML = htmlForm;

    });

  }



  function paintPublicacionesPagination(pag) {

    var container = document.getElementById('pagination-container');

    if (!container || typeof AdminPagination === 'undefined' || !pag) return;

    AdminPagination.render(container, {

      currentPage: pag.page ?? page,

      totalPages: pag.total_pages ?? 1,

      totalItems: pag.total_items ?? 0,

      perPage: pag.per_page ?? perPage,

      allowedPerPage: [15, 25, 50, 100],

      onPageChange: function (p) {

        page = p;

        loadList();

      },

      onPerPageChange: function (n) {

        perPage = n;

        page = 1;

        loadList();

      },

    });

  }



  function estadoBadgeHtml(estado) {
    var e = String(estado || 'activo');
    return '<span class="pub-estado-badge pub-estado-badge--' + esc(e) + '">' + esc(e) + '</span>';
  }

  function motivoLabel(m) {
    if (!m) return '—';
    var map = {
      premoderacion: 'Pre-moderación',
      palabra_prohibida: 'Palabra prohibida',
      api_texto: 'API texto',
      api_imagen: 'API imagen',
      api_fallo: 'Fallo API',
      reportes: 'Repo',
      admin: 'Admin',
    };
    return map[m] || m;
  }

  function postAction(id, action, extra) {
    var fd = new FormData();
    fd.append('action', action);
    fd.append('id_publicacion', String(id));
    fd.append('csrf_token', csrf());
    if (extra) {
      Object.keys(extra).forEach(function (k) { fd.append(k, extra[k]); });
    }
    return fetchJSON(api, { method: 'POST', body: fd });
  }

  function loadList() {

    var q = document.getElementById('pub-busqueda')?.value || '';

    var estado = document.getElementById('pub-estado')?.value || '';

    var filtroCola = document.getElementById('pub-cola')?.value || '';

    var idAf = document.getElementById('pub-afiliado')?.value || '';

    var tipoAutor = document.getElementById('pub-tipo')?.value || '';

    var tipoContenido = document.getElementById('pub-tipo-contenido')?.value || '';

    var idCategoria = document.getElementById('pub-categoria-filtro')?.value || '';

    var pagBox = document.getElementById('pagination-container');

    if (pagBox) pagBox.innerHTML = '';



    var params = new URLSearchParams({

      action: 'listar',

      page: String(page),

      per_page: String(perPage),

      q: q,

      estado: estado,

      filtro_cola: filtroCola,

      id_afiliado: idAf,

      tipo_autor: tipoAutor,

      tipo_contenido: tipoContenido,

      id_categoria: idCategoria,
      sort: ordenActual.col,
      dir: ordenActual.dir,

    });

    fetchJSON(api + '?' + params.toString()).then(function (d) {

      if (!d.ok) { msg(d.msg || 'Error al listar', false); return; }
      actualizarIconosOrdenPub();

      if (d.pagination) {

        perPage = d.pagination.per_page || perPage;

        page = d.pagination.page || page;

      }

      var tbody = document.querySelector('#tabla-pub tbody');

      if (!tbody) return;

      tbody.innerHTML = (d.data || []).map(function (p) {

        var tipoLabel = p.tipo_contenido === 'noticia'
          ? ('Noticia' + (p.categoria_nombre ? ' · ' + p.categoria_nombre : ''))
          : (p.tipo_autor === 'guia' ? 'Guía' : (p.tipo_autor === 'usuario' ? 'Usuario' : 'Afiliado'));

        var contenidoCell = p.tipo_contenido === 'noticia' && p.titulo
          ? '<strong>' + esc(trunc(p.titulo, 60)) + '</strong><br>' + esc(trunc(p.contenido, 60))
          : esc(trunc(p.contenido, 80));

        var reportesHtml = (p.reportes_count > 0)
          ? '<span class="pub-reportes-badge" title="Reportes">' + p.reportes_count + '</span>'
          : '0';

        var acciones = '';

        if (!esReportero && p.estado === 'pendiente') {
          acciones += '<button type="button" class="btn small success btn-aprobar-pub" data-id="' + p.id_publicacion + '" title="Aprobar" aria-label="Aprobar"><i class="fas fa-check"></i></button> ';
        }

        if (p.estado !== 'oculto') {
          acciones += '<button type="button" class="btn small warning btn-ocultar-pub" data-id="' + p.id_publicacion + '" title="Ocultar" aria-label="Ocultar"><i class="fas fa-eye-slash"></i></button> ';
        }

        if (!esReportero && p.reportes_count > 0) {
          acciones += '<button type="button" class="btn small secondary btn-revisar-pub" data-id="' + p.id_publicacion + '" title="Marcar reportes revisados" aria-label="Marcar reportes revisados"><i class="fas fa-flag-checkered"></i></button> ';
        }

        acciones += '<button type="button" class="btn small secondary btn-edit-pub" data-id="' + p.id_publicacion + '" title="Editar" aria-label="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button> ';

        acciones += '<button type="button" class="btn small danger btn-del-pub" data-id="' + p.id_publicacion + '" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>';

        return '<tr>' +

          '<td>' + p.id_publicacion + '</td>' +

          '<td>' + esc(p.nombre_comercial || p.autor_display || '—') + '</td>' +

          '<td>' + esc(tipoLabel) + '</td>' +

          '<td>' + contenidoCell + '</td>' +

          '<td>' + p.likes + '</td>' +

          '<td>' + p.comentarios + '</td>' +

          '<td>' + p.compartidos + '</td>' +

          '<td>' + estadoBadgeHtml(p.estado) + '</td>' +

          '<td>' + reportesHtml + '</td>' +

          '<td>' + esc(motivoLabel(p.motivo_moderacion)) + '</td>' +

          '<td>' + esc(p.fecha_relativa || p.fecha_publicacion) + '</td>' +

          '<td class="admin-table__actions">' + acciones + '</td></tr>';

      }).join('') || '<tr><td colspan="12">Sin publicaciones</td></tr>';



      paintPublicacionesPagination(d.pagination);

      bindRowActions();

    }).catch(function (e) { msg(e.message, false); });

  }



  function bindRowActions() {

    document.querySelectorAll('.btn-edit-pub').forEach(function (btn) {

      btn.onclick = function () { openForm(parseInt(btn.getAttribute('data-id'), 10)); };

    });

    document.querySelectorAll('.btn-aprobar-pub').forEach(function (btn) {

      btn.onclick = function () {

        postAction(btn.getAttribute('data-id'), 'aprobar').then(function (d) {

          msg(d.msg || (d.ok ? 'Aprobada' : 'Error'), d.ok);

          if (d.ok) loadList();

        });

      };

    });

    document.querySelectorAll('.btn-ocultar-pub').forEach(function (btn) {

      btn.onclick = function () {

        if (!confirm('¿Ocultar esta publicación?')) return;

        postAction(btn.getAttribute('data-id'), 'ocultar', { motivo_moderacion: 'admin' }).then(function (d) {

          msg(d.msg || (d.ok ? 'Oculta' : 'Error'), d.ok);

          if (d.ok) loadList();

        });

      };

    });

    document.querySelectorAll('.btn-revisar-pub').forEach(function (btn) {

      btn.onclick = function () {

        postAction(btn.getAttribute('data-id'), 'marcar_reportes_revisados').then(function (d) {

          msg(d.msg || (d.ok ? 'Revisados' : 'Error'), d.ok);

          if (d.ok) loadList();

        });

      };

    });

    document.querySelectorAll('.btn-del-pub').forEach(function (btn) {

      btn.onclick = function () {

        if (!confirm('¿Eliminar publicación?')) return;

        var fd = new FormData();

        fd.append('action', 'eliminar');

        fd.append('id_publicacion', btn.getAttribute('data-id'));

        fd.append('csrf_token', csrf());

        fetchJSON(api, { method: 'POST', body: fd }).then(function (d) {

          msg(d.msg || (d.ok ? 'Eliminado' : 'Error'), d.ok);

          if (d.ok) loadList();

        });

      };

    });

  }



  function showList() {

    document.getElementById('panel-pub-list').style.display = '';

    document.getElementById('panel-pub-form').style.display = 'none';

    document.getElementById('panel-pub-config').style.display = 'none';

    document.getElementById('panel-pub-list').scrollIntoView({ behavior: 'smooth', block: 'start' });

  }



  function showForm() {

    document.getElementById('panel-pub-list').style.display = '';

    var panelForm = document.getElementById('panel-pub-form');

    panelForm.style.display = '';

    document.getElementById('panel-pub-config').style.display = 'none';

    setTimeout(function () { panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);

  }



  function showConfig() {

    document.getElementById('panel-pub-list').style.display = 'none';

    document.getElementById('panel-pub-form').style.display = 'none';

    document.getElementById('panel-pub-config').style.display = '';

  }



  function setEditMode(isEdit) {

    var title = document.getElementById('pub-form-title');

    var heading = document.getElementById('pub-composer-heading');

    var submit = document.getElementById('pub-submit');

    var estadoWrap = document.getElementById('pub-estado-wrap');

    var sinRevisionWrap = document.getElementById('pub-sin-revision-wrap');

    if (title) {
      title.textContent = isEdit
        ? (isNoticiaMode() ? 'Editar noticia' : 'Editar publicación')
        : (isNoticiaMode() || esReportero ? 'Nueva noticia' : 'Nueva publicación');
    }

    if (heading) {
      heading.textContent = isEdit
        ? (isNoticiaMode() ? 'Editar noticia' : 'Editar publicación')
        : (isNoticiaMode() || esReportero ? 'Crear noticia' : 'Crear publicación');
    }

    if (submit) submit.textContent = isEdit ? 'Guardar cambios' : 'Publicar';

    if (estadoWrap) estadoWrap.hidden = !isEdit;

    if (sinRevisionWrap) sinRevisionWrap.hidden = isEdit || esReportero;

    var sinRev = document.getElementById('pub-sin-revision');

    if (sinRev) sinRev.checked = false;

  }



  function openForm(id) {

    showForm();

    var form = document.getElementById('form-pub');

    form.reset();

    document.getElementById('pub-id').value = '0';

    clearImagePreview();

    var tipoSel = document.getElementById('pub-form-tipo-contenido');
    if (tipoSel) tipoSel.value = esReportero ? 'noticia' : 'social';

    setEditMode(!!id);

    renderAvatar(null);

    updatePlaceholder(null);

    syncTipoContenidoUi();

    updateSubmitState();



    if (!id) return;



    fetchJSON(api + '?action=obtener&id_publicacion=' + id).then(function (d) {

      if (!d.ok || !d.data) return;

      var p = d.data;

      document.getElementById('pub-id').value = p.id_publicacion;

      if (tipoSel) tipoSel.value = p.tipo_contenido === 'noticia' ? 'noticia' : 'social';

      var tituloEl = document.getElementById('pub-form-titulo');
      var catEl = document.getElementById('pub-form-categoria');
      if (tituloEl) tituloEl.value = p.titulo || '';
      if (catEl) catEl.value = p.id_categoria || '';

      document.getElementById('pub-form-afiliado').value = p.id_afiliado || '';

      document.getElementById('pub-form-estado').value = p.estado || 'activo';

      document.getElementById('pub-form-contenido').value = p.contenido || '';

      var af = findAfiliado(p.id_afiliado);

      renderAvatar(af);

      updatePlaceholder(af);

      syncTipoContenidoUi();

      setEditMode(true);

      if (p.imagen) {

        setImagePreviewFromUrl(p.imagen);

      }

      updateSubmitState();

    });

  }



  function loadPalabras() {

    return fetchJSON(api + '?action=palabras_listar').then(function (d) {

      if (!d.ok) return;

      var tbody = document.querySelector('#tabla-palabras tbody');

      if (!tbody) return;

      tbody.innerHTML = (d.data || []).map(function (row) {

        return '<tr>' +

          '<td>' + esc(row.termino) + '</td>' +

          '<td>' + esc(row.estado) + '</td>' +

          '<td class="admin-table__actions">' +

            '<button type="button" class="btn small danger btn-del-palabra" data-id="' + row.id_palabra + '" title="Eliminar"><i class="fas fa-trash"></i></button>' +

          '</td></tr>';

      }).join('') || '<tr><td colspan="3">Sin palabras</td></tr>';

      document.querySelectorAll('.btn-del-palabra').forEach(function (btn) {

        btn.onclick = function () {

          if (!confirm('¿Eliminar palabra?')) return;

          var fd = new FormData();

          fd.append('action', 'palabra_eliminar');

          fd.append('id_palabra', btn.getAttribute('data-id'));

          fd.append('csrf_token', csrf());

          fetchJSON(api, { method: 'POST', body: fd }).then(function (r) {

            msg(r.msg || (r.ok ? 'Eliminada' : 'Error'), r.ok);

            if (r.ok) loadPalabras();

          });

        };

      });

    });

  }



  function loadConfigForm() {

    return fetchJSON(api + '?action=obtener_config').then(function (d) {

      if (!d.ok || !d.data) return;

      var c = d.data;

      document.getElementById('cfg-premoderacion').checked = !!Number(c.pub_premoderacion);

      document.getElementById('cfg-reportes').checked = !!Number(c.pub_reportes_activo);

      document.getElementById('cfg-api-fallo').checked = !!Number(c.pub_api_fallo_pendiente);

      document.getElementById('cfg-filtro-texto').value = c.pub_filtro_texto || 'local';

      document.getElementById('cfg-filtro-imagen').value = c.pub_filtro_imagen || 'off';

      document.getElementById('cfg-umbral-reportes').value = c.pub_reportes_umbral_ocultar || 3;

      document.getElementById('cfg-texto-umbral').value = c.pub_texto_umbral || 0.75;

      document.getElementById('cfg-cooldown-seg').value = c.pub_cooldown_seg ?? 60;

      document.getElementById('cfg-max-hora').value = c.pub_max_por_hora ?? 10;

      var statusEl = document.getElementById('cfg-api-status');
      if (statusEl) {
        var parts = [];
        parts.push(Number(c.pub_api_perspective_configurada) === 1
          ? 'Perspective: configurada en env'
          : 'Perspective: no configurada');
        parts.push(Number(c.pub_api_sightengine_configurada) === 1
          ? 'Sightengine: configurada en env'
          : 'Sightengine: no configurada');
        statusEl.textContent = parts.join(' · ');
      }

    });

  }



  function actualizarIconosOrdenPub() {
    document.querySelectorAll('#tabla-pub th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }



  document.addEventListener('DOMContentLoaded', function () {

    loadAfiliadosSelect().then(function () { loadList(); });

    syncTipoContenidoUi();

    document.getElementById('pub-form-tipo-contenido')?.addEventListener('change', function () {
      syncTipoContenidoUi();
      setEditMode(parseInt(document.getElementById('pub-id')?.value || '0', 10) > 0);
    });

    document.getElementById('pub-form-titulo')?.addEventListener('input', updateSubmitState);
    document.getElementById('pub-form-categoria')?.addEventListener('change', updateSubmitState);

    document.querySelectorAll('#tabla-pub th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.dataset.sort;
        if (!col) return;
        if (ordenActual.col === col) {
          ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenActual.col = col;
          ordenActual.dir = 'ASC';
        }
        page = 1;
        loadList();
      });
    });


    document.getElementById('btn-nuevo-pub')?.addEventListener('click', function () { openForm(0); });

    document.getElementById('btn-volver-pub')?.addEventListener('click', showList);

    document.getElementById('btn-config-moderacion')?.addEventListener('click', function () {

      showConfig();

      loadConfigForm().then(loadPalabras);

    });

    document.getElementById('btn-volver-config')?.addEventListener('click', showList);

    document.getElementById('btn-add-palabra')?.addEventListener('click', function () {

      var input = document.getElementById('palabra-nueva');

      var termino = (input && input.value || '').trim();

      if (!termino) return;

      var fd = new FormData();

      fd.append('action', 'palabra_guardar');

      fd.append('termino', termino);

      fd.append('estado', 'activo');

      fd.append('csrf_token', csrf());

      fetchJSON(api, { method: 'POST', body: fd }).then(function (d) {

        msg(d.msg || (d.ok ? 'Agregada' : 'Error'), d.ok);

        if (d.ok) {

          if (input) input.value = '';

          loadPalabras();

        }

      });

    });

    document.getElementById('form-pub-config')?.addEventListener('submit', function (e) {

      e.preventDefault();

      var fd = new FormData(e.target);

      fd.append('action', 'guardar_config');

      fd.append('csrf_token', csrf());

      fetchJSON(api, { method: 'POST', body: fd }).then(function (d) {

        msg(d.msg || (d.ok ? 'Guardado' : 'Error'), d.ok);

        if (d.ok && d.data) loadConfigForm();

      });

    });

    document.getElementById('btn-buscar-pub')?.addEventListener('click', function () { page = 1; loadList(); });



    var selAf = document.getElementById('pub-form-afiliado');

    if (selAf) {

      selAf.addEventListener('change', function () {

        var af = findAfiliado(selAf.value);

        renderAvatar(af);

        updatePlaceholder(af);

        updateSubmitState();

      });

    }



    var ta = document.getElementById('pub-form-contenido');

    if (ta) {

      ta.addEventListener('input', updateSubmitState);

    }



    pubImagenMedia = document.getElementById('pub-imagen-media');

    if (pubImagenMedia && typeof AdminMediaTile !== 'undefined') {

      AdminMediaTile.bind(pubImagenMedia, {

        onClear: function () {

          var actual = document.getElementById('pub-imagen-actual');

          if (actual) actual.value = '';

        },

      });

    }



    document.getElementById('form-pub')?.addEventListener('submit', function (e) {

      e.preventDefault();

      var fd = new FormData(e.target);

      fd.append('csrf_token', csrf());

      var btn = document.getElementById('pub-submit');

      if (btn) btn.disabled = true;

      fetchJSON(api, { method: 'POST', body: fd }).then(function (d) {

        msg(d.msg || (d.ok ? 'Guardado' : 'Error'), d.ok);

        if (d.ok) { showList(); loadList(); }

      }).catch(function (err) {

        msg(err.message, false);

      }).finally(function () {

        updateSubmitState();

      });

    });

  });

})();

