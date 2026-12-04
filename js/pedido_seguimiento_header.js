(function () {
  'use strict';

  const modal = document.getElementById('modal-seguimiento-pedido');
  if (!modal) return;

  const btnGuest = document.getElementById('btn-seguimiento-pedido');
  const btnLogged = document.getElementById('btn-seguimiento-pedido-logged');
  const btnBar = document.getElementById('btn-seguimiento-pedido-bar');
  const btnClose = document.getElementById('modal-seguimiento-close');
  const vistaInvitado = document.getElementById('seguimiento-vista-invitado');
  const vistaLogueado = document.getElementById('seguimiento-vista-logueado');
  const formBuscar = document.getElementById('form-seguimiento-buscar');
  const inputId = document.getElementById('seguimiento-id-pedido');
  const inputCodigo = document.getElementById('seguimiento-codigo');
  const errorEl = document.getElementById('seguimiento-buscar-error');
  const listaLoading = document.getElementById('seguimiento-lista-loading');
  const listaVacia = document.getElementById('seguimiento-lista-vacia');
  const listaPedidos = document.getElementById('seguimiento-lista-pedidos');

  const isLoggedIn = !!window.userIsLoggedIn;

  const API_LISTAR_ACTIVOS = '/models/pedido_seguimiento_listar_activos.php';
  const API_BUSCAR = '/models/pedido_seguimiento_buscar.php';

  function urlSeguimientoPedido(idPedido, codigo) {
    let url = '/pedido_seguimiento.php?id=' + encodeURIComponent(String(idPedido));
    const c = String(codigo || '').trim().toUpperCase();
    if (c) url += '&codigo=' + encodeURIComponent(c);
    return url;
  }

  function openModal() {
    modal.style.display = 'flex';
    document.body.classList.add('drawer-open');

    if (vistaInvitado) vistaInvitado.hidden = isLoggedIn;
    if (vistaLogueado) vistaLogueado.hidden = !isLoggedIn;

    if (errorEl) {
      errorEl.hidden = true;
      errorEl.textContent = '';
    }

    if (isLoggedIn) {
      cargarPedidosActivos();
    } else if (inputId) {
      inputId.focus();
    }
  }

  function closeModal() {
    modal.style.display = 'none';
    document.body.classList.remove('drawer-open');
  }

  function fmtMoney(n) {
    return Number(n || 0).toLocaleString('es-PE', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  }

  function fmtFecha(f) {
    if (!f) return '—';
    const d = new Date(String(f).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return f;
    return d.toLocaleString('es-PE', { dateStyle: 'short', timeStyle: 'short' });
  }

  function labelEstado(estado) {
    const map = {
      pendiente: 'Pendiente',
      pendiente_pago: 'Pendiente de pago',
      confirmado: 'Confirmado',
      pagado: 'Pagado',
      aceptado_asociado: 'En preparación',
      por_recoger: 'Listo para recoger',
      recogido: 'Recogido',
      en_camino: 'En camino',
    };
    return map[estado] || estado || '—';
  }

  async function cargarPedidosActivos() {
    if (!listaLoading || !listaVacia || !listaPedidos) return;

    listaLoading.hidden = false;
    listaVacia.hidden = true;
    listaPedidos.innerHTML = '';

    try {
      const res = await fetch(API_LISTAR_ACTIVOS, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      const data = await res.json();

      listaLoading.hidden = true;

      if (!data.ok || !Array.isArray(data.pedidos) || data.pedidos.length === 0) {
        listaVacia.hidden = false;
        return;
      }

      listaPedidos.innerHTML = data.pedidos
        .map(function (p) {
          const id = Number(p.id_pedido);
          const codigo = String(p.codigo_seguimiento || '');
          return (
            '<li class="seguimiento-lista-item">' +
            '<div class="seguimiento-lista-item-main">' +
            '<strong>Pedido #' + id + '</strong>' +
            (codigo ? ' · <span class="seguimiento-lista-codigo">' + codigo + '</span>' : '') +
            '<div class="seguimiento-lista-meta">' +
            labelEstado(p.estado) +
            ' · S/ ' + fmtMoney(p.total) +
            '<br><span class="seguimiento-lista-fecha">' + fmtFecha(p.fecha_pedido) + '</span>' +
            '</div></div>' +
            '<a href="' + urlSeguimientoPedido(id, codigo) + '" class="btn btn-sm seguimiento-lista-btn">Ver seguimiento</a>' +
            '</li>'
          );
        })
        .join('');
    } catch (e) {
      listaLoading.hidden = true;
      listaVacia.hidden = false;
      listaVacia.textContent = 'No se pudo cargar tus pedidos. Intenta de nuevo.';
    }
  }

  async function buscarPedido(ev) {
    ev.preventDefault();
    if (!inputId || !inputCodigo || !errorEl) return;

    const idPedido = parseInt(String(inputId.value), 10);
    const codigo = String(inputCodigo.value || '')
      .trim()
      .toUpperCase()
      .replace(/[^A-Z0-9]/g, '');

    inputCodigo.value = codigo;
    errorEl.hidden = true;
    errorEl.textContent = '';

    if (!idPedido || idPedido <= 0 || codigo.length !== 6) {
      errorEl.textContent = 'Ingresa un número de pedido y un código válido de 6 caracteres.';
      errorEl.hidden = false;
      return;
    }

    const fd = new FormData();
    fd.append('id_pedido', String(idPedido));
    fd.append('codigo', codigo);

    try {
      const res = await fetch(API_BUSCAR, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      const data = await res.json();

      if (data.ok && data.redirect) {
        const redirect = String(data.redirect).startsWith('/')
          ? data.redirect
          : '/' + String(data.redirect).replace(/^\/+/, '');
        window.location.href = redirect;
        return;
      }

      errorEl.textContent = data.mensaje || 'Pedido no encontrado.';
      errorEl.hidden = false;
    } catch (e) {
      errorEl.textContent = 'Pedido no encontrado.';
      errorEl.hidden = false;
    }
  }

  [btnGuest, btnLogged, btnBar].forEach(function (btn) {
    if (btn) btn.addEventListener('click', openModal);
  });

  if (btnClose) btnClose.addEventListener('click', closeModal);

  modal.addEventListener('click', function (ev) {
    if (ev.target === modal) closeModal();
  });

  if (formBuscar) formBuscar.addEventListener('submit', buscarPedido);

  if (inputCodigo) {
    inputCodigo.addEventListener('input', function () {
      inputCodigo.value = inputCodigo.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
    });
  }

  if (new URLSearchParams(window.location.search).get('seguimiento') === '1') {
    openModal();
    if (window.history && window.history.replaceState) {
      const u = new URL(window.location.href);
      u.searchParams.delete('seguimiento');
      window.history.replaceState({}, '', u.pathname + u.search + u.hash);
    }
  }
})();
