(function () {
  'use strict';

  var cards = document.querySelectorAll('.afiliate-plan-card');
  var billingPeriod = 'mensual';
  var billingTabs = document.querySelectorAll('.afiliate-billing-tabs__btn');

  function normalizePeriod(period) {
    period = String(period || '').toLowerCase();
    if (period === 'anual') return 'anual';
    if (period === 'trimestral') return 'trimestral';
    return 'mensual';
  }

  function formatMoney(value) {
    var n = Number(value);
    if (!isFinite(n)) n = 0;
    return n.toFixed(2);
  }

  function periodMeta(period) {
    period = normalizePeriod(period);
    if (period === 'anual') {
      return { attr: 'data-precio-anual', label: 'por año', unavailable: 'en plan anual' };
    }
    if (period === 'trimestral') {
      return { attr: 'data-precio-trimestral', label: 'por trimestre', unavailable: 'en plan trimestral' };
    }
    return { attr: 'data-precio-mensual', label: 'por mes', unavailable: 'en plan mensual' };
  }

  function periodAvailable(card, period) {
    var mensual = Number(card.getAttribute('data-precio-mensual') || 0);
    var trimestral = Number(card.getAttribute('data-precio-trimestral') || 0);
    var anual = Number(card.getAttribute('data-precio-anual') || 0);
    if (mensual <= 0 && trimestral <= 0 && anual <= 0) return true;
    var meta = periodMeta(period);
    return Number(card.getAttribute(meta.attr) || 0) > 0;
  }

  function renderCardPrice(card, period) {
    var priceEl = card.querySelector('[data-plan-price]');
    if (!priceEl) return;
    var mensual = Number(card.getAttribute('data-precio-mensual') || 0);
    var trimestral = Number(card.getAttribute('data-precio-trimestral') || 0);
    var anual = Number(card.getAttribute('data-precio-anual') || 0);
    var meta = periodMeta(period);
    var amount = Number(card.getAttribute(meta.attr) || 0);

    priceEl.classList.remove('is-unavailable');

    if (mensual <= 0 && trimestral <= 0 && anual <= 0) {
      priceEl.textContent = 'Gratis';
      return;
    }
    if (amount > 0) {
      priceEl.innerHTML = 'S/ ' + formatMoney(amount) + '<small>' + meta.label + '</small>';
      return;
    }
    priceEl.classList.add('is-unavailable');
    priceEl.innerHTML = 'No disponible<small>' + meta.unavailable + '</small>';
  }

  function urlEditarNuevo(idPlan, period) {
    var base = window.AFILIATE_EDITAR_NUEVO_URL || '/cuenta/editar_directorio';
    return base + (base.indexOf('?') >= 0 ? '&' : '?') + 'nuevo=1'
      + '&id_plan=' + encodeURIComponent(String(idPlan || 0))
      + '&periodo=' + encodeURIComponent(normalizePeriod(period));
  }

  function syncCta(card, period) {
    var cta = card.querySelector('.afiliate-plan-cta');
    if (!cta) return;
    var idPlan = Number(cta.getAttribute('data-plan-id') || card.getAttribute('data-plan-id') || 0);
    var available = periodAvailable(card, period);
    var destino = urlEditarNuevo(idPlan, period);
    var href = window.AFILIATE_USUARIO_LOGUEADO
      ? destino
      : ('/login?redir=' + encodeURIComponent(destino));

    cta.classList.toggle('is-disabled', !available);
    cta.setAttribute('aria-disabled', available ? 'false' : 'true');
    if (available) {
      cta.setAttribute('href', href);
      cta.removeAttribute('tabindex');
    } else {
      cta.setAttribute('href', '#');
      cta.setAttribute('tabindex', '-1');
    }
  }

  function setBillingPeriod(period) {
    billingPeriod = normalizePeriod(period);
    billingTabs.forEach(function (btn) {
      var active = btn.getAttribute('data-billing') === billingPeriod;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    cards.forEach(function (card) {
      renderCardPrice(card, billingPeriod);
      syncCta(card, billingPeriod);
    });
  }

  billingTabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setBillingPeriod(btn.getAttribute('data-billing') || 'mensual');
    });
  });

  cards.forEach(function (card) {
    var cta = card.querySelector('.afiliate-plan-cta');
    if (!cta) return;
    cta.addEventListener('click', function (e) {
      if (cta.classList.contains('is-disabled') || cta.getAttribute('aria-disabled') === 'true') {
        e.preventDefault();
      }
    });
  });

  setBillingPeriod('mensual');
})();
