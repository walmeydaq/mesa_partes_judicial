/* ============================================================
 * pedido_checkout.js
 * Lógica del flujo de delivery en pedido_previo.php:
 *  - Carga tipos de envío + datos de pagos (configuracion)
 *  - Lista/crea direcciones del cliente (Google Maps + ubigeo)
 *  - Cotiza dinámicamente (distancia, costo, recargo, repartidor)
 *  - Confirma el pedido y redirige a pedido_pago.php
 * Mantiene intacto el flujo "tienda" / WhatsApp / invitado de carrito.js.
 * ============================================================ */
(function () {
  'use strict';

  const STATE = {
    envios: [],
    pagos: {},
    culqi: { configurado: false, public_key: '' },
    direcciones: [],
    idDireccionSeleccionada: 0,
    idEnvioSeleccionado: 0,
    ultimaCotizacion: null,
    cotizandoToken: 0,
    catalogosCargados: false,
  };

  const $ = (id) => document.getElementById(id);

  function showToast(msg, ok = true) {
    if (!msg) return;
    alert(msg);
  }

  function fmt(num) {
    const n = Number(num) || 0;
    return n.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function getCsrf() {
    const m = document.querySelector('meta[name="csrf-token"]');
    return (window.CSRF_TOKEN || (m && m.getAttribute('content')) || '');
  }

  // =========================================================
  // Carga catálogos (tipos envío + datos pago + culqi)
  // =========================================================
  async function loadCatalogos() {
    try {
      const r = await fetch('models/pedido_checkout_catalogos.php');
      const data = await r.json();
      if (data && data.ok) {
        STATE.envios = data.envios || [];
        STATE.pagos = data.pagos || {};
        STATE.culqi = data.culqi || { configurado: false, public_key: '' };
      } else {
        STATE.envios = [];
      }
    } catch (e) {
      console.warn('catalogos err', e);
      STATE.envios = [];
    }
    STATE.catalogosCargados = true;
    syncCheckoutSoloProgramado();
    syncDeliveryUI();
    refrescarAvisoAsociadosCheckout();
  }

  function tieneTiposEnvio() {
    return Array.isArray(STATE.envios) && STATE.envios.length > 0;
  }

  function refrescarAvisoAsociadosCheckout() {
    if (typeof window.refrescarUbicacionAvisoAsociados === 'function') {
      window.refrescarUbicacionAvisoAsociados();
    }
  }

  function esSoloProgramado() {
    return window.checkoutSoloProgramado === true;
  }

  function enviosDisponibles() {
    if (!Array.isArray(STATE.envios)) return [];
    if (!esSoloProgramado()) return STATE.envios;
    return STATE.envios.filter((e) => Number(e.inmediato || 0) !== 1);
  }

  function mensajeSoloProgramado() {
    return window.checkoutAsociadosMsg
      || 'Solo puede enviar el pedido con envío programado porque el asociado no se encuentra disponible, está en descanso o fuera de horario.';
  }

  function pintarAvisoSoloProgramadoEnvio() {
    const sec = $('checkout-envio-tipo-section');
    if (!sec) return;
    let av = $('checkout-solo-programado-aviso');
    if (!esSoloProgramado()) {
      if (av) av.remove();
      return;
    }
    if (!av) {
      av = document.createElement('div');
      av.id = 'checkout-solo-programado-aviso';
      av.className = 'checkout-solo-programado-aviso';
      sec.insertBefore(av, sec.firstChild);
    }
    av.style.display = 'block';
    av.innerHTML = '<i class="fas fa-clock" aria-hidden="true"></i> ' + escapeHtml(mensajeSoloProgramado());
  }

  /** Solo corrige selección inmediata inválida; no recotiza salvo que cambie el tipo. */
  function asegurarEnvioProgramadoSeleccionado() {
    if (!STATE.catalogosCargados) return;

    const lista = enviosDisponibles();
    let forzarPintar = false;
    let recotizar = false;

    if (esSoloProgramado()) {
      if (!lista.length) {
        STATE.idEnvioSeleccionado = 0;
        forzarPintar = true;
      } else {
        const idActual = Number(STATE.idEnvioSeleccionado) || 0;
        const permitido = lista.some((e) => Number(e.id_envio_tipo) === idActual);
        if (!permitido) {
          STATE.idEnvioSeleccionado = Number(lista[0].id_envio_tipo);
          forzarPintar = true;
          recotizar = true;
        }
      }
    }

    pintarAvisoSoloProgramadoEnvio();
    if (forzarPintar) {
      pintarEnvioActivo(recotizar);
    }
  }
  window.asegurarEnvioProgramadoCheckout = asegurarEnvioProgramadoSeleccionado;

  function syncCheckoutSoloProgramado() {
    asegurarEnvioProgramadoSeleccionado();
    if (!esSoloProgramado() || enviosDisponibles().length) {
      pintarEnvios();
    }
  }
  window.syncCheckoutSoloProgramado = syncCheckoutSoloProgramado;

  function setCotizacionSectionVisible(show) {
    const sec = $('checkout-cotizacion-section');
    const panel = $('cotizacion-panel');
    if (!sec) return;
    if (show) {
      sec.style.display = 'flex';
      if (panel) panel.style.display = 'block';
    } else {
      sec.style.display = 'none';
      if (panel) panel.style.display = 'none';
    }
  }

  function setDeliveryCatalogBlocks(show) {
    const display = show ? 'flex' : 'none';
    const envioSec = $('checkout-envio-tipo-section');
    const dirSec = $('checkout-direccion-entrega-section');
    if (envioSec) envioSec.style.display = display;
    if (dirSec) dirSec.style.display = display;
    if (!show) setCotizacionSectionVisible(false);
  }

  /** Usuario logueado + delivery: tipos de envío vs dirección de texto simple. */
  function syncDeliveryUI() {
    const isLogged = ($('is-logged-in') && $('is-logged-in').value === '1');
    const dirGroupSimple = $('pedido-direccion-group');
    const sel = document.querySelector('input[name="pedido_tipo_entrega"]:checked');
    const val = sel ? sel.value : '';
    if (!isLogged || val !== 'delivery') {
      return;
    }
    if (!STATE.catalogosCargados) {
      return;
    }
    if (tieneTiposEnvio()) {
      if (dirGroupSimple) dirGroupSimple.style.display = 'none';
      setDeliveryCatalogBlocks(true);
      if (!STATE.direcciones.length) loadDirecciones();
    } else {
      if (dirGroupSimple) dirGroupSimple.style.display = 'block';
      setDeliveryCatalogBlocks(false);
      STATE.idEnvioSeleccionado = 0;
      resetCotizacion();
    }
    refrescarAvisoAsociadosCheckout();
  }

  function getEnvioPredeterminado() {
    const lista = enviosDisponibles();
    if (!lista.length) return null;
    if (esSoloProgramado()) {
      return lista[0];
    }
    return lista.find((e) => Number(e.inmediato) === 1) || lista[0];
  }

  function getEnvioActivo() {
    const lista = enviosDisponibles();
    if (!lista.length) return null;
    const id = Number(STATE.idEnvioSeleccionado) || 0;
    if (id > 0) {
      const found = lista.find((e) => Number(e.id_envio_tipo) === id);
      if (found) return found;
    }
    return getEnvioPredeterminado();
  }

  function buildEnvioCardHtml(e, opts = {}) {
    const { selectable = false, selected = false, staticCard = false, disabled = false } = opts;
    const esInmediato = Number(e.inmediato || 0) === 1;
    const safeDesc = (e.descripcion_envio || '').toString()
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const cls = [
      'envio-card',
      selected ? 'selected' : '',
      staticCard ? 'checkout-envio-activa-card' : '',
      selectable ? 'envio-card--pickable' : '',
      disabled ? 'envio-card--disabled' : '',
    ].filter(Boolean).join(' ');
    const badgeHtml = esInmediato
      ? '<span class="badge-confirm">Asignar Repartidor Disponible</span>'
      : '<span class="badge-programar">Envío Programado</span>';
    return `
      <div class="${cls}" data-id="${e.id_envio_tipo}" data-inmediato="${esInmediato ? 1 : 0}">
        ${badgeHtml}
        <span class="envio-nombre"><i class="fas fa-rocket" style="color:#2563eb;"></i>${escapeHtml(e.nombre || '')}</span>
        <span class="envio-desc">${safeDesc}</span>
      </div>`;
  }

  function bindEnvioActivoDelegated() {
    const wrap = $('checkout-envio-activo');
    if (!wrap || wrap.dataset.envioDelegated === '1') return;
    wrap.dataset.envioDelegated = '1';
    wrap.addEventListener('click', (e) => {
      if (e.target.closest('#btn-cambiar-envio') || e.target.closest('.checkout-activa-card--clickable')) {
        e.preventDefault();
        abrirModalCambiarEnvio();
      }
    });
    wrap.addEventListener('keydown', (e) => {
      const card = e.target.closest('.checkout-activa-card--clickable');
      if (card && (e.key === 'Enter' || e.key === ' ')) {
        e.preventDefault();
        abrirModalCambiarEnvio();
      }
    });
  }

  function pintarEnvioActivo(recotizar = false) {
    const wrap = $('checkout-envio-activo');
    if (!wrap) return;

    const lista = enviosDisponibles();
    pintarAvisoSoloProgramadoEnvio();

    if (!lista.length) {
      wrap.innerHTML = esSoloProgramado()
        ? '<div class="checkout-solo-programado-aviso">' + escapeHtml(mensajeSoloProgramado()) + '</div>'
        : '';
      STATE.idEnvioSeleccionado = 0;
      return;
    }

    const activo = getEnvioActivo();
    if (!activo) {
      STATE.idEnvioSeleccionado = 0;
      return;
    }

    const idAnterior = Number(STATE.idEnvioSeleccionado) || 0;
    STATE.idEnvioSeleccionado = Number(activo.id_envio_tipo);
    const puedeCambiar = lista.length > 1;
    wrap.innerHTML = `
      ${buildEnvioCardHtml(activo, { selected: true, staticCard: true })}
      ${puedeCambiar ? `<button type="button" id="btn-cambiar-envio" class="checkout-btn-cambiar-dir">
        <i class="fas fa-exchange-alt" aria-hidden="true"></i> Cambiar tipo de envío
      </button>` : ''}`;

    if (puedeCambiar) {
      const card = wrap.querySelector('.checkout-envio-activa-card');
      if (card) {
        card.classList.add('checkout-activa-card--clickable');
        card.setAttribute('role', 'button');
        card.setAttribute('tabindex', '0');
        card.setAttribute('title', 'Cambiar tipo de envío');
        card.setAttribute('aria-label', 'Cambiar tipo de envío');
      }
    }

    const cambioEnvio = idAnterior !== STATE.idEnvioSeleccionado;
    if (recotizar || cambioEnvio) {
      if (STATE.idDireccionSeleccionada) cotizar();
    }
  }

  function pintarEnvios() {
    pintarEnvioActivo();
  }

  function cerrarModalCambiarEnvio() {
    const modal = $('modal-cambiar-envio');
    if (modal) modal.style.display = 'none';
    document.body.classList.remove('checkout-modal-cambiar-envio-open');
  }

  function abrirModalCambiarEnvio() {
    const modal = $('modal-cambiar-envio');
    const listaEl = $('modal-cambiar-envio-lista');
    const enviosLista = enviosDisponibles();
    if (!modal || !listaEl || enviosLista.length < 2) return;

    listaEl.innerHTML = enviosLista.map((e) => buildEnvioCardHtml(e, {
      selectable: true,
      selected: Number(e.id_envio_tipo) === Number(STATE.idEnvioSeleccionado),
    })).join('');

    listaEl.querySelectorAll('.envio-card').forEach((card) => {
      card.addEventListener('click', () => {
        const id = Number(card.getAttribute('data-id'));
        if (!id) return;
        if (id === Number(STATE.idEnvioSeleccionado)) {
          cerrarModalCambiarEnvio();
          return;
        }
        STATE.idEnvioSeleccionado = id;
        cerrarModalCambiarEnvio();
        pintarEnvioActivo(true);
      });
    });

    modal.style.display = 'flex';
    document.body.classList.add('checkout-modal-cambiar-envio-open');
  }

  function bindModalCambiarEnvio() {
    const modal = $('modal-cambiar-envio');
    if (!modal || modal.dataset.bound === '1') return;
    modal.dataset.bound = '1';
    const btnClose = $('btn-cerrar-cambiar-envio');
    if (btnClose) btnClose.addEventListener('click', cerrarModalCambiarEnvio);
    modal.querySelectorAll('[data-close-cambiar-envio]').forEach((el) => {
      el.addEventListener('click', cerrarModalCambiarEnvio);
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && modal.style.display === 'flex') cerrarModalCambiarEnvio();
    });
  }

  // =========================================================
  // Direcciones del cliente
  // =========================================================
  function getDireccionPredeterminada() {
    if (!STATE.direcciones.length) return null;
    return STATE.direcciones.find((d) => Number(d.es_predeterminada) === 1) || STATE.direcciones[0];
  }

  function getDireccionActiva() {
    if (!STATE.direcciones.length) return null;
    const idSel = Number(STATE.idDireccionSeleccionada) || 0;
    if (idSel > 0) {
      const found = STATE.direcciones.find((d) => Number(d.id_direccion) === idSel);
      if (found) return found;
    }
    return getDireccionPredeterminada();
  }

  function buildDirCardHtml(d, opts = {}) {
    const {
      selectable = false,
      selected = false,
      showActions = false,
      staticCard = false,
    } = opts;
    const ubigeo = [d.distrito_nombre, d.provincia_nombre, d.departamento_nombre]
      .filter(Boolean).join(' / ');
    const isPred = Number(d.es_predeterminada) === 1;
    const cls = [
      'dir-card',
      selected ? 'selected' : '',
      staticCard ? 'checkout-dir-activa-card' : '',
      selectable ? 'dir-card--pickable' : '',
    ].filter(Boolean).join(' ');
    const actions = showActions
      ? `<div class="dir-actions">
          <button type="button" class="dir-btn edit" data-act="edit" title="Editar"><i class="fas fa-pen"></i></button>
          <button type="button" class="dir-btn" data-act="del" title="Eliminar"><i class="fas fa-trash"></i></button>
        </div>`
      : '';
    return `
      <div class="${cls}" data-id="${d.id_direccion}">
        <div class="dir-info">
          <div class="dir-direccion">
            <i class="fas fa-map-pin" style="color:#dc2626;"></i>
            ${escapeHtml(d.direccion || '')}
            ${isPred ? '<span class="dir-pred">PREDET.</span>' : ''}
          </div>
          ${d.referencia ? `<div class="dir-ref">${escapeHtml(d.referencia)}</div>` : ''}
          ${ubigeo ? `<div class="dir-ubigeo">${escapeHtml(ubigeo)}</div>` : ''}
        </div>
        ${actions}
      </div>`;
  }

  async function loadDirecciones() {
    const wrap = $('checkout-direccion-activa');
    if (!wrap) return;
    wrap.innerHTML = '<div class="dir-skeleton">Cargando dirección...</div>';
    try {
      const r = await fetch('models/cliente_direcciones_listar.php?all=1');
      const data = await r.json();
      STATE.direcciones = (data && data.ok) ? (data.direcciones || []) : [];
    } catch (e) {
      STATE.direcciones = [];
    }
    pintarDirecciones();
  }

  function pintarDireccionActiva() {
    const wrap = $('checkout-direccion-activa');
    if (!wrap) return;

    if (!STATE.direcciones.length) {
      wrap.innerHTML = typeof buildSectionEmptyBlock === 'function'
        ? buildSectionEmptyBlock(
            'Aún no tienes direcciones guardadas. Haz clic en "+ Nueva dirección" para agregar tu primera dirección.',
            'fa-solid fa-location-dot'
          )
        : `<div class="dir-empty">
        <i class="fas fa-info-circle"></i> Aún no tienes direcciones guardadas.
        Haz clic en <b>"+ Nueva dirección"</b> para agregar tu primera dirección.
      </div>`;
      STATE.idDireccionSeleccionada = 0;
      return;
    }

    const activa = getDireccionActiva();
    if (!activa) {
      STATE.idDireccionSeleccionada = 0;
      return;
    }

    STATE.idDireccionSeleccionada = Number(activa.id_direccion);
    const puedeCambiar = STATE.direcciones.length > 1;
    wrap.innerHTML = `
      ${buildDirCardHtml(activa, { selected: true, staticCard: true })}
      ${puedeCambiar ? `<button type="button" id="btn-cambiar-direccion" class="checkout-btn-cambiar-dir">
        <i class="fas fa-exchange-alt" aria-hidden="true"></i> Cambiar dirección
      </button>` : ''}`;

    const btnCambiar = $('btn-cambiar-direccion');
    if (btnCambiar) btnCambiar.addEventListener('click', abrirModalCambiarDireccion);

    if (puedeCambiar) {
      const card = wrap.querySelector('.checkout-dir-activa-card');
      if (card) {
        card.classList.add('checkout-activa-card--clickable');
        card.setAttribute('role', 'button');
        card.setAttribute('tabindex', '0');
        card.setAttribute('title', 'Cambiar dirección');
        card.setAttribute('aria-label', 'Cambiar dirección');
        card.addEventListener('click', abrirModalCambiarDireccion);
        card.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            abrirModalCambiarDireccion();
          }
        });
      }
    }

    cotizar();
  }

  function pintarDirecciones() {
    pintarDireccionActiva();
  }

  function cerrarModalCambiarDireccion() {
    const modal = $('modal-cambiar-direccion');
    if (modal) modal.style.display = 'none';
    document.body.classList.remove('checkout-modal-cambiar-dir-open');
  }

  function abrirModalCambiarDireccion() {
    const modal = $('modal-cambiar-direccion');
    const lista = $('modal-cambiar-direccion-lista');
    if (!modal || !lista || STATE.direcciones.length < 2) return;

    lista.innerHTML = STATE.direcciones.map((d) => buildDirCardHtml(d, {
      selectable: true,
      selected: Number(d.id_direccion) === Number(STATE.idDireccionSeleccionada),
      showActions: true,
    })).join('');

    lista.querySelectorAll('.dir-card').forEach((card) => {
      card.addEventListener('click', (ev) => {
        if (ev.target.closest('.dir-btn')) return;
        const id = Number(card.getAttribute('data-id'));
        if (!id) return;
        STATE.idDireccionSeleccionada = id;
        cerrarModalCambiarDireccion();
        pintarDireccionActiva();
      });
    });
    lista.querySelectorAll('.dir-btn').forEach((b) => {
      b.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = Number(b.closest('.dir-card')?.getAttribute('data-id'));
        const act = b.getAttribute('data-act');
        if (act === 'del') eliminarDireccion(id);
        if (act === 'edit') {
          cerrarModalCambiarDireccion();
          abrirModalDireccion(id);
        }
      });
    });

    modal.style.display = 'flex';
    document.body.classList.add('checkout-modal-cambiar-dir-open');
  }

  function bindModalCambiarDireccion() {
    const modal = $('modal-cambiar-direccion');
    if (!modal || modal.dataset.bound === '1') return;
    modal.dataset.bound = '1';
    const btnClose = $('btn-cerrar-cambiar-direccion');
    if (btnClose) btnClose.addEventListener('click', cerrarModalCambiarDireccion);
    modal.querySelectorAll('[data-close-cambiar-dir]').forEach((el) => {
      el.addEventListener('click', cerrarModalCambiarDireccion);
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && modal.style.display === 'flex') cerrarModalCambiarDireccion();
    });
  }

  async function eliminarDireccion(id) {
    if (!id) return;
    if (!confirm('¿Eliminar esta dirección?')) return;
    const fd = new FormData();
    fd.append('id_direccion', String(id));
    fd.append('csrf_token', getCsrf());
    try {
      const r = await fetch('models/cliente_direcciones_eliminar.php', { method: 'POST', body: fd });
      const j = await r.json();
      if (!j.ok) {
        showToast(j.mensaje || 'No se pudo eliminar', false);
        return;
      }
      if (Number(STATE.idDireccionSeleccionada) === Number(id)) {
        STATE.idDireccionSeleccionada = 0;
      }
      await loadDirecciones();
      const modal = $('modal-cambiar-direccion');
      if (modal && modal.style.display === 'flex') {
        if (STATE.direcciones.length > 1) abrirModalCambiarDireccion();
        else cerrarModalCambiarDireccion();
      }
    } catch (e) {
      showToast('Error de conexión', false);
    }
  }

  // =========================================================
  // Cotización dinámica
  // =========================================================
  function getItemsFromCart() {
    if (typeof window.groupCartItems === 'function') {
      return window.groupCartItems().items.map((it) => ({
        id_producto: it.id_producto,
        cantidad: it.cantidad,
        opciones_json: it.opciones_json,
      }));
    }
    const carrito = JSON.parse(localStorage.getItem('cart') || '[]');
    const map = {};
    carrito.forEach((c) => {
      const k = c.id;
      if (!map[k]) map[k] = { id_producto: c.id, cantidad: 0, opciones_json: c.caracteristicas ? JSON.stringify(c.caracteristicas) : null };
      map[k].cantidad += 1;
    });
    return Object.values(map);
  }

  function getDescripcionEnvioTipo(idEnvio) {
    const id = Number(idEnvio) || 0;
    if (!id) return '';
    const envio = (STATE.envios || []).find((e) => Number(e.id_envio_tipo) === id);
    return envio && envio.descripcion_envio ? String(envio.descripcion_envio).trim() : '';
  }

  function resetCotizacion() {
    setCotizacionSectionVisible(false);
    STATE.ultimaCotizacion = null;
    refrescarAvisoAsociadosCheckout();
  }

  async function cotizar() {
    const idEnvio = STATE.idEnvioSeleccionado;
    const idDir = STATE.idDireccionSeleccionada;
    if (!idEnvio || !idDir) { resetCotizacion(); return; }

    const items = getItemsFromCart();
    if (!items.length) { resetCotizacion(); return; }

    const myToken = ++STATE.cotizandoToken;
    setCotizacionSectionVisible(true);
    const panel = $('cotizacion-panel');
    const asocPendiente = window.checkoutAsociadosOk === false && window.checkoutAsociadosMsg;
    if (!asocPendiente) {
      $('ct-aviso-repartidor').style.display = 'none';
      $('ct-aviso-repartidor').className = 'cotizacion-aviso';
    } else {
      refrescarAvisoAsociadosCheckout();
    }
    $('ct-distancia').textContent = '...';
    $('ct-productos').textContent = '...';
    $('ct-delivery').textContent = '...';
    $('ct-recargo').textContent = '...';
    $('ct-total').textContent = '...';

    const fd = new FormData();
    fd.append('csrf_token', getCsrf());
    fd.append('id_envio_tipo', String(idEnvio));
    fd.append('id_direccion', String(idDir));
    fd.append('items', JSON.stringify(items));

    try {
      const r = await fetch('models/pedido_cotizar_delivery.php', { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json();
      if (myToken !== STATE.cotizandoToken) return;

      if (!j.ok) {
        $('ct-distancia').textContent = '0';
        $('ct-productos').textContent = '0.00';
        $('ct-delivery').textContent = '0.00';
        $('ct-total').textContent = '0.00';
        if (j.solo_programado) {
          const av = $('ct-aviso-repartidor');
          av.style.display = 'block';
          av.className = 'cotizacion-aviso error';
          av.textContent = j.mensaje || mensajeSoloProgramado();
          STATE.ultimaCotizacion = null;
          asegurarEnvioProgramadoSeleccionado();
          return;
        }
        const esInmediato = Number(j.inmediato) === 1;
        const hayRep = esInmediato
          && j.hay_repartidor_disponible === true
          && Number(j.id_repartidor_propuesto) > 0;
        const vehNom = String(j.vehiculo_nombre || '').trim();
        const vehTxt = vehNom ? ` para ${vehNom}` : '';
        const av = $('ct-aviso-repartidor');
        av.style.display = 'block';
        if (hayRep) {
          av.className = 'cotizacion-aviso ok';
          av.textContent = `¡Repartidor disponible${vehTxt}! a continuación confirma el pago y enviaremos tu pedido`;
          if (j.mensaje) showToast(j.mensaje, false);
        } else if (esInmediato) {
          av.className = 'cotizacion-aviso error';
          av.textContent = `No hay repartidores disponibles${vehTxt} en este momento. Elige otro tipo de envío o intenta más tarde.`;
        } else {
          av.className = 'cotizacion-aviso error';
          av.textContent = j.mensaje || 'No se pudo cotizar el envío.';
        }
        STATE.ultimaCotizacion = null;
        refrescarAvisoAsociadosCheckout();
        return;
      }

      STATE.ultimaCotizacion = j;
      $('ct-distancia').textContent = (Number(j.distancia_km) || 0).toFixed(2);
      $('ct-productos').textContent = fmt(j.costo_productos);
      $('ct-delivery').textContent = fmt(j.costo_delivery);
      if (Number(j.costo_recargo) > 0) {
        $('ct-row-recargo').style.display = 'flex';
        $('ct-recargo').textContent = fmt(j.costo_recargo);
      } else {
        $('ct-row-recargo').style.display = 'none';
      }
      if (j.vehiculo_nombre) {
        $('ct-row-vehiculo').style.display = 'flex';
        $('ct-vehiculo').textContent = j.vehiculo_nombre;
      }
      $('ct-total').textContent = fmt(j.total);

      const esInmediato = Number(j.inmediato) === 1;
      const hayRep = esInmediato
        && j.hay_repartidor_disponible === true
        && Number(j.id_repartidor_propuesto) > 0;
      const vehNom = String(j.vehiculo_nombre || '').trim();
      const vehTxt = vehNom ? ` para ${vehNom}` : '';
      const av = $('ct-aviso-repartidor');
      if (esInmediato && !hayRep) {
        av.style.display = 'block';
        av.className = 'cotizacion-aviso error';
        av.textContent = `No hay repartidores disponibles${vehTxt} en este momento. Elige otro tipo de envío o intenta más tarde.`;
      } else if (esInmediato && hayRep) {
        av.style.display = 'block';
        av.className = 'cotizacion-aviso ok';
        av.textContent = `¡Repartidor disponible${vehTxt}! a continuación confirma el pago y enviaremos tu pedido`;
      } else {
        av.style.display = 'block';
        av.className = 'cotizacion-aviso ok';
        const desc = String(j.descripcion_envio || getDescripcionEnvioTipo(idEnvio) || '').trim();
        av.textContent = desc || 'Procedemos directo al pago al confirmar.';
      }
      if (esSoloProgramado()) {
        pintarAvisoSoloProgramadoEnvio();
      }
    } catch (e) {
      console.error('cotizar', e);
      const av = $('ct-aviso-repartidor');
      av.style.display = 'block';
      av.classList.add('error');
      av.textContent = 'Error de conexión al cotizar.';
      STATE.ultimaCotizacion = null;
    }
  }

  // =========================================================
  // Modal de dirección + Google Maps (compartido: direccion_modal.js)
  // =========================================================
  function abrirModalDireccion(idEdit) {
    if (!window.DireccionModal) return;
    const d = idEdit
      ? STATE.direcciones.find((x) => Number(x.id_direccion) === Number(idEdit))
      : null;
    const esPrimera = !idEdit && STATE.direcciones.length === 0;
    DireccionModal.open(idEdit, d, { marcarPredeterminada: esPrimera });
  }

  function bindModalDireccion() {
    if (!window.DireccionModal) return;
    DireccionModal.init({
      notify: showToast,
      onSaved: async (j) => {
        if (j.id_direccion) STATE.idDireccionSeleccionada = Number(j.id_direccion);
        await loadDirecciones();
      },
    });
    const btnNueva = $('btn-nueva-direccion');
    if (btnNueva) btnNueva.addEventListener('click', () => abrirModalDireccion(0));
  }

  // =========================================================
  // Confirmar pedido (sólo para flujo delivery + usuario logueado)
  // =========================================================
  async function confirmarPedidoDelivery(btn) {
    if (typeof window.validarAsociadosCarritoCheckout === 'function') {
      const okAsoc = await window.validarAsociadosCarritoCheckout();
      if (!okAsoc) {
        return;
      }
    }

    const items = getItemsFromCart();
    if (!items.length) { showToast('Tu carrito está vacío.'); return; }

    const idEst = ($('checkout-establecimiento') && $('checkout-establecimiento').value) || '';

    if (!tieneTiposEnvio()) {
      const dirInp = $('pedido-direccion');
      const dirTxt = (dirInp && dirInp.value.trim()) || '';
      if (!dirTxt) { showToast('Ingresa la dirección de envío'); return; }
      if (dirTxt.length > 255) { showToast('La dirección no puede superar 255 caracteres.', false); return; }

      const original = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

      const fd = new FormData();
      fd.append('csrf_token', getCsrf());
      fd.append('tipo_entrega', 'delivery');
      fd.append('direccion_envio', dirTxt);
      fd.append('id_envio_tipo', '0');
      fd.append('id_direccion', '0');
      fd.append('id_establecimiento', String(idEst || 0));
      fd.append('items', JSON.stringify(items));

      try {
        const r = await fetch('models/pedido_checkout_preparar.php', { method: 'POST', body: fd });
        const txt = await r.text();
        let j; try { j = JSON.parse(txt); } catch (e) { throw new Error('Respuesta no es JSON: ' + txt); }
        if (!j.ok) { showToast(j.mensaje || 'No se pudo preparar el pago', false); btn.disabled = false; btn.innerHTML = original; return; }
        window.location.href = 'pedido_pago.php';
      } catch (e) {
        console.error(e);
        showToast('Error de conexión al crear pedido', false);
        btn.disabled = false;
        btn.innerHTML = original;
      }
      return;
    }

    if (!STATE.idEnvioSeleccionado) { showToast('Selecciona un tipo de envío'); return; }
    if (!STATE.idDireccionSeleccionada) { showToast('Selecciona o crea tu dirección de envío'); return; }
    const envioSel = getEnvioActivo();
    if (esSoloProgramado() && envioSel && Number(envioSel.inmediato || 0) === 1) {
      showToast(mensajeSoloProgramado(), false);
      asegurarEnvioProgramadoSeleccionado();
      return;
    }
    if (!STATE.ultimaCotizacion || !STATE.ultimaCotizacion.ok) {
      showToast('Espera a que se termine de calcular los costos del envío'); return;
    }
    const esInmediato = Number(STATE.ultimaCotizacion.inmediato) === 1;
    const hayRep = esInmediato
      && STATE.ultimaCotizacion.hay_repartidor_disponible === true
      && Number(STATE.ultimaCotizacion.id_repartidor_propuesto) > 0;
    if (esInmediato && !hayRep) {
      const vehNom = String(STATE.ultimaCotizacion.vehiculo_nombre || '').trim();
      const vehTxt = vehNom ? ` para ${vehNom}` : '';
      showToast(`No hay repartidores disponibles${vehTxt}. Cambia el tipo de envío.`);
      return;
    }

    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

    const fd = new FormData();
    fd.append('csrf_token', getCsrf());
    fd.append('tipo_entrega', 'delivery');
    fd.append('id_envio_tipo', String(STATE.idEnvioSeleccionado));
    fd.append('id_direccion', String(STATE.idDireccionSeleccionada));
    fd.append('id_establecimiento', String(idEst || 0));
    fd.append('items', JSON.stringify(items));

    try {
      const r = await fetch('models/pedido_checkout_preparar.php', { method: 'POST', body: fd });
      const txt = await r.text();
      let j; try { j = JSON.parse(txt); } catch (e) { throw new Error('Respuesta no es JSON: ' + txt); }
      if (!j.ok) { showToast(j.mensaje || 'No se pudo preparar el pago', false); btn.disabled = false; btn.innerHTML = original; return; }
      window.location.href = 'pedido_pago.php';
    } catch (e) {
      console.error(e);
      showToast('Error de conexión al preparar el pago', false);
      btn.disabled = false; btn.innerHTML = original;
    }
  }

  // =========================================================
  // Utilidades
  // =========================================================
  function escapeHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  /** Etiqueta del botón final (logueado): envío a domicilio → paso de pago; tienda → confirmar. */
  function syncRegisteredFinalizeLabel() {
    const span = $('btn-text-registered');
    if (!span) return;
    const sel = document.querySelector('input[name="pedido_tipo_entrega"]:checked');
    const val = sel ? sel.value : '';
    if (val === 'delivery') {
      span.innerHTML = 'Continuar con el pago <i class="fas fa-credit-card"></i>';
    } else {
      span.innerHTML = 'Confirmar Pedido <i class="fas fa-check-circle"></i>';
    }
  }

  function setupTipoEntregaWatcher() {
    const isLogged = ($('is-logged-in') && $('is-logged-in').value === '1');
    const radios = document.querySelectorAll('input[name="pedido_tipo_entrega"]');
    const dirGroupSimple = $('pedido-direccion-group');
    function apply() {
      const sel = document.querySelector('input[name="pedido_tipo_entrega"]:checked');
      const val = sel ? sel.value : '';
      if (!isLogged) {
        // Guest: solo se usa el input simple
        if (dirGroupSimple) dirGroupSimple.style.display = (val === 'delivery') ? 'block' : 'none';
        setDeliveryCatalogBlocks(false);
        return;
      }
      // Logueado: catálogo delivery al elegir envío a domicilio
      if (val === 'delivery') {
        if (!STATE.catalogosCargados) {
          setDeliveryCatalogBlocks(true);
          if (dirGroupSimple) dirGroupSimple.style.display = 'none';
          loadCatalogos();
        } else {
          syncDeliveryUI();
        }
      } else {
        setDeliveryCatalogBlocks(false);
        if (dirGroupSimple) dirGroupSimple.style.display = 'none';
      }
      syncRegisteredFinalizeLabel();
      refrescarAvisoAsociadosCheckout();
    }
    radios.forEach((r) => r.addEventListener('change', apply));
    apply();
  }

  function interceptConfirmBtn() {
    const isLogged = ($('is-logged-in') && $('is-logged-in').value === '1');
    const btn = $('btn-finalizar-proceso');
    if (!btn || !isLogged) return;
    // Captura el click ANTES que el handler de carrito.js. Usamos capture=true para tener prioridad.
    btn.addEventListener('click', function (ev) {
      const sel = document.querySelector('input[name="pedido_tipo_entrega"]:checked');
      const val = sel ? sel.value : '';
      if (val !== 'delivery') return; // deja que carrito.js maneje 'tienda'
      ev.preventDefault();
      ev.stopImmediatePropagation();
      confirmarPedidoDelivery(btn);
    }, true);
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (!$('checkout-establecimiento')) return; // no estamos en pedido_previo
    setupTipoEntregaWatcher();
    interceptConfirmBtn();
    bindModalDireccion();
    bindModalCambiarDireccion();
    bindModalCambiarEnvio();
    bindEnvioActivoDelegated();
  });

  window.PedidoCheckout = { state: STATE, abrirModalDireccion, syncRegisteredFinalizeLabel };
  window.syncRegisteredFinalizeLabel = syncRegisteredFinalizeLabel;
})();
