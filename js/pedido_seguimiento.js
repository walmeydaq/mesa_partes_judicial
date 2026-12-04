/* ============================================================
 * pedido_seguimiento.js
 * Polling al endpoint pedido_estado_consultar.php para
 * mostrar el estado del pedido al cliente en tiempo real.
 * ============================================================ */
(function () {
  'use strict';

  const ctx = window.SEG_CTX || {};
  const POLL_MS = 3000;
  const FLOW_BASE = [
    'pago_enviado',
    'pagado',
    'repartidor_tomo_pedido',
    'pendiente_aceptar_asociado',
    'aceptado_asociado',
    'por_recoger',
    'recogido',
    'en_camino',
    'entregado',
  ];
  const ESTADOS_TERMINALES = ['entregado', 'cancelado'];
  /** Orden logístico tras el pago (para avanzar pasos completados). */
  const ORDEN_LOGISTICO = [
    'aceptado_asociado', 'por_recoger', 'recogido', 'en_camino', 'entregado',
  ];
  const ESTADO_LABELS = {
    pago_enviado: 'Pedido y pago enviado',
    pagado: 'Pago aprobado',
    repartidor_tomo_pedido: 'Repartidor tomó el pedido',
    pendiente_aceptar_asociado: 'Pendiente de aceptar por el asociado',
    aceptado_asociado: 'En preparación',
    por_recoger: 'Listo para recoger',
    recogido: 'Recogido por el repartidor',
    en_camino: 'En camino',
    entregado: 'Entregado',
    cancelado: 'Cancelado',
    pendiente_pago: 'Pendiente de pago',
    pendiente: 'Pendiente',
    confirmado: 'Confirmado',
    borrador: 'Borrador',
  };
  const ESTADO_PAGO_LABELS = {
    pendiente: 'Pendiente',
    en_revision: 'En revisión',
    pagado: 'Pagado',
    rechazado: 'Rechazado',
  };
  const OBS_PEDIDO_PAGO_ENVIADO = 'Pedido registrado y pago enviado para revisión';

  const $ = (id) => document.getElementById(id);

  function escapeHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }
  function fmtFecha(s) {
    if (!s) return '';
    return s.replace('T', ' ').replace(/\.\d+/, '').slice(0, 19);
  }

  function renderStarsReadonly(puntuacion) {
    const n = Math.max(0, Math.min(5, Number(puntuacion) || 0));
    let html = '<div class="seg-val-stars seg-val-stars--readonly" role="img" aria-label="' + n + ' de 5 estrellas">';
    for (let i = 1; i <= 5; i++) {
      html += '<span class="seg-val-star' + (i <= n ? ' is-active' : '') + '"><i class="fas fa-star"></i></span>';
    }
    html += '</div>';
    return html;
  }

  function renderStarsInteractive(blockId) {
    let html = '<div class="seg-val-stars seg-val-stars--interactive" data-stars-for="' + escapeHtml(blockId) + '" role="radiogroup" aria-label="Selecciona estrellas">';
    for (let i = 1; i <= 5; i++) {
      html += '<button type="button" class="seg-val-star" data-star="' + i + '" aria-label="' + i + ' estrellas"><i class="fas fa-star"></i></button>';
    }
    html += '</div><input type="hidden" class="seg-val-puntuacion" data-block="' + escapeHtml(blockId) + '" value="">';
    return html;
  }

  function bindStarsContainer(container) {
    if (!container) return;
    container.querySelectorAll('.seg-val-stars--interactive').forEach((group) => {
      if (group.dataset.starsBound === '1') return;
      group.dataset.starsBound = '1';
      const block = group.closest('.seg-val-block');
      const hidden = block ? block.querySelector('.seg-val-puntuacion') : null;
      const setActive = (n) => {
        group.querySelectorAll('.seg-val-star').forEach((btn) => {
          const v = Number(btn.getAttribute('data-star'));
          btn.classList.toggle('is-active', v <= n);
        });
        if (hidden) hidden.value = n > 0 ? String(n) : '';
      };
      group.querySelectorAll('.seg-val-star').forEach((btn) => {
        btn.addEventListener('click', () => setActive(Number(btn.getAttribute('data-star'))));
        btn.addEventListener('mouseenter', () => {
          const n = Number(btn.getAttribute('data-star'));
          group.querySelectorAll('.seg-val-star').forEach((b) => {
            b.classList.toggle('is-hover', Number(b.getAttribute('data-star')) <= n);
          });
        });
      });
      group.addEventListener('mouseleave', () => {
        group.querySelectorAll('.seg-val-star').forEach((b) => b.classList.remove('is-hover'));
      });
    });
  }

  let valClicksBound = false;
  function bindValoracionesClicks() {
    if (valClicksBound) return;
    const list = $('seg-valoraciones-list');
    if (!list) return;
    valClicksBound = true;
    list.addEventListener('click', async (e) => {
      const btn = e.target.closest('.seg-val-btn');
      if (!btn || btn.disabled) return;
      const block = btn.closest('.seg-val-block');
      if (!block) return;
      const tipo = btn.getAttribute('data-tipo');
      const idAsoc = btn.getAttribute('data-id-asociado') || '';
      const hidden = block.querySelector('.seg-val-puntuacion');
      const puntuacion = Number(hidden ? hidden.value : 0);
      if (puntuacion < 1 || puntuacion > 5) {
        const msgEl = block.querySelector('.seg-val-msg');
        if (msgEl) { msgEl.textContent = 'Selecciona una puntuación de 1 a 5 estrellas.'; msgEl.className = 'seg-val-msg err'; }
        return;
      }
      const comentarioEl = block.querySelector('.seg-val-comment');
      const comentario = comentarioEl ? comentarioEl.value : '';
      btn.disabled = true;
      const orig = btn.textContent;
      btn.textContent = 'Enviando...';
      try {
        const fd = new FormData();
        fd.append('id_pedido', String(ctx.idPedido));
        fd.append('codigo', String(ctx.codigoSeguimiento || ''));
        fd.append('tipo', tipo);
        fd.append('puntuacion', String(puntuacion));
        fd.append('comentario', comentario);
        if (tipo === 'asociado') fd.append('id_asociado', idAsoc);
        const r = await fetch('models/pedido_valoracion_guardar.php', { method: 'POST', body: fd });
        const j = await r.json();
        const msgEl = block.querySelector('.seg-val-msg');
        if (!j.ok) {
          if (msgEl) { msgEl.textContent = j.msg || 'Error al guardar.'; msgEl.className = 'seg-val-msg err'; }
          btn.disabled = false; btn.textContent = orig;
          return;
        }
        lastSerialized = '';
        poll();
      } catch (err) {
        console.warn(err);
        btn.disabled = false; btn.textContent = orig;
      }
    });
  }

  function renderValoraciones(p, asociados, valoraciones) {
    const section = $('seg-valoraciones');
    const list = $('seg-valoraciones-list');
    if (!section || !list) return;

    const estado = String(p.estado || '');
    const val = valoraciones || {};
    if (estado !== 'entregado' || !val.puede_valorar) {
      section.style.display = 'none';
      list.innerHTML = '';
      return;
    }

    section.style.display = '';
    const asocVal = val.asociados || {};
    const repVal = val.repartidor || null;
    const blocks = [];

    (asociados || []).filter((a) => String(a.estado || '') !== 'cancelado').forEach((a) => {
      const idAsoc = String(a.id_asociado);
      const nombre = escapeHtml(a.asociado_nombre || ('Asociado #' + idAsoc));
      const existente = asocVal[idAsoc];
      const blockId = 'asoc-' + idAsoc;
      if (existente) {
        blocks.push(`
          <div class="seg-val-block seg-val-block--done">
            <h4><i class="fas fa-store"></i> Preparación de ${nombre}</h4>
            ${renderStarsReadonly(existente.puntuacion)}
            <p class="seg-val-thanks"><i class="fas fa-check-circle"></i> Gracias por tu calificación</p>
            ${existente.comentario ? '<p class="seg-val-comentario-leido">"' + escapeHtml(existente.comentario) + '"</p>' : ''}
          </div>`);
      } else {
        blocks.push(`
          <div class="seg-val-block" data-block-id="${escapeHtml(blockId)}">
            <h4><i class="fas fa-store"></i> ¿Cómo estuvo la preparación de ${nombre}?</h4>
            ${renderStarsInteractive(blockId)}
            <textarea class="seg-val-comment" maxlength="500" placeholder="Comentario opcional"></textarea>
            <div class="seg-val-actions">
              <button type="button" class="seg-val-btn" data-tipo="asociado" data-id-asociado="${escapeHtml(idAsoc)}">Enviar calificación</button>
              <p class="seg-val-msg"></p>
            </div>
          </div>`);
      }
    });

    if (p.id_repartidor) {
      const blockId = 'repartidor';
      if (repVal) {
        blocks.push(`
          <div class="seg-val-block seg-val-block--done">
            <h4><i class="fas fa-motorcycle"></i> Entrega del repartidor</h4>
            ${renderStarsReadonly(repVal.puntuacion)}
            <p class="seg-val-thanks"><i class="fas fa-check-circle"></i> Gracias por tu calificación</p>
            ${repVal.comentario ? '<p class="seg-val-comentario-leido">"' + escapeHtml(repVal.comentario) + '"</p>' : ''}
          </div>`);
      } else {
        blocks.push(`
          <div class="seg-val-block" data-block-id="${blockId}">
            <h4><i class="fas fa-motorcycle"></i> ¿Cómo estuvo la entrega?</h4>
            ${renderStarsInteractive(blockId)}
            <textarea class="seg-val-comment" maxlength="500" placeholder="Comentario opcional"></textarea>
            <div class="seg-val-actions">
              <button type="button" class="seg-val-btn" data-tipo="repartidor">Enviar calificación</button>
              <p class="seg-val-msg"></p>
            </div>
          </div>`);
      }
    }

    list.innerHTML = blocks.length
      ? blocks.join('')
      : '<p style="color:#64748b;">No hay calificaciones pendientes.</p>';
    bindStarsContainer(list);
  }

  function isObsRevisionPago(obs) {
    return /revisi[oó]n de pago/i.test(String(obs || ''));
  }

  /** Log de asignación admin/auto (no debe mostrarse como "tomó" al cliente). */
  function isObsAsignacionRepartidor(obs) {
    return /repartidor\s+asignado/i.test(String(obs || ''))
      || /asignaci[oó]n\s+autom[aá]tica/i.test(String(obs || ''))
      || /lote\s+de\s+env[ií]o/i.test(String(obs || ''));
  }

  function isLogRepartidorTomoPedido(entry) {
    if (!entry) return false;
    if (entry.estado_nuevo === 'repartidor_tomo_pedido') return true;
    return /repartidor\s+tom[oó]\s+el\s+pedido/i.test(String(entry.observacion || ''));
  }

  function repartidorTomoPedido(log) {
    return (log || []).some((l) => isLogRepartidorTomoPedido(l));
  }

  function buildFlow(pedido, log) {
    const esDelivery = String(pedido?.tipo_entrega || '') === 'delivery';
    let flow = FLOW_BASE.slice();
    if (!esDelivery || !repartidorTomoPedido(log)) {
      flow = flow.filter((s) => s !== 'repartidor_tomo_pedido');
    }
    return flow;
  }

  function minFechaAsoc(asociados, campo) {
    const vals = (asociados || [])
      .map((a) => a[campo])
      .filter(Boolean)
      .map((s) => String(s));
    if (!vals.length) return null;
    vals.sort();
    return vals[0];
  }

  function maxFechaAsoc(asociados, campo) {
    const vals = (asociados || [])
      .map((a) => a[campo])
      .filter(Boolean)
      .map((s) => String(s));
    if (!vals.length) return null;
    vals.sort();
    return vals[vals.length - 1];
  }

  function asociadosYaAceptaron(asociados) {
    const list = (asociados || []).filter((a) => String(a.estado || '') !== 'cancelado');
    if (!list.length) return false;
    return list.every((a) => String(a.estado || '') !== 'pendiente');
  }

  function idxPaso(flow, paso) {
    const i = flow.indexOf(paso);
    return i >= 0 ? i : -1;
  }

  function resolveTimelineProgress(flow, estado, pagoEstado, asociados, pedido, log) {
    const esTerminal = ESTADOS_TERMINALES.includes(estado);
    let lastDoneIdx = -1;

    if (pagoEstado === 'en_revision' || pagoEstado === 'pagado') {
      lastDoneIdx = Math.max(lastDoneIdx, idxPaso(flow, 'pago_enviado'));
    }
    if (pagoEstado === 'pagado') {
      lastDoneIdx = Math.max(lastDoneIdx, idxPaso(flow, 'pagado'));
    }

    if (pagoEstado === 'pagado' && repartidorTomoPedido(log)) {
      lastDoneIdx = Math.max(lastDoneIdx, idxPaso(flow, 'repartidor_tomo_pedido'));
    }

    // Solo cuando el asociado aceptó (no al aprobar el pago).
    if (pagoEstado === 'pagado' && asociadosYaAceptaron(asociados)) {
      lastDoneIdx = Math.max(lastDoneIdx, idxPaso(flow, 'pendiente_aceptar_asociado'));
    }

    if (estado === 'aceptado_asociado') {
      // En preparación en curso: pendiente de aceptar ya terminó; este paso va en naranja.
      lastDoneIdx = Math.max(lastDoneIdx, idxPaso(flow, 'pendiente_aceptar_asociado'));
    } else if (ORDEN_LOGISTICO.includes(estado) && estado !== 'aceptado_asociado') {
      // Listo para recoger en adelante: en preparación y el estado actual ya completados.
      lastDoneIdx = Math.max(lastDoneIdx, idxPaso(flow, estado));
    }

    let activeIdx = lastDoneIdx + 1;
    if (activeIdx >= flow.length) activeIdx = lastDoneIdx;
    if (esTerminal) activeIdx = lastDoneIdx;

    return { lastDoneIdx, activeIdx };
  }

  function resolveStepLogEntry(step, log, pagoEstado, pedido, asociados) {
    const entries = log.filter((l) => l.estado_nuevo === step);

    if (step === 'pago_enviado') {
      const revisionEntry = log.find(
        (l) => l.estado_nuevo === 'pendiente_pago' && isObsRevisionPago(l.observacion)
      );
      if (revisionEntry) {
        return {
          fecha: revisionEntry.fecha,
          observacion: revisionEntry.observacion || OBS_PEDIDO_PAGO_ENVIADO,
        };
      }
      if (pagoEstado === 'en_revision' || pagoEstado === 'pagado') {
        return {
          fecha: pedido.fecha_pedido || pedido.fecha_actualizacion || null,
          observacion: pagoEstado === 'en_revision' ? OBS_PEDIDO_PAGO_ENVIADO : null,
        };
      }
      return null;
    }

    if (step === 'repartidor_tomo_pedido') {
      const tomLogs = log.filter((l) => isLogRepartidorTomoPedido(l));
      return tomLogs.length ? tomLogs[tomLogs.length - 1] : null;
    }

    if (step === 'pendiente_aceptar_asociado') {
      if (!asociadosYaAceptaron(asociados)) return null;
      const f = minFechaAsoc(asociados, 'hora_aceptado');
      if (f) return { fecha: f, observacion: null };
      const aceptLog = log.filter((l) => l.estado_nuevo === 'aceptado_asociado');
      return aceptLog.length ? aceptLog[0] : null;
    }

    if (entries.length) {
      const ult = entries[entries.length - 1];
      if (step === 'pagado' && (isObsAsignacionRepartidor(ult.observacion) || isLogRepartidorTomoPedido(ult))) {
        return null;
      }
      return ult;
    }

    if (step === 'pagado' && pagoEstado === 'pagado') {
      const pagadoLog = log.filter(
        (l) => l.estado_nuevo === 'pagado'
          && !isObsAsignacionRepartidor(l.observacion)
          && !isLogRepartidorTomoPedido(l)
      );
      if (pagadoLog.length) return pagadoLog[pagadoLog.length - 1];
      const aprobLog = log.find(
        (l) => /pago\s+aprobado/i.test(String(l.observacion || '')) && l.estado_nuevo === 'pagado'
      );
      if (aprobLog) return aprobLog;
      return { fecha: pedido.fecha_actualizacion || pedido.fecha_pedido, observacion: null };
    }
    if (step === 'aceptado_asociado') {
      if (!asociadosYaAceptaron(asociados)) return null;
      const f = minFechaAsoc(asociados, 'hora_aceptado');
      if (f) return { fecha: f, observacion: null };
      const aceptLog = log.filter((l) => l.estado_nuevo === 'aceptado_asociado');
      return aceptLog.length ? aceptLog[aceptLog.length - 1] : null;
    }
    if (step === 'por_recoger') {
      const f = maxFechaAsoc(asociados, 'hora_por_recoger');
      return f ? { fecha: f, observacion: null } : null;
    }
    if (step === 'recogido') {
      const f = maxFechaAsoc(asociados, 'hora_recogido');
      if (f) return { fecha: f, observacion: null };
      const recogLog = log.filter((l) => l.estado_nuevo === 'recogido');
      return recogLog.length ? recogLog[recogLog.length - 1] : null;
    }
    if (step === 'en_camino') {
      const camLog = log.filter((l) => l.estado_nuevo === 'en_camino');
      return camLog.length ? camLog[camLog.length - 1] : null;
    }
    return null;
  }

  function timelineStepClass(i, progress, estado) {
    const { lastDoneIdx, activeIdx } = progress;
    const esTerminal = ESTADOS_TERMINALES.includes(estado);

    if (i <= lastDoneIdx) return 'done';
    if (i === activeIdx && !esTerminal) return 'active';
    return '';
  }

  let lastSerialized = '';
  async function poll() {
    if (!ctx.idPedido || !ctx.codigoSeguimiento) return;
    try {
      let apiUrl = 'models/pedido_estado_consultar.php?id_pedido='
        + encodeURIComponent(String(ctx.idPedido))
        + '&codigo=' + encodeURIComponent(String(ctx.codigoSeguimiento));
      const r = await fetch(apiUrl, { cache: 'no-store' });
      const j = await r.json();
      if (!j.ok) {
        $('seg-loading').textContent = j.mensaje || 'No se pudo cargar el pedido.';
        return;
      }
      const sig = JSON.stringify({
        e: j.pedido.estado,
        p: j.pedido.pago_estado,
        r: j.pedido.id_repartidor,
        ll: j.log.length,
        lf: j.log.length ? j.log[j.log.length - 1].fecha : '',
        tom: repartidorTomoPedido(j.log || []),
        a: (j.asociados || []).map((a) =>
          [a.estado, a.hora_aceptado, a.hora_por_recoger, a.hora_recogido].join('|')
        ).join(','),
        v: j.valoraciones || null,
      });
      $('seg-loading').style.display = 'none';
      $('seg-content').style.display = 'block';
      if (sig !== lastSerialized) {
        lastSerialized = sig;
        render(j);
      }
    } catch (e) {
      console.warn('poll', e);
    }
  }

  function render(data) {
    const p = data.pedido || {};
    const log = data.log || [];
    const asociados = data.asociados || [];

    const estado = String(p.estado || '');
    const pago = String(p.pago_estado || '');
    const estadoEl = $('seg-estado-badge');
    estadoEl.className = 'seg-estado-badge s-' + estado;
    estadoEl.textContent = ESTADO_LABELS[estado] || estado || '—';
    const pagoEl = $('seg-pago-badge');
    pagoEl.className = 'seg-pago-badge s-' + pago;
    pagoEl.textContent = ESTADO_PAGO_LABELS[pago] || pago || '—';
    $('seg-total').textContent = Number(p.total || 0).toFixed(2);

    const codigoEl = document.getElementById('seg-codigo-display');
    if (codigoEl && p.codigo_seguimiento) {
      codigoEl.textContent = String(p.codigo_seguimiento);
    }

    const flow = buildFlow(p, log);
    const progress = resolveTimelineProgress(flow, estado, pago, asociados, p, log);
    const tl = $('seg-timeline');
    tl.innerHTML = flow.map((step, i) => {
      const entry = resolveStepLogEntry(step, log, pago, p, asociados);
      const cls = timelineStepClass(i, progress, estado);
      const obsText = entry && entry.observacion ? String(entry.observacion) : '';
      const fecha = entry && entry.fecha
        ? '<span class="seg-tl-fecha">' + escapeHtml(fmtFecha(entry.fecha)) + '</span>'
        : '';
      const obsHtml = obsText ? '<div class="seg-tl-obs">' + escapeHtml(obsText) + '</div>' : '';
      return '<li class="' + cls + '"><b>' + escapeHtml(ESTADO_LABELS[step] || step) + '</b>' + fecha + obsHtml + '</li>';
    }).join('');

    const rep = $('seg-repartidor');
    if (p.id_repartidor) {
      rep.innerHTML = `
        <p><i class="fas fa-user-tag"></i> <b>${escapeHtml((p.repartidor_nombre || '').trim() || '—')}</b></p>
        <p><i class="fas fa-motorcycle"></i> ${escapeHtml(p.vehiculo_nombre || '—')} — Placa <b>${escapeHtml(p.repartidor_placa || '—')}</b></p>
        ${p.repartidor_color ? `<p><i class="fas fa-palette"></i> Color: ${escapeHtml(p.repartidor_color)}</p>` : ''}
        ${p.repartidor_celular ? `<p><i class="fas fa-phone"></i> ${escapeHtml(p.repartidor_celular)}</p>` : ''}
      `;
    } else {
      rep.innerHTML = `<p style="color:#64748b;"><i class="fas fa-clock"></i> Aún no se ha asignado un repartidor.</p>`;
    }

    const ase = $('seg-asociados');
    if (!asociados.length) {
      ase.innerHTML = `<p style="color:#64748b;">Sin asociados registrados.</p>`;
    } else {
      ase.innerHTML = asociados.map((a) => {
        const est = String(a.estado || 'pendiente');
        const tiempos = [];
        if (a.hora_aceptado) tiempos.push(`<span>Aceptado: <b>${fmtFecha(a.hora_aceptado)}</b></span>`);
        if (a.hora_por_recoger) tiempos.push(`<span>Listo: <b>${fmtFecha(a.hora_por_recoger)}</b></span>`);
        if (a.hora_recogido) tiempos.push(`<span>Recogido: <b>${fmtFecha(a.hora_recogido)}</b></span>`);
        return `
          <div class="seg-asoc-card">
            <span class="nombre">${escapeHtml(a.asociado_nombre || ('Asociado #' + a.id_asociado))}</span>
            <span class="estado s-${est}">${escapeHtml(est)}</span>
            <div class="tiempos">${tiempos.join('') || '<span style="color:#94a3b8;">Sin actividad aún</span>'}</div>
          </div>`;
      }).join('');
    }

    $('seg-direccion').textContent = p.direccion_envio || '—';
    renderValoraciones(p, asociados, data.valoraciones);
  }

  document.addEventListener('DOMContentLoaded', () => {
    bindValoracionesClicks();
    poll();
    setInterval(poll, POLL_MS);
    if (window.location.hash === '#calificar') {
      const scrollToVal = () => {
        const el = $('seg-valoraciones');
        if (el && el.style.display !== 'none') {
          el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      };
      setTimeout(scrollToVal, 800);
    }
  });
})();
