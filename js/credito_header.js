(function () {
  'use strict';

  function fmtSaldo(n) {
    return Number(n || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function paintSaldo(saldo) {
    const txt = 'S/ ' + fmtSaldo(saldo);
    document.querySelectorAll('[data-credito-saldo]').forEach((el) => {
      if ((el.textContent || '').trim() === txt) return;
      el.textContent = txt;
    });
  }

  async function refreshCreditoHeader() {
    if (!window.userIsLoggedIn) return;
    try {
      const r = await fetch('/models/credito_saldo.php', { credentials: 'same-origin' });
      const j = await r.json();
      if (j.ok) paintSaldo(j.saldo);
    } catch (e) {
      console.warn('credito_header', e);
    }
  }

  window.refreshCreditoHeader = refreshCreditoHeader;

  document.addEventListener('DOMContentLoaded', () => {
    const needsFetch = Array.from(document.querySelectorAll('[data-credito-saldo]'))
      .some((el) => !(el.textContent || '').trim());
    if (needsFetch) refreshCreditoHeader();
  });
})();
