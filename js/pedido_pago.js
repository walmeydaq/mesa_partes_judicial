/* ============================================================
 * pedido_pago.js — Pasarela Culqi / Mercado Pago / Yape / Plin
 * ============================================================ */
(function () {
  'use strict';

  const ctx = window.PAGO_CTX || {};
  const $ = (id) => document.getElementById(id);

  function getCsrf() {
    const m = document.querySelector('meta[name="csrf-token"]');
    return (window.CSRF_TOKEN || (m && m.getAttribute('content')) || '');
  }

  function redirectSeguimiento(idPedido, codigoSeguimiento, redirectUrl) {
    const id = idPedido || ctx.idPedido;
    if (!id && !redirectUrl) return;
    if (typeof window.clearCart === 'function') window.clearCart();
    if (redirectUrl) {
      window.location.href = redirectUrl;
      return;
    }
    let url = 'pedido_seguimiento.php?id=' + encodeURIComponent(String(id));
    const codigo = String(codigoSeguimiento || ctx.codigoSeguimiento || '').trim().toUpperCase();
    if (codigo) url += '&codigo=' + encodeURIComponent(codigo);
    window.location.href = url;
  }

  function setMsg(el, msg, kind) {
    if (!el) return;
    el.className = 'pago-aviso' + (kind ? ' ' + kind : '');
    el.textContent = msg || '';
    el.style.display = msg ? 'block' : 'none';
  }

  function switchTab(tab) {
    document.querySelectorAll('.pago-tab').forEach((b) => b.classList.toggle('active', b.dataset.tab === tab));
    document.querySelectorAll('.pago-tab-content').forEach((c) => {
      c.style.display = (c.id === 'tab-' + tab) ? 'block' : 'none';
    });
  }

  function appendIdPedido(fd) {
    if (ctx.idPedido > 0) {
      fd.append('id_pedido', String(ctx.idPedido));
    }
  }

  function bindVoucherForms() {
    document.querySelectorAll('.voucher-form').forEach((form) => {
      const aviso = form.querySelector('.pago-aviso');
      form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const metodo = form.getAttribute('data-metodo');
        const file = form.querySelector('input[type="file"]').files[0];
        if (!file) { setMsg(aviso, 'Selecciona la captura del voucher.', 'error'); return; }
        if (file.size > 5 * 1024 * 1024) { setMsg(aviso, 'La imagen no debe superar 5 MB.', 'error'); return; }
        const ref = form.querySelector('input[name="referencia"]').value.trim();
        const btn = form.querySelector('button[type="submit"]');
        const orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';

        const fd = new FormData();
        fd.append('csrf_token', getCsrf());
        appendIdPedido(fd);
        fd.append('metodo', metodo);
        fd.append('referencia', ref);
        fd.append('voucher', file);
        if (ctx.creditoAplicado > 0 && !ctx.creditoCubreTotal) {
          fd.append('usar_credito', '1');
        }

        try {
          const r = await fetch('models/pedido_pago_voucher.php', { method: 'POST', body: fd });
          const j = await r.json();
          if (!j.ok) {
            setMsg(aviso, j.mensaje || 'No se pudo enviar el voucher.', 'error');
            btn.disabled = false;
            btn.innerHTML = orig;
            return;
          }
          setMsg(aviso, 'Voucher recibido. Redirigiendo al seguimiento...', 'ok');
          redirectSeguimiento(j.id_pedido, j.codigo_seguimiento, j.redirect_url);
        } catch (e) {
          console.error(e);
          setMsg(aviso, 'Error de conexión.', 'error');
          btn.disabled = false;
          btn.innerHTML = orig;
        }
      });
    });
  }

  function bindCulqi() {
    const btn = $('btn-pago-culqi');
    if (!btn) return;
    if (!ctx.culqiConfigured || !ctx.culqiPublicKey) return;
    if (typeof window.CulqiCheckout === 'undefined') {
      let tries = 0;
      const it = setInterval(() => {
        tries++;
        if (typeof window.CulqiCheckout !== 'undefined') { clearInterval(it); bindCulqi(); }
        else if (tries > 16) { clearInterval(it); }
      }, 250);
      return;
    }

    const orderRef = ctx.idPedido > 0 ? String(ctx.idPedido) : 'checkout-' + Date.now();
    const montoCobro = Number(ctx.totalRestante != null ? ctx.totalRestante : ctx.total);
    const settings = {
      title: 'Pedido Delivery',
      currency: 'PEN',
      description: ctx.titulo || 'Pedido delivery',
      order: orderRef,
      amount: Math.round(montoCobro * 100),
    };
    const options = {
      lang: 'auto',
      installments: false,
      paymentMethods: { tarjeta: true, yape: false, bancaMovil: false, agente: false, billetera: false, cuotealo: false },
      style: {
        logo: '',
        bannerColor: '#2563eb',
        buttonBackground: '#2563eb',
        menuColor: '',
        linksColor: '#2563eb',
        priceColor: '#0f172a',
      },
    };

    const culqi = new window.CulqiCheckout(ctx.culqiPublicKey, { settings, client: { email: ctx.email || '' }, options });
    culqi.culqi = function () {
      if (culqi.token) {
        procesarTokenCulqi(culqi.token.id);
      } else if (culqi.error) {
        setMsg($('culqi-msg'), culqi.error.user_message || culqi.error.merchant_message || 'Pago no completado', 'error');
      }
    };

    btn.addEventListener('click', () => culqi.open());
  }

  async function procesarTokenCulqi(tokenId) {
    const aviso = $('culqi-msg');
    setMsg(aviso, 'Procesando pago...', 'warn');
    const fd = new FormData();
    fd.append('csrf_token', getCsrf());
    appendIdPedido(fd);
    fd.append('token_culqi', tokenId);
    fd.append('email', ctx.email || '');
    if (ctx.creditoAplicado > 0 && !ctx.creditoCubreTotal) {
      fd.append('usar_credito', '1');
    }
    try {
      const r = await fetch('models/pedido_pago_culqi.php', { method: 'POST', body: fd });
      const j = await r.json();
      if (!j.ok) {
        setMsg(aviso, j.mensaje || 'Pago rechazado.', 'error');
        if (j.id_pedido) ctx.idPedido = j.id_pedido;
        return;
      }
      setMsg(aviso, '¡Pago aprobado! Redirigiendo...', 'ok');
      redirectSeguimiento(j.id_pedido, j.codigo_seguimiento, j.redirect_url);
    } catch (e) {
      console.error(e);
      setMsg(aviso, 'Error de conexión.', 'error');
    }
  }

  function bindMercadoPago() {
    const btn = $('btn-pago-mp');
    if (!btn || !ctx.mpConfigured) return;

    btn.addEventListener('click', async () => {
      const aviso = $('mp-msg');
      const orig = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparando pago...';
      setMsg(aviso, 'Creando preferencia en Mercado Pago…', 'warn');

      const fd = new FormData();
      fd.append('csrf_token', getCsrf());
      appendIdPedido(fd);
      fd.append('email', ctx.email || '');
      if (ctx.creditoAplicado > 0 && !ctx.creditoCubreTotal) {
        fd.append('usar_credito', '1');
      }

      try {
        const r = await fetch('models/pedido_pago_mercadopago.php', { method: 'POST', body: fd });
        const j = await r.json();
        if (!j.ok) {
          setMsg(aviso, j.mensaje || 'No se pudo iniciar Mercado Pago.', 'error');
          if (j.id_pedido) ctx.idPedido = j.id_pedido;
          btn.disabled = false;
          btn.innerHTML = orig;
          return;
        }
        if (j.ya_pagado) {
          setMsg(aviso, j.mensaje || 'Pedido ya pagado.', 'ok');
          redirectSeguimiento(j.id_pedido, j.codigo_seguimiento, j.redirect_url);
          return;
        }
        if (j.id_pedido) ctx.idPedido = j.id_pedido;
        if (!j.init_point) {
          setMsg(aviso, 'Respuesta sin URL de pago.', 'error');
          btn.disabled = false;
          btn.innerHTML = orig;
          return;
        }
        setMsg(aviso, 'Redirigiendo a Mercado Pago…', 'ok');
        window.location.href = j.init_point;
      } catch (e) {
        console.error(e);
        setMsg(aviso, 'Error de conexión.', 'error');
        btn.disabled = false;
        btn.innerHTML = orig;
      }
    });
  }

  async function confirmarPagoCredito() {
    const btn = $('btn-pago-credito');
    const aviso = $('credito-msg');
    if (!btn) return;
    if (!confirm('¿Confirmar pedido pagando S/ ' + Number(ctx.total).toFixed(2) + ' con tu monedero?')) return;
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
    const fd = new FormData();
    fd.append('csrf_token', getCsrf());
    appendIdPedido(fd);
    try {
      const r = await fetch('models/pedido_pago_credito.php', { method: 'POST', body: fd });
      const j = await r.json();
      if (!j.ok) {
        setMsg(aviso, j.mensaje || 'No se pudo confirmar.', 'error');
        btn.disabled = false;
        btn.innerHTML = orig;
        return;
      }
      setMsg(aviso, j.mensaje || 'Pedido confirmado.', 'ok');
      if (typeof window.refreshCreditoHeader === 'function') window.refreshCreditoHeader();
      redirectSeguimiento(j.id_pedido, j.codigo_seguimiento, j.redirect_url);
    } catch (e) {
      console.error(e);
      setMsg(aviso, 'Error de conexión.', 'error');
      btn.disabled = false;
      btn.innerHTML = orig;
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.pago-tab').forEach((b) => {
      b.addEventListener('click', () => switchTab(b.dataset.tab));
    });
    bindVoucherForms();
    bindCulqi();
    bindMercadoPago();
    const btnCred = $('btn-pago-credito');
    if (btnCred) btnCred.addEventListener('click', confirmarPagoCredito);

    if (ctx.mpFlash === 'failure') {
      setMsg($('mp-msg'), 'El pago con Mercado Pago no se completó. Puedes intentarlo de nuevo.', 'error');
      switchTab('mercadopago');
    } else if (ctx.mpFlash === 'pending') {
      setMsg($('mp-msg'), 'El pago quedó pendiente. Si ya pagaste, el pedido se actualizará al confirmar Mercado Pago.', 'warn');
      switchTab('mercadopago');
    } else if (ctx.mpFlash === 'error') {
      setMsg($('mp-msg'), 'Hubo un problema al confirmar el pago. Revisa el seguimiento o intenta de nuevo.', 'error');
      switchTab('mercadopago');
    }
  });
})();
