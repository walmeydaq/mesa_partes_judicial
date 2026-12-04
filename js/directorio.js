(function () {
  'use strict';

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function whatsappDigits(raw) {
    var d = String(raw || '').replace(/\D/g, '');
    if (!d) return '';
    if (d.length === 9) return '51' + d;
    if (d.indexOf('51') === 0 && d.length >= 11) return d;
    return d;
  }

  function whatsappConsultMessage(nombre) {
    var n = String(nombre || '').trim();
    if (!n) return 'Hola, vi su ficha en el directorio y deseo consultar.';
    return 'Hola, vi su ficha en el directorio y deseo consultar con ' + n + '.';
  }

  function whatsappConsultUrl(raw, nombre) {
    var phone = whatsappDigits(raw);
    if (!phone) return '';
    return 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(phone)
      + '&text=' + encodeURIComponent(whatsappConsultMessage(nombre));
  }

  function parseDirectorioPathSlug() {
    var match = String(window.location.pathname || '').match(/\/directorio\/([a-z0-9-]+)\/?$/i);
    return match ? decodeURIComponent(match[1]) : '';
  }

  function getDirectorioListParams() {
    var params = new URLSearchParams(window.location.search);
    var init = window.DIRECTORIO_INIT || {};
    var slug = params.get('rubro_slug') || parseDirectorioPathSlug() || init.rubro_slug || '';
    if (slug) params.set('rubro_slug', slug);
    if (!params.get('rubro') && init.rubro_id) {
      params.set('rubro', String(init.rubro_id));
    }
    return params;
  }

  var DIRECTORIO_PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [15, 25, 50, 100];
  var directorioListPerPage = DIRECTORIO_PER_PAGE_OPTIONS[0] || 15;

  function initDirectorioPerPageFromUrl() {
    var perFromUrl = parseInt(new URLSearchParams(window.location.search).get('per_page') || '0', 10);
    if (perFromUrl && DIRECTORIO_PER_PAGE_OPTIONS.indexOf(perFromUrl) !== -1) {
      directorioListPerPage = perFromUrl;
    }
  }

  function syncDirectorioListUrl(page) {
    var params = getDirectorioListParams();
    if (page > 1) params.set('page', String(page));
    else params.delete('page');
    if (directorioListPerPage && directorioListPerPage !== (DIRECTORIO_PER_PAGE_OPTIONS[0] || 15)) {
      params.set('per_page', String(directorioListPerPage));
    } else {
      params.delete('per_page');
    }
    window.history.replaceState({}, '', buildDirectorioListUrl(params));
  }

  function buildDirectorioListUrl(params) {
    var qsParams = new URLSearchParams(params.toString());
    var slug = qsParams.get('rubro_slug') || parseDirectorioPathSlug() || (window.DIRECTORIO_INIT && window.DIRECTORIO_INIT.rubro_slug) || '';
    qsParams.delete('rubro_slug');
    var qs = qsParams.toString();
    if (slug) {
      return '/directorio/' + encodeURIComponent(slug) + (qs ? '?' + qs : '');
    }
    return '/directorio/' + (qs ? '?' + qs : '');
  }

  function formatVisitasLabel(count) {
    var n = Number(count) || 0;
    return n + ' visita' + (n === 1 ? '' : 's');
  }

  function formatVisitasHeroLabel(count) {
    var n = Number(count) || 0;
    return 'Visitado : ' + n + (n === 1 ? ' vez' : ' veces');
  }

  function renderCardVisitsHtml(item) {
    var id = esc(item.id_afiliado);
    var label = esc(item.visitas_texto || formatVisitasLabel(item.visitas));
    return '<span class="dir-card__visits" data-id-afiliado="' + id + '">' +
      '<i class="fa-regular fa-eye" aria-hidden="true"></i> ' +
      '<span class="dir-card__visits-count">' + label + '</span></span>';
  }

  var VISITA_AFILIADO_INTERVALO_MS = 5 * 60 * 1000;

  function visitaAfiliadoStorageKey(idAfiliado) {
    return 'afiliado_visita_' + idAfiliado;
  }

  function visitaAfiliadoRegistradaReciente(idAfiliado) {
    try {
      var raw = sessionStorage.getItem(visitaAfiliadoStorageKey(idAfiliado));
      if (!raw) return false;
      var ts = Number(raw);
      return Number.isFinite(ts) && Date.now() - ts < VISITA_AFILIADO_INTERVALO_MS;
    } catch (e) {
      return false;
    }
  }

  function visitaAfiliadoMarcarRegistrada(idAfiliado) {
    try {
      sessionStorage.setItem(visitaAfiliadoStorageKey(idAfiliado), String(Date.now()));
    } catch (e) {
      /* ignore */
    }
  }

  function actualizarContadorVisitasAfiliado(idAfiliado, visitas) {
    document.querySelectorAll('.dir-card__visits[data-id-afiliado="' + idAfiliado + '"] .dir-card__visits-count').forEach(function (el) {
      el.textContent = formatVisitasLabel(visitas);
    });
    var detailEl = document.getElementById('afiliado-detail-views');
    if (detailEl) {
      detailEl.innerHTML = '<i class="fa-regular fa-eye" aria-hidden="true"></i> ' + formatVisitasHeroLabel(visitas);
    }
  }

  function registrarVisitaAfiliado(idAfiliado) {
    var id = Number(idAfiliado);
    if (!id) return Promise.resolve();
    if (visitaAfiliadoRegistradaReciente(id)) return Promise.resolve();

    var fd = new FormData();
    fd.append('id_afiliado', String(id));
    fd.append('csrf_token', window.CSRF_TOKEN || '');

    return fetch('/models/directorio_visita_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json.ok || typeof json.visitas === 'undefined') return;
        visitaAfiliadoMarcarRegistrada(id);
        actualizarContadorVisitasAfiliado(id, json.visitas);
      })
      .catch(function () { /* ignore */ });
  }

  function renderCardRatingStars(promedio) {
    var starsHtml = '';
    var score = promedio !== null && promedio !== undefined && promedio !== ''
      ? Math.max(0, Math.min(5, parseFloat(promedio) || 0))
      : null;

    if (score === null || Number.isNaN(score)) {
      for (var e = 0; e < 5; e++) {
        starsHtml += '<i class="fa-regular fa-star dir-card__star dir-card__star--empty" aria-hidden="true"></i>';
      }
      return '<div class="dir-card__rating dir-card__rating--empty" aria-label="Sin calificación">' +
        '<span class="dir-card__rating-stars">' + starsHtml + '</span>' +
        '<span class="dir-card__rating-label">Sin calificación</span></div>';
    }

    score = Math.round(score * 10) / 10;
    var full = Math.floor(score);
    var dec = score - full;
    var half = (dec >= 0.25 && dec < 0.75) ? 1 : 0;
    if (dec >= 0.75) {
      full += 1;
      half = 0;
    }
    var empty = Math.max(0, 5 - full - half);
    var i;

    for (i = 0; i < full; i++) {
      starsHtml += '<i class="fa-solid fa-star dir-card__star dir-card__star--full" aria-hidden="true"></i>';
    }
    if (half) {
      starsHtml += '<i class="fa-solid fa-star-half-stroke dir-card__star dir-card__star--half" aria-hidden="true"></i>';
    }
    for (i = 0; i < empty; i++) {
      starsHtml += '<i class="fa-regular fa-star dir-card__star dir-card__star--empty" aria-hidden="true"></i>';
    }

    var label = score.toFixed(1);
    return '<div class="dir-card__rating" aria-label="' + esc(label + ' de 5 estrellas') + '">' +
      '<span class="dir-card__rating-stars">' + starsHtml + '</span>' +
      '<span class="dir-card__rating-label">' + esc(label) + '</span></div>';
  }

  function renderCardHtml(item) {
    return item.card_html || renderCard(item);
  }

  function renderCardSocialHtml(item) {
    var redes = Array.isArray(item.redes_sociales) ? item.redes_sociales : [];
    if (!redes.length) return '';
    var links = redes.map(function (red) {
      var iconClass = red.brand !== false ? 'fa-brands ' + esc(red.icon) : 'fa-solid ' + esc(red.icon);
      return '<a href="' + esc(red.url) + '" target="_blank" rel="noopener noreferrer" aria-label="' + esc(red.label) + '">' +
        '<i class="' + iconClass + '" aria-hidden="true"></i></a>';
    }).join('');
    return '<span class="dir-card__social">' + links + '</span>';
  }

  function renderCard(item) {
    var mostrarHorario = !!(item.plan_features && item.plan_features.horarios);
    var abierto = mostrarHorario && item.abierto;
    var estadoClass = abierto ? 'dir-card__status--open' : 'dir-card__status--closed';
    var estadoHtml = mostrarHorario && item.estado_texto
      ? '<span class="' + estadoClass + '">' + esc(item.estado_texto) + '</span>'
      : '';
    var favClass = item.es_favorito ? ' active' : '';
    var wa = item.whatsapp ? String(item.whatsapp).replace(/\D/g, '') : '';
    var favCount = parseInt(item.favoritos_count, 10) || 0;
    var rubroIcon = item.rubro_icono || 'fa-store';
    var esRecomendado = !!item.recomendado;
    var esInternet = !!item.es_busqueda_internet;
    var urlFuente = String(item.url_fuente || '').trim();
    var sinPerfil = !!item.sin_perfil_publico || !item.url;
    var mediaInner = esInternet
      ? '<span class="dir-card__media-static dir-card__media-icon" aria-hidden="true"><i class="fa-solid fa-globe"></i></span>'
      : (sinPerfil
        ? '<span class="dir-card__media-static"><img src="' + esc(item.logotipo) + '" alt="' + esc(item.nombre_comercial) + '" loading="lazy"></span>'
        : '<a href="' + esc(item.url) + '"><img src="' + esc(item.logotipo) + '" alt="' + esc(item.nombre_comercial) + '" loading="lazy"></a>');
    var titleInner = sinPerfil
      ? '<span>' + esc(item.nombre_comercial) + '</span>'
      : '<a href="' + esc(item.url) + '">' + esc(item.nombre_comercial) + '</a>';
    var contactInline = '';
    if (sinPerfil && item.correo) {
      contactInline = '<p class="dir-card__contact-inline">' +
        '<span><i class="fa-solid fa-envelope"></i> ' + esc(item.correo) + '</span></p>';
    }
    var footerActions = renderCardSocialHtml(item);
    if (wa) {
      var waUrl = whatsappConsultUrl(item.whatsapp, item.nombre_comercial);
      if (waUrl) {
        footerActions += '<a href="' + esc(waUrl) + '" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>';
      }
    }
    if (item.celular) {
      footerActions += '<a href="tel:' + esc(String(item.celular).replace(/\s/g, '')) + '" aria-label="Celular"><i class="fa-solid fa-mobile-screen-button"></i></a>';
    }
    if (!sinPerfil && cardTieneMapa(item)) {
      footerActions += '<a href="' + esc(item.url) + '#afiliado-map" aria-label="Ubicación"><i class="fa-solid fa-location-dot"></i></a>';
    }
    if (!sinPerfil) {
      footerActions += '<a href="' + esc(item.url) + '" aria-label="Ver detalle"><i class="fa-solid fa-arrow-right"></i></a>';
    }
    return (
      '<article class="dir-card' + (item.verificado ? ' dir-card--verified' : '') + (sinPerfil ? ' dir-card--no-profile' : '') + (esInternet ? ' dir-card--internet' : '') + '" data-id-afiliado="' + esc(item.id_afiliado) + '">' +
        '<div class="dir-card__media">' +
          (esRecomendado ? '<span class="dir-card__recomendado">Recomendado</span>' : '') +
          (esInternet ? '<span class="dir-card__internet">Buscado en Internet con IA</span>' : '') +
          mediaInner +
          (item.rubro ? '<span class="dir-card__rubro dir-card__rubro--media"><i class="fa-solid ' + esc(rubroIcon) + '"></i> ' + esc(item.rubro) + '</span>' : '') +
          '<button type="button" class="dir-card__fav dir-card__fav--media dir-fav-btn' + favClass + '" data-id-afiliado="' + esc(item.id_afiliado) + '" aria-label="Favorito">' +
            '<i class="fa-regular fa-heart"></i>' +
            (favCount > 0 ? '<span class="dir-card__fav-count">' + favCount + '</span>' : '') +
          '</button>' +
        '</div>' +
        (item.verificado
          ? '<div class="dir-card__verified-slot"><span class="dir-card__verified" title="Verificado"><i class="fa-solid fa-shield-halved"></i></span></div>'
          : '') +
        '<div class="dir-card__body">' +
          '<div class="dir-card__title-row">' +
            '<h3 class="dir-card__title">' + titleInner + '</h3>' +
            '<div class="dir-card__title-actions dir-card__title-actions--list">' +
              (item.verificado
                ? '<span class="dir-card__verified dir-card__verified--inline" title="Verificado"><i class="fa-solid fa-shield-halved"></i></span>'
                : '') +
              '<button type="button" class="dir-card__fav dir-card__fav--inline dir-fav-btn' + favClass + '" data-id-afiliado="' + esc(item.id_afiliado) + '" aria-label="Favorito">' +
                '<i class="fa-regular fa-heart"></i>' +
                (favCount > 0 ? '<span class="dir-card__fav-count">' + favCount + '</span>' : '') +
              '</button>' +
            '</div>' +
          '</div>' +
          '<p class="dir-card__desc">' + esc(item.detalle || '') + '</p>' +
          (esInternet ? '<p class="dir-card__unconfirmed">Información sin confirmar</p>' : '') +
          (esInternet && urlFuente
            ? '<p class="dir-card__fuente-wrap"><a class="dir-card__fuente" href="' + esc(urlFuente) + '" target="_blank" rel="noopener noreferrer nofollow">Ver fuente</a></p>'
            : '') +
          contactInline +
          '<div class="dir-card__rating-row">' +
            ((item.plan_features && item.plan_features.comentarios)
              ? renderCardRatingStars(item.promedio_valoracion)
              : '') +
            (item.rubro
              ? '<span class="dir-card__rubro dir-card__rubro--inline"><i class="fa-solid ' + esc(rubroIcon) + '"></i> ' + esc(item.rubro) + '</span>'
              : '') +
          '</div>' +
        '</div>' +
        '<div class="dir-card__footer">' +
          estadoHtml +
          renderCardVisitsHtml(item) +
          '<div class="dir-card__actions">' + footerActions + '</div>' +
        '</div>' +
      '</article>'
    );
  }

  function syncAfiliadoFavoritosUi(idAfiliado, favorito, favoritosCount) {
    var id = String(idAfiliado);
    document.querySelectorAll('.dir-fav-btn[data-id-afiliado="' + id + '"]').forEach(function (b) {
      b.classList.toggle('active', !!favorito);
      b.setAttribute('aria-pressed', favorito ? 'true' : 'false');
    });

    if (typeof favoritosCount !== 'number') return;

    document.querySelectorAll('.afiliado-cover__love-count').forEach(function (el) {
      el.textContent = String(favoritosCount);
    });

    document.querySelectorAll('.dir-card[data-id-afiliado="' + id + '"]').forEach(function (card) {
      card.querySelectorAll('.dir-fav-btn').forEach(function (btn) {
        var countEl = btn.querySelector('.dir-card__fav-count');
        if (favoritosCount > 0) {
          if (!countEl) {
            countEl = document.createElement('span');
            countEl.className = 'dir-card__fav-count';
            btn.appendChild(countEl);
          }
          countEl.textContent = String(favoritosCount);
        } else if (countEl) {
          countEl.remove();
        }
      });
    });
  }

  function bindFavoritos(root) {
    var scope = root || document;
    scope.querySelectorAll('.dir-fav-btn').forEach(function (btn) {
      if (btn.dataset.boundFav) return;
      btn.dataset.boundFav = '1';
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        if (!window.userIsLoggedIn) {
          window.location.href = '/login?redir=' + encodeURIComponent(window.location.pathname + window.location.search);
          return;
        }
        var idAfiliado = btn.getAttribute('data-id-afiliado');
        var fd = new FormData();
        fd.append('id_afiliado', idAfiliado);
        fd.append('csrf_token', window.CSRF_TOKEN || '');
        fetch('/models/directorio_favorito.php', { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (!data.ok) return;
            var count = typeof data.favoritos_count === 'number'
              ? data.favoritos_count
              : null;
            if (count === null) {
              var countEl = document.querySelector('.afiliado-cover__love-count')
                || btn.querySelector('.dir-card__fav-count');
              var wasActive = btn.classList.contains('active');
              var c = countEl ? (parseInt(countEl.textContent, 10) || 0) : 0;
              if (data.favorito && !wasActive) count = c + 1;
              else if (!data.favorito && wasActive) count = Math.max(0, c - 1);
              else count = c;
            }
            syncAfiliadoFavoritosUi(idAfiliado, data.favorito, count);
          });
      });
    });
  }

  function bindAfiliadoQrButtons(root) {
    if (!root) return;
    root.querySelectorAll('[data-afiliado-qr]').forEach(function (btn) {
      if (btn.dataset.boundQr) return;
      btn.dataset.boundQr = '1';
      btn.addEventListener('click', function () {
        if (typeof window.openAfiliadoQr !== 'function') return;
        var slug = btn.getAttribute('data-slug') || '';
        var nombre = btn.getAttribute('data-nombre') || '';
        window.openAfiliadoQr({
          slug: slug,
          nombre: nombre,
          url: slug ? ('/' + slug.replace(/^\/+|\/+$/g, '') + '/') : ''
        });
      });
    });
  }

  function initAfiliadoCoverActions() {
    var page = document.querySelector('.afiliado-page');
    if (!page) return;
    bindFavoritos(page);
    bindAfiliadoQrButtons(page);

    page.querySelectorAll('[data-afiliado-action="comment"]').forEach(function (btn) {
      if (btn.dataset.boundComment) return;
      btn.dataset.boundComment = '1';
      btn.addEventListener('click', function () {
        var root = document.getElementById('afiliado-root');
        if (!root || !root.querySelector('.afiliado-tabs')) return;
        activateAfiliadoTab(root, 'comentarios');
        var panel = root.querySelector('#afiliado-tab-comentarios');
        var offset = getAfiliadoScrollOffset(root);
        if (panel) {
          var top = panel.getBoundingClientRect().top + window.scrollY - offset;
          window.scrollTo({ top: top, behavior: 'smooth' });
        }
        setTimeout(function () {
          var ta = root.querySelector('#afiliado-comentario');
          if (ta) ta.focus();
        }, 450);
      });
    });

    page.querySelectorAll('[data-afiliado-action="share"]').forEach(function (btn) {
      if (btn.dataset.boundShare) return;
      btn.dataset.boundShare = '1';
      btn.addEventListener('click', function () {
        var title = btn.getAttribute('data-share-title') || document.title;
        var url = window.location.href;
        if (navigator.share) {
          navigator.share({ title: title, url: url }).catch(function () {});
        } else if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(url).then(function () {
            alert('Enlace copiado al portapapeles');
          });
        } else {
          window.prompt('Copia este enlace:', url);
        }
      });
    });
  }

  function loadRubros() {
    var params = new URLSearchParams(window.location.search);
    var init = window.DIRECTORIO_INIT || {};
    var rubroSlugActive = params.get('rubro_slug') || parseDirectorioPathSlug() || init.rubro_slug || '';
    var grupoSlugActive = init.grupo_slug || '';

    fetch('/models/directorio_rubros_listar.php')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) return;
        var sel = document.getElementById('dir-search-rubro');
        var filterSel = document.getElementById('dir-filter-rubro');
        if (!sel && !filterSel) return;
        data.items.forEach(function (rub) {
          if (sel) {
            var opt = document.createElement('option');
            opt.value = rub.id_rubro;
            opt.textContent = rub.nombre;
            sel.appendChild(opt);
          }
          if (filterSel) {
            var optFilter = document.createElement('option');
            optFilter.value = rub.id_rubro;
            optFilter.textContent = rub.nombre;
            if (params.get('rubro') === String(rub.id_rubro) || (grupoSlugActive === '' && rubroSlugActive === rub.slug) || init.rubro_id === rub.id_rubro) {
              optFilter.selected = true;
            }
            filterSel.appendChild(optFilter);
          }
        });
        if (document.getElementById('directorio-results-title')) {
          updateDirectorioResultsTitle();
        }
      });

    var chips = document.getElementById('dir-rubros-chips');
    if (chips && !chips.dataset.ssr && !chips.querySelector('.dir-rubro-chip')) {
      fetch('/models/directorio_grupos_rubros_listar.php?portada=1', { cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!data.ok || !data.items) return;
          chips.innerHTML = '';
          data.items.forEach(function (gr) {
            var a = document.createElement('a');
            a.className = 'dir-rubro-chip';
            a.href = '/directorio/' + encodeURIComponent(gr.slug);
            a.innerHTML = '<i class="fa-solid ' + esc(gr.icono || 'fa-layer-group') + '"></i><span>' + esc(gr.nombre) + '</span>';
            chips.appendChild(a);
          });
        });
    }
  }

  function loadDistritos() {
    var params = new URLSearchParams(window.location.search);

    fetch('/models/directorio_distritos_listar.php')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) return;
        var sel = document.getElementById('dir-search-distrito');
        var filterSel = document.getElementById('dir-filter-distrito');
        if (!sel && !filterSel) return;
        data.items.forEach(function (d) {
          if (sel) {
            var opt = document.createElement('option');
            opt.value = d.id_distrito;
            opt.textContent = d.nombre;
            sel.appendChild(opt);
          }
          if (filterSel) {
            var optFilter = document.createElement('option');
            optFilter.value = d.id_distrito;
            optFilter.textContent = d.nombre;
            if (params.get('distrito') === String(d.id_distrito)) {
              optFilter.selected = true;
            }
            filterSel.appendChild(optFilter);
          }
        });
      });
  }

  function applyDirectorioFiltersFromUrl() {
    var params = new URLSearchParams(window.location.search);
    var ordenEl = document.getElementById('dir-filter-orden');
    var abiertoEl = document.getElementById('dir-filter-abierto');
    if (ordenEl && params.get('orden')) {
      var ordenVal = params.get('orden');
      if (ordenVal === 'destacados') ordenVal = 'plan';
      ordenEl.value = ordenVal;
    }
    if (abiertoEl && params.get('abierto') === '1') {
      abiertoEl.checked = true;
    }
  }

  function loadRecomendados() {
    var block = document.getElementById('home-block-recomendados');
    var container = document.getElementById('dir-recomendados');
    if (!block || !container) return;
    if (window.matchMedia && window.matchMedia('(max-width: 1024px)').matches) return;
    fetch('/models/directorio_listar.php?recomendado=1&per_page=12')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok || !data.items.length) {
          container.innerHTML = '<p class="home-portada-block__empty">Próximamente negocios recomendados.</p>';
          return;
        }
        container.innerHTML = data.items.map(renderCardHtml).join('');
        bindFavoritos(container);
        initCarousel(container);
      });
  }

  function initCarousel(el) {
    var prev = document.getElementById('dir-rec-prev');
    var next = document.getElementById('dir-rec-next');
    var useSlick = window.jQuery && jQuery.fn.slick && window.innerWidth > 768;
    var inPortada = el.closest('.home-portada-block--recomendados');

    if (useSlick && inPortada) {
      if (jQuery(el).hasClass('slick-initialized')) {
        jQuery(el).slick('unslick');
      }
      jQuery(el).slick({
        slidesToShow: 1,
        slidesToScroll: 1,
        infinite: true,
        adaptiveHeight: true,
        centerMode: false,
        variableWidth: false,
        autoplay: true,
        autoplaySpeed: 10000,
        pauseOnHover: true,
        pauseOnFocus: true,
        prevArrow: prev ? jQuery(prev) : undefined,
        nextArrow: next ? jQuery(next) : undefined,
        arrows: !!(prev && next),
      });
      return;
    }

    if (useSlick) {
      jQuery(el).slick({
        slidesToShow: 4,
        slidesToScroll: 1,
        infinite: false,
        prevArrow: prev ? jQuery(prev) : undefined,
        nextArrow: next ? jQuery(next) : undefined,
        responsive: [
          { breakpoint: 1200, settings: { slidesToShow: 3 } },
          { breakpoint: 992, settings: { slidesToShow: 2 } },
        ],
      });
      return;
    }

    if (!prev || !next) return;
    var step = inPortada ? Math.max(el.clientWidth, 1) : 300;
    var autoTimer = null;

    function updateNav() {
      if (!inPortada) {
        prev.disabled = el.scrollLeft <= 0;
        next.disabled = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4;
        return;
      }
      // Portada: bucle infinito — flechas siempre activas si hay más de una tarjeta
      var max = el.scrollWidth - el.clientWidth;
      var canLoop = max > 1;
      prev.disabled = !canLoop;
      next.disabled = !canLoop;
    }

    function advancePortadaCarousel() {
      if (!inPortada) return;
      var max = el.scrollWidth - el.clientWidth;
      if (max <= 1) return;
      if (el.scrollLeft >= max - 2) {
        el.scrollTo({ left: 0, behavior: 'smooth' });
      } else {
        el.scrollBy({ left: step, behavior: 'smooth' });
      }
      updateNav();
    }

    function startAutoplay() {
      if (!inPortada) return;
      if (autoTimer) window.clearInterval(autoTimer);
      autoTimer = window.setInterval(advancePortadaCarousel, 10000);
    }

    function stopAutoplay() {
      if (autoTimer) {
        window.clearInterval(autoTimer);
        autoTimer = null;
      }
    }

    prev.addEventListener('click', function () {
      if (inPortada) {
        var max = el.scrollWidth - el.clientWidth;
        if (el.scrollLeft <= 2) {
          el.scrollTo({ left: Math.max(0, max), behavior: 'smooth' });
        } else {
          el.scrollBy({ left: -step, behavior: 'smooth' });
        }
        startAutoplay();
        return;
      }
      el.scrollBy({ left: -step, behavior: 'smooth' });
    });
    next.addEventListener('click', function () {
      if (inPortada) {
        var max = el.scrollWidth - el.clientWidth;
        if (el.scrollLeft >= max - 2) {
          el.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
          el.scrollBy({ left: step, behavior: 'smooth' });
        }
        startAutoplay();
        return;
      }
      el.scrollBy({ left: step, behavior: 'smooth' });
    });
    el.addEventListener('scroll', updateNav);
    if (inPortada) {
      el.addEventListener('mouseenter', stopAutoplay);
      el.addEventListener('mouseleave', startAutoplay);
      el.addEventListener('focusin', stopAutoplay);
      el.addEventListener('focusout', startAutoplay);
      startAutoplay();
    }
    updateNav();
  }

  function loadDirectorioList() {
    var grid = document.getElementById('directorio-grid');
    if (!grid) return;

    var params = getDirectorioListParams();
    params.set('page', params.get('page') || '1');
    params.set('per_page', String(directorioListPerPage));
    fetch('/models/directorio_listar.php?' + params.toString())
      .then(function (r) { return r.json(); })
      .then(handleListResponse);

    function handleListResponse(data) {
      if (!data.ok) return;
      grid.innerHTML = data.items.length
        ? data.items.map(renderCardHtml).join('')
        : (typeof buildSectionEmptyBlock === 'function'
          ? buildSectionEmptyBlock('No se encontraron afiliados.', 'fa-solid fa-store')
          : '<div class="section-empty-block" role="status"><i class="fa-solid fa-store section-empty-block__icon" aria-hidden="true"></i><p class="section-empty-block__text">No se encontraron afiliados.</p></div>');
      bindFavoritos(grid);
      renderPagination(data);
      updateDirectorioResultsTitle(data);
      renderDirectorioMapMarkers(data.map_items || data.items);
      bindDirectorioCardMapHover(grid);
      syncDirectorioListUrl(Number(data.page || params.get('page') || 1));
    }
  }

  function renderPagination(data) {
    var pag = document.getElementById('pagination-container') || document.getElementById('directorio-pagination');
    if (!pag) return;
    var meta = data.pagination || {
      page: data.page || 1,
      per_page: data.per_page || directorioListPerPage,
      total_pages: data.total_pages || 1,
      total_items: data.total || 0,
    };
    if (!(Number(meta.total_items) > 0) || typeof window.AdminPagination === 'undefined') {
      pag.innerHTML = '';
      return;
    }
    if (typeof window.AdminPagination.renderFromResponse === 'function') {
      var rendered = window.AdminPagination.renderFromResponse(pag, meta, {
        fallbackPerPage: directorioListPerPage,
        onPageChange: function (p) {
          syncDirectorioListUrl(p);
          loadDirectorioList();
          var results = document.querySelector('.directorio-results');
          if (results) results.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        onPerPageChange: function (n) {
          directorioListPerPage = n;
          syncDirectorioListUrl(1);
          loadDirectorioList();
        },
      });
      if (rendered) {
        directorioListPerPage = rendered.perPage;
      }
      return;
    }
    window.AdminPagination.render(pag, {
      currentPage: Number(meta.page || 1),
      totalPages: Number(meta.total_pages || 1),
      totalItems: Number(meta.total_items || 0),
      perPage: Number(meta.per_page || directorioListPerPage),
      allowedPerPage: DIRECTORIO_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        syncDirectorioListUrl(p);
        loadDirectorioList();
      },
      onPerPageChange: function (n) {
        directorioListPerPage = n;
        syncDirectorioListUrl(1);
        loadDirectorioList();
      },
    });
  }

  function initFiltersToggle() {
    var extraToggle = document.getElementById('directorio-filters-toggle');
    var extraPanel = document.getElementById('directorio-filters-panel');
    if (extraToggle && extraPanel) {
      extraToggle.addEventListener('click', function () {
        var open = extraPanel.hasAttribute('hidden');
        if (open) extraPanel.removeAttribute('hidden'); else extraPanel.setAttribute('hidden', '');
        extraToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    var collapseBtn = document.getElementById('directorio-filters-collapse');
    var searchForm = document.getElementById('directorio-search-form');
    if (!collapseBtn || !searchForm) return;

    function setFiltersOpen(open) {
      if (open) {
        searchForm.removeAttribute('hidden');
      } else {
        searchForm.setAttribute('hidden', '');
      }
      collapseBtn.classList.toggle('is-active', open);
      collapseBtn.setAttribute('aria-pressed', open ? 'true' : 'false');
      collapseBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      collapseBtn.title = open ? 'Ocultar filtros' : 'Mostrar filtros';
      try {
        sessionStorage.setItem('directorio_filters_open', open ? '1' : '0');
      } catch (e) { /* ignore */ }
    }

    var savedOpen = false;
    try {
      var raw = sessionStorage.getItem('directorio_filters_open');
      if (raw === '0') savedOpen = false;
      if (raw === '1') savedOpen = true;
    } catch (e) { /* ignore */ }
    setFiltersOpen(savedOpen);

    collapseBtn.addEventListener('click', function () {
      setFiltersOpen(searchForm.hasAttribute('hidden'));
    });
  }

  function hasAfiliadoCoords(a) {
    if (!a) return false;
    var lat = parseFloat(a.latitud);
    var lng = parseFloat(a.longitud);
    return Number.isFinite(lat) && Number.isFinite(lng) && lat !== 0 && lng !== 0;
  }

  function cardTieneMapa(item) {
    if (!item) return false;
    if (item.tiene_mapa) return true;
    if (!item.plan_features || !item.plan_features.mapa) return false;
    if (hasAfiliadoCoords(item)) return true;
    return !!(item.plan_features.ubicacion && item.direccion && String(item.direccion).trim());
  }

  var CHINCHA_MAP_CENTER = { lat: -13.409, lng: -76.132 };
  var _directorioMap = null;
  var _directorioMarkers = [];
  var _directorioInfoWindow = null;
  var _directorioMapItemsById = {};

  function buildDirectorioMapInfoHtml(item) {
    if (window.DirMapPopup && typeof window.DirMapPopup.buildAffiliateHtml === 'function') {
      return window.DirMapPopup.buildAffiliateHtml(item);
    }
    return '';
  }

  function bindDirectorioMapPopupClose() {
    if (window.DirMapPopup && typeof window.DirMapPopup.bindClose === 'function') {
      window.DirMapPopup.bindClose(_directorioInfoWindow);
    }
  }

  function findDirectorioMarker(afiliadoId) {
    var id = Number(afiliadoId);
    if (!id) return null;
    for (var i = 0; i < _directorioMarkers.length; i++) {
      if (Number(_directorioMarkers[i].__afiliadoId) === id) {
        return _directorioMarkers[i];
      }
    }
    return null;
  }

  function getDirectorioMapItem(afiliadoId) {
    var id = Number(afiliadoId);
    if (!id) return null;
    var marker = findDirectorioMarker(id);
    if (marker && marker.__afiliadoItem) return marker.__afiliadoItem;
    return _directorioMapItemsById[id] || _directorioMapItemsById[String(id)] || null;
  }

  function ensureDirectorioMapVisible() {
    var split = document.getElementById('directorio-split');
    if (split && split.classList.contains('directorio-split--map-hidden')) {
      /* Mostrar solo para esta vista; no cambiar el default de celular. */
      syncDirectorioMapToggleUi(false, { persist: false });
    }
  }

  function openDirectorioCardOnMap(afiliadoId) {
    var item = getDirectorioMapItem(afiliadoId);
    if (!item || !hasAfiliadoCoords(item)) return false;
    var marker = findDirectorioMarker(afiliadoId);
    ensureDirectorioMapVisible();
    openDirectorioMapInfo(item, marker);
    if (_directorioMap) {
      if (marker) {
        _directorioMap.panTo(marker.getPosition());
      } else {
        _directorioMap.panTo({
          lat: parseFloat(item.latitud),
          lng: parseFloat(item.longitud),
        });
      }
    }
    return true;
  }

  function isDirectorioCardMapAction(e) {
    if (e.target.closest('.dir-fav-btn')) return false;
    if (e.target.closest('a[href*="wa.me"]')) return false;
    if (e.target.closest('.dir-card__title a, .dir-card__media > a, .dir-card__actions a')) return false;
    return true;
  }

  function openDirectorioMapInfo(item, marker) {
    if (!_directorioInfoWindow || !_directorioMap) return;
    _directorioInfoWindow.setContent(buildDirectorioMapInfoHtml(item));
    if (marker) {
      _directorioInfoWindow.open(_directorioMap, marker);
    } else if (hasAfiliadoCoords(item)) {
      _directorioInfoWindow.setPosition({
        lat: parseFloat(item.latitud),
        lng: parseFloat(item.longitud),
      });
      _directorioInfoWindow.open(_directorioMap);
    }
    bindDirectorioMapPopupClose();
  }

  function clearDirectorioMapMarkers() {
    _directorioMarkers.forEach(function (m) { m.setMap(null); });
    _directorioMarkers = [];
  }

  function scheduleDirectorioMapRelayout(bounds) {
    if (!_directorioMap) return;
    setTimeout(function () {
      if (!_directorioMap) return;
      google.maps.event.trigger(_directorioMap, 'resize');
      if (bounds && typeof bounds.isEmpty === 'function' && !bounds.isEmpty()) {
        _directorioMap.fitBounds(bounds, 56);
      }
    }, 280);
  }

  function setDirectorioMapEmptyState(hasPoints) {
    var emptyEl = document.getElementById('directorio-map-empty');
    if (!emptyEl) return;
    if (hasPoints) {
      emptyEl.setAttribute('hidden', '');
      emptyEl.classList.add('is-hidden');
    } else {
      emptyEl.removeAttribute('hidden');
      emptyEl.classList.remove('is-hidden');
    }
  }

  function renderDirectorioMapMarkers(items) {
    var el = document.getElementById('directorio-map');
    if (!el) return;

    var points = (items || []).filter(hasAfiliadoCoords);
    window._directorioMapPendingItems = points;
    setDirectorioMapEmptyState(points.length > 0);

    if (!window.google || !window.google.maps) return;

    if (!_directorioMap) {
      _directorioMap = new google.maps.Map(el, {
        center: CHINCHA_MAP_CENTER,
        zoom: 14,
        mapTypeControl: false,
        streetViewControl: true,
        fullscreenControl: true,
        gestureHandling: 'greedy',
      });
      _directorioInfoWindow = new google.maps.InfoWindow({ maxWidth: 300 });
    }

    clearDirectorioMapMarkers();
    _directorioMapItemsById = {};

    if (!points.length) {
      _directorioMap.setCenter(CHINCHA_MAP_CENTER);
      _directorioMap.setZoom(14);
      scheduleDirectorioMapRelayout(null);
      return;
    }

    var bounds = new google.maps.LatLngBounds();
    points.forEach(function (item) {
      var lat = parseFloat(item.latitud);
      var lng = parseFloat(item.longitud);
      var pos = { lat: lat, lng: lng };
      var marker = new google.maps.Marker({
        position: pos,
        map: _directorioMap,
        title: item.nombre_comercial || '',
      });
      marker.addListener('click', function () {
        openDirectorioMapInfo(item, marker);
      });
      marker.__afiliadoId = Number(item.id_afiliado) || item.id_afiliado;
      marker.__afiliadoItem = item;
      if (item.id_afiliado) {
        _directorioMapItemsById[Number(item.id_afiliado)] = item;
      }
      _directorioMarkers.push(marker);
      bounds.extend(pos);
    });

    if (points.length === 1) {
      _directorioMap.setCenter(bounds.getCenter());
      _directorioMap.setZoom(16);
    } else {
      _directorioMap.fitBounds(bounds, 56);
    }

    scheduleDirectorioMapRelayout(points.length > 1 ? bounds : null);
  }

  window._onDirectorioGoogleMapsReady = function () {
    var pending = window._directorioMapPendingItems;
    if (Array.isArray(pending)) {
      renderDirectorioMapMarkers(pending);
    } else {
      // Maps listo antes que el listado: mapa base; los markers llegan con loadDirectorioList.
      renderDirectorioMapMarkers([]);
    }
    var grid = document.getElementById('directorio-grid');
    if (grid) bindDirectorioCardMapHover(grid);
  };

  function bootDirectorioMapWhenReady() {
    if (typeof window._onDirectorioGoogleMapsReady === 'function') {
      window._onDirectorioGoogleMapsReady();
    }
    if (_directorioMap && window.google && window.google.maps) {
      try {
        google.maps.event.trigger(_directorioMap, 'resize');
      } catch (e) { /* ignore */ }
    }
  }

  window.addEventListener('chincha:maps-ready', bootDirectorioMapWhenReady);
  window.addEventListener('chincha:maps-enabled', bootDirectorioMapWhenReady);

  function getDirectorioResultsTitleText() {
    var init = window.DIRECTORIO_INIT || {};
    var params = new URLSearchParams(window.location.search);
    var q = (params.get('q') || init.q_busqueda || '').trim();

    if (init.grupo_nombre) {
      return 'Resultados para: ' + String(init.grupo_nombre).trim();
    }

    var rubroSel = document.getElementById('dir-filter-rubro');
    var rubroLabel = rubroSel && rubroSel.selectedIndex > 0
      ? String(rubroSel.options[rubroSel.selectedIndex].text || '').trim()
      : '';
    if (rubroLabel) {
      return 'Resultados para: ' + rubroLabel;
    }

    if (init.rubro_nombre) {
      return 'Resultados para: ' + String(init.rubro_nombre).trim();
    }

    if (q) {
      return 'Resultados para: ' + q;
    }

    return 'Directorio Comercial';
  }

  function updateDirectorioResultsTitle(data) {
    var titleEl = document.getElementById('directorio-results-title');
    if (!titleEl) return;
    titleEl.textContent = getDirectorioResultsTitleText();
    if (data && typeof data.total === 'number') {
      titleEl.setAttribute('data-total', String(data.total));
    }
  }

  function isDirectorioMapMobileViewport() {
    /* Mismo umbral que el layout apilado del mapa (directorio-results.css). */
    return window.matchMedia('(max-width: 1100px)').matches;
  }

  function directorioMapHiddenStorageKey() {
    return isDirectorioMapMobileViewport()
      ? 'directorio_map_hidden_m'
      : 'directorio_map_hidden_d';
  }

  function syncDirectorioMapToggleUi(mapHidden, opts) {
    opts = opts || {};
    var persist = opts.persist !== false;
    var split = document.getElementById('directorio-split');
    var headerBtn = document.getElementById('directorio-map-view-toggle');
    var sideBtn = document.getElementById('directorio-map-toggle');
    if (split) {
      split.classList.toggle('directorio-split--map-hidden', mapHidden);
      split.classList.add('directorio-split--map-ready');
    }
    if (headerBtn) {
      headerBtn.classList.toggle('is-active', !mapHidden);
      headerBtn.setAttribute('aria-pressed', mapHidden ? 'false' : 'true');
      headerBtn.setAttribute('title', mapHidden ? 'Mostrar mapa' : 'Ocultar mapa');
      headerBtn.setAttribute('aria-label', mapHidden ? 'Mostrar mapa' : 'Ocultar mapa');
    }
    if (sideBtn) {
      sideBtn.setAttribute('aria-label', mapHidden ? 'Mostrar mapa' : 'Ocultar mapa');
      sideBtn.setAttribute('title', mapHidden ? 'Mostrar mapa' : 'Ocultar mapa');
    }
    if (persist) {
      try {
        sessionStorage.setItem(directorioMapHiddenStorageKey(), mapHidden ? '1' : '0');
      } catch (e) { /* ignore */ }
    }
    if (_directorioMap) {
      setTimeout(function () {
        google.maps.event.trigger(_directorioMap, 'resize');
      }, 300);
    }
  }

  function toggleDirectorioMapVisibility() {
    var split = document.getElementById('directorio-split');
    if (!split) return;
    syncDirectorioMapToggleUi(!split.classList.contains('directorio-split--map-hidden'));
  }

  function initDirectorioMapToggle() {
    var sideBtn = document.getElementById('directorio-map-toggle');
    var headerBtn = document.getElementById('directorio-map-view-toggle');
    var isStacked = isDirectorioMapMobileViewport();
    /* Celular/tablet apilado: siempre oculto al cargar. Escritorio: visible, con preferencia opcional. */
    var mapHidden = true;
    if (!isStacked) {
      mapHidden = false;
      try {
        var stored = sessionStorage.getItem(directorioMapHiddenStorageKey());
        if (stored === '1' || stored === '0') {
          mapHidden = stored === '1';
        }
      } catch (e) { /* ignore */ }
    } else {
      try {
        sessionStorage.removeItem('directorio_map_hidden_m');
      } catch (e) { /* ignore */ }
    }
    syncDirectorioMapToggleUi(mapHidden, { persist: false });

    if (sideBtn) {
      sideBtn.addEventListener('click', toggleDirectorioMapVisibility);
    }
    if (headerBtn) {
      headerBtn.addEventListener('click', toggleDirectorioMapVisibility);
    }
  }

  function applyDirectorioView(view) {
    var grid = document.getElementById('directorio-grid');
    if (!grid) return;

    document.querySelectorAll('.directorio-results__view[data-view]').forEach(function (b) {
      var active = b.getAttribute('data-view') === view;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    grid.classList.toggle('directorio-grid--list', view === 'list');

    try {
      sessionStorage.setItem('directorio_view', view);
    } catch (e) { /* ignore */ }
  }

  function initDirectorioViewToggle() {
    var grid = document.getElementById('directorio-grid');
    if (!grid) return;

    var savedView = 'list';
    try {
      savedView = sessionStorage.getItem('directorio_view') || 'list';
    } catch (e) { /* ignore */ }
    if (savedView === 'list' || savedView === 'grid') {
      applyDirectorioView(savedView);
    }

    document.querySelectorAll('.directorio-results__view[data-view]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyDirectorioView(btn.getAttribute('data-view') || 'list');
      });
    });
  }

  function bindDirectorioCardMapHover(root) {
    if (!root) return;
    root.querySelectorAll('.dir-card[data-id-afiliado]').forEach(function (card) {
      if (card.dataset.mapHoverBound === '1') return;
      var id = parseInt(card.getAttribute('data-id-afiliado'), 10);
      if (!id) return;

      card.dataset.mapHoverBound = '1';

      card.addEventListener('mouseenter', function () {
        if (!window.google || !google.maps || !google.maps.Animation) return;
        var marker = findDirectorioMarker(id);
        if (marker) marker.setAnimation(google.maps.Animation.BOUNCE);
      });
      card.addEventListener('mouseleave', function () {
        var marker = findDirectorioMarker(id);
        if (marker) marker.setAnimation(null);
      });
      card.addEventListener('click', function (e) {
        if (!isDirectorioCardMapAction(e)) return;
        openDirectorioCardOnMap(id);
      });
    });
  }

  function buildGoogleMapsDestination(a) {
    if (hasAfiliadoCoords(a)) {
      return String(a.latitud) + ',' + String(a.longitud);
    }
    if (a && a.direccion && String(a.direccion).trim()) {
      return String(a.direccion).trim();
    }
    return '';
  }

  function buildGoogleMapsDirectionsUrl(dest) {
    if (!dest) return '';
    return 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(dest) + '&travelmode=driving';
  }

  function buildGoogleMapsSearchUrl(dest) {
    if (!dest) return '';
    return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(dest);
  }

  function buildAfiliadoMapActionsHtml(a) {
    var dest = buildGoogleMapsDestination(a);
    if (!dest) return '';
    var directionsUrl = buildGoogleMapsDirectionsUrl(dest);
    var placeUrl = buildGoogleMapsSearchUrl(dest);
    return '<div class="afiliado-map-actions">' +
      '<a href="' + esc(directionsUrl) + '" target="_blank" rel="noopener noreferrer" class="dir-btn dir-btn--gold">' +
        '<i class="fa-solid fa-route" aria-hidden="true"></i> Cómo llegar' +
      '</a>' +
      '<a href="' + esc(placeUrl) + '" target="_blank" rel="noopener noreferrer" class="dir-btn dir-btn--outline">' +
        '<i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> Abrir en Google Maps' +
      '</a>' +
    '</div>';
  }

  function buildAfiliadoMapBlockHtml(a, featFn, mapElementId) {
    if (!featFn('mapa')) return '';
    var actions = buildAfiliadoMapActionsHtml(a);
    var mapHtml = '';
    if (hasAfiliadoCoords(a)) {
      mapHtml = '<div id="' + mapElementId + '" class="afiliado-map" aria-label="Mapa de ubicación en Google Maps"></div>';
    } else if (featFn('ubicacion') && a.direccion) {
      var q = encodeURIComponent(a.direccion);
      mapHtml = '<iframe class="afiliado-map afiliado-map--embed" title="Ubicación en Google Maps" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen src="https://maps.google.com/maps?q=' + q + '&amp;hl=es&amp;z=15&amp;output=embed"></iframe>';
    } else {
      return '';
    }
    if (!actions) return '<div class="afiliado-map-wrap">' + mapHtml + '</div>';
    return '<div class="afiliado-map-wrap">' + mapHtml + actions + '</div>';
  }

  function renderAfiliadoMapInto(a, elementId, storageKey) {
    if (!hasAfiliadoCoords(a)) return false;
    if (!window.google || !window.google.maps) {
      window._afiliadoMapPending = a;
      return false;
    }
    var el = document.getElementById(elementId);
    if (!el) return false;
    var lat = parseFloat(a.latitud);
    var lng = parseFloat(a.longitud);
    var pos = { lat: lat, lng: lng };

    window._afiliadoMaps = window._afiliadoMaps || {};
    window._afiliadoMarkers = window._afiliadoMarkers || {};

    if (window._afiliadoMaps[storageKey] && el.dataset.mapReady === '1') {
      window._afiliadoMaps[storageKey].setCenter(pos);
      if (window._afiliadoMarkers[storageKey]) {
        window._afiliadoMarkers[storageKey].setPosition(pos);
      }
      google.maps.event.trigger(window._afiliadoMaps[storageKey], 'resize');
      return true;
    }

    var map = new google.maps.Map(el, {
      center: pos,
      zoom: 16,
      mapTypeControl: false,
      streetViewControl: true,
      fullscreenControl: true,
      gestureHandling: 'cooperative',
    });
    window._afiliadoMarkers[storageKey] = new google.maps.Marker({
      position: pos,
      map: map,
      title: a.nombre_comercial || 'Ubicación',
    });
    window._afiliadoMaps[storageKey] = map;
    el.dataset.mapReady = '1';
    setTimeout(function () {
      google.maps.event.trigger(map, 'resize');
      map.setCenter(pos);
    }, 300);
    return true;
  }

  function renderAfiliadoInicioMap(a) {
    return renderAfiliadoMapInto(a, 'afiliado-map-inicio', 'inicio');
  }

  function renderAfiliadoPanelMap(a) {
    return renderAfiliadoMapInto(a, 'afiliado-map', 'panel');
  }

  function renderAfiliadoMap(a) {
    var okInicio = renderAfiliadoInicioMap(a);
    var okPanel = renderAfiliadoPanelMap(a);
    return okInicio || okPanel;
  }

  window._onAfiliadoGoogleMapsReady = function () {
    if (!window._afiliadoMapPending) return;
    var a = window._afiliadoMapPending;
    var root = document.getElementById('afiliado-root');
    var activeTab = root && root.querySelector('.afiliado-tabs__btn.is-active');
    var tabId = activeTab ? activeTab.getAttribute('data-tab') : 'inicio';
    if (tabId === 'mapa') {
      renderAfiliadoPanelMap(a);
    } else {
      renderAfiliadoInicioMap(a);
    }
  };

  function refreshAfiliadoHeaderStickyOffset() {
    if (typeof window.updateAfiliadoHeaderStickyOffset === 'function') {
      window.updateAfiliadoHeaderStickyOffset();
    }
  }

  function getAfiliadoScrollOffset(root) {
    refreshAfiliadoHeaderStickyOffset();
    var sticky = root && root.querySelector('.afiliado-tabs--sticky');
    var headerTop = parseFloat(
      getComputedStyle(document.documentElement).getPropertyValue('--afiliado-tabs-sticky-top')
    ) || 74;
    var tabsH = sticky ? sticky.offsetHeight : 0;
    return headerTop + tabsH + 8;
  }

  function scrollToAfiliadoTab(root, tabId) {
    var panel = root.querySelector('#afiliado-tab-' + tabId);
    var offset = getAfiliadoScrollOffset(root);
    if (panel) {
      var top = panel.getBoundingClientRect().top + window.scrollY - offset;
      window.scrollTo({ top: top, behavior: 'smooth' });
    }
  }

  function refreshAfiliadoPubFeedToggles(root) {
    if (!root || !window.PubFeed || typeof window.PubFeed.refreshContentToggles !== 'function') return;
    var feed = root.querySelector('#afiliado-pub-feed');
    if (!feed) return;
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        window.PubFeed.refreshContentToggles(feed);
      });
    });
  }

  function activateAfiliadoTab(root, tabId) {
    var tabs = root.querySelectorAll('.afiliado-tabs__btn');
    var panels = root.querySelectorAll('.afiliado-tabs__panel');
    tabs.forEach(function (t) {
      var active = t.getAttribute('data-tab') === tabId;
      t.classList.toggle('is-active', active);
      t.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    panels.forEach(function (p) { p.classList.remove('is-active'); });
    var panel = root.querySelector('#afiliado-tab-' + tabId);
    if (panel) panel.classList.add('is-active');
    if (tabId === 'publicaciones') {
      refreshAfiliadoPubFeedToggles(root);
    }
  }

  function maybeRenderAfiliadoMapOnTab(tabId, afiliadoData) {
    if (tabId === 'mapa') {
      window._afiliadoMapPending = afiliadoData;
      renderAfiliadoPanelMap(afiliadoData);
    } else if (tabId === 'inicio') {
      window._afiliadoMapPending = afiliadoData;
      renderAfiliadoInicioMap(afiliadoData);
    }
  }

  function initAfiliadoTabs(root, afiliadoData) {
    if (typeof window.initAfiliadoStickyTabsOffset === 'function') {
      window.initAfiliadoStickyTabsOffset();
    } else {
      refreshAfiliadoHeaderStickyOffset();
      if (!window._afiliadoStickyResizeBound) {
        window._afiliadoStickyResizeBound = true;
        var resizeTimer;
        window.addEventListener('resize', function () {
          clearTimeout(resizeTimer);
          resizeTimer = setTimeout(refreshAfiliadoHeaderStickyOffset, 100);
        });
      }
    }

    var tabs = root.querySelectorAll('.afiliado-tabs__btn');
    tabs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-tab');
        activateAfiliadoTab(root, id);
        maybeRenderAfiliadoMapOnTab(id, afiliadoData);
      });
    });

    root.querySelectorAll('[data-goto-tab]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-goto-tab');
        if (!id) return;
        activateAfiliadoTab(root, id);
        maybeRenderAfiliadoMapOnTab(id, afiliadoData);
        scrollToAfiliadoTab(root, id);
        if (id === 'comentarios') {
          setTimeout(function () {
            var ta = root.querySelector('#afiliado-comentario');
            if (ta) ta.focus();
          }, 450);
        }
      });
    });
  }

  var afiliadoGalleryZoom = {
    scale: 1,
    min: 1,
    max: 3,
    step: 0.5,
    x: 0,
    y: 0,
    dragging: false,
    startX: 0,
    startY: 0,
    originX: 0,
    originY: 0,
  };

  function getAfiliadoGalleryStage(modal) {
    return modal ? modal.querySelector('.afiliado-gallery-modal__stage') : null;
  }

  function getAfiliadoGalleryImg(modal) {
    return modal ? modal.querySelector('.afiliado-gallery-modal__img') : null;
  }

  function applyAfiliadoGalleryZoom(modal) {
    var stage = getAfiliadoGalleryStage(modal);
    var img = getAfiliadoGalleryImg(modal);
    var zoomBtn = modal ? modal.querySelector('.afiliado-gallery-modal__zoom') : null;
    if (!stage || !img) return;

    var zoomed = afiliadoGalleryZoom.scale > 1.01;
    if (!zoomed) {
      afiliadoGalleryZoom.x = 0;
      afiliadoGalleryZoom.y = 0;
    }

    img.style.transform =
      'translate(' + afiliadoGalleryZoom.x + 'px, ' + afiliadoGalleryZoom.y + 'px) scale(' + afiliadoGalleryZoom.scale + ')';
    stage.classList.toggle('is-zoomed', zoomed);
    stage.classList.toggle('is-dragging', afiliadoGalleryZoom.dragging);
    if (zoomBtn) {
      zoomBtn.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
      zoomBtn.setAttribute('aria-label', zoomed ? 'Alejar imagen' : 'Acercar imagen');
      var icon = zoomBtn.querySelector('i');
      if (icon) {
        icon.className = zoomed ? 'fa-solid fa-magnifying-glass-minus' : 'fa-solid fa-magnifying-glass-plus';
      }
    }
  }

  function resetAfiliadoGalleryZoom(modal) {
    afiliadoGalleryZoom.scale = 1;
    afiliadoGalleryZoom.x = 0;
    afiliadoGalleryZoom.y = 0;
    afiliadoGalleryZoom.dragging = false;
    applyAfiliadoGalleryZoom(modal);
  }

  function toggleAfiliadoGalleryZoom(modal) {
    if (afiliadoGalleryZoom.scale > 1.01) {
      resetAfiliadoGalleryZoom(modal);
      return;
    }
    afiliadoGalleryZoom.scale = Math.min(afiliadoGalleryZoom.max, 2);
    applyAfiliadoGalleryZoom(modal);
  }

  function bindAfiliadoGalleryZoom(modal) {
    if (!modal || modal.dataset.zoomBound === '1') return;
    modal.dataset.zoomBound = '1';

    var stage = getAfiliadoGalleryStage(modal);
    var zoomBtn = modal.querySelector('.afiliado-gallery-modal__zoom');
    if (!stage) return;

    if (zoomBtn) {
      zoomBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        toggleAfiliadoGalleryZoom(modal);
      });
    }

    stage.addEventListener('click', function (e) {
      if (e.target.closest('[data-afiliado-gallery-close], .afiliado-gallery-modal__zoom')) return;
      if (afiliadoGalleryZoom.dragging) return;
      toggleAfiliadoGalleryZoom(modal);
    });

    stage.addEventListener('wheel', function (e) {
      if (modal.hidden) return;
      e.preventDefault();
      var next = afiliadoGalleryZoom.scale + (e.deltaY < 0 ? afiliadoGalleryZoom.step : -afiliadoGalleryZoom.step);
      afiliadoGalleryZoom.scale = Math.max(afiliadoGalleryZoom.min, Math.min(afiliadoGalleryZoom.max, next));
      applyAfiliadoGalleryZoom(modal);
    }, { passive: false });

    stage.addEventListener('pointerdown', function (e) {
      if (afiliadoGalleryZoom.scale <= 1.01) return;
      if (e.target.closest('[data-afiliado-gallery-close], .afiliado-gallery-modal__zoom')) return;
      afiliadoGalleryZoom.dragging = true;
      afiliadoGalleryZoom.startX = e.clientX;
      afiliadoGalleryZoom.startY = e.clientY;
      afiliadoGalleryZoom.originX = afiliadoGalleryZoom.x;
      afiliadoGalleryZoom.originY = afiliadoGalleryZoom.y;
      stage.setPointerCapture(e.pointerId);
      applyAfiliadoGalleryZoom(modal);
    });

    stage.addEventListener('pointermove', function (e) {
      if (!afiliadoGalleryZoom.dragging) return;
      afiliadoGalleryZoom.x = afiliadoGalleryZoom.originX + (e.clientX - afiliadoGalleryZoom.startX);
      afiliadoGalleryZoom.y = afiliadoGalleryZoom.originY + (e.clientY - afiliadoGalleryZoom.startY);
      applyAfiliadoGalleryZoom(modal);
    });

    function endDrag(e) {
      if (!afiliadoGalleryZoom.dragging) return;
      afiliadoGalleryZoom.dragging = false;
      try { stage.releasePointerCapture(e.pointerId); } catch (err) { /* noop */ }
      applyAfiliadoGalleryZoom(modal);
    }

    stage.addEventListener('pointerup', endDrag);
    stage.addEventListener('pointercancel', endDrag);
  }

  function ensureAfiliadoGalleryModal() {
    var modal = document.getElementById('afiliado-gallery-modal');
    if (modal) {
      if (!modal.querySelector('.afiliado-gallery-modal__stage') || !modal.querySelector('.afiliado-gallery-modal__zoom')) {
        var box = modal.querySelector('.afiliado-gallery-modal__box');
        var oldImg = modal.querySelector('.afiliado-gallery-modal__img');
        if (box) {
          if (!modal.querySelector('.afiliado-gallery-modal__zoom')) {
            var zoomBtn = document.createElement('button');
            zoomBtn.type = 'button';
            zoomBtn.className = 'afiliado-gallery-modal__zoom';
            zoomBtn.setAttribute('aria-label', 'Acercar imagen');
            zoomBtn.setAttribute('aria-pressed', 'false');
            zoomBtn.innerHTML = '<i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>';
            box.insertBefore(zoomBtn, box.firstChild);
          }
          if (!modal.querySelector('.afiliado-gallery-modal__stage') && oldImg) {
            var stage = document.createElement('div');
            stage.className = 'afiliado-gallery-modal__stage';
            oldImg.parentNode.insertBefore(stage, oldImg);
            stage.appendChild(oldImg);
          }
        }
      }
      bindAfiliadoGalleryZoom(modal);
      return modal;
    }

    modal = document.createElement('div');
    modal.id = 'afiliado-gallery-modal';
    modal.className = 'afiliado-gallery-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Imagen ampliada');
    modal.hidden = true;
    modal.innerHTML =
      '<div class="afiliado-gallery-modal__backdrop" data-afiliado-gallery-close aria-hidden="true"></div>' +
      '<div class="afiliado-gallery-modal__box">' +
        '<button type="button" class="afiliado-gallery-modal__zoom" aria-label="Acercar imagen" aria-pressed="false">' +
          '<i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>' +
        '</button>' +
        '<button type="button" class="afiliado-gallery-modal__close" data-afiliado-gallery-close aria-label="Cerrar imagen">' +
          '<i class="fa-solid fa-xmark" aria-hidden="true"></i>' +
        '</button>' +
        '<div class="afiliado-gallery-modal__stage">' +
          '<img class="afiliado-gallery-modal__img" src="" alt="">' +
        '</div>' +
      '</div>';

    document.body.appendChild(modal);

    modal.querySelectorAll('[data-afiliado-gallery-close]').forEach(function (el) {
      el.addEventListener('click', closeAfiliadoGalleryModal);
    });

    modal.addEventListener('click', function (e) {
      if (e.target === modal || e.target.classList.contains('afiliado-gallery-modal__backdrop')) {
        closeAfiliadoGalleryModal();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal && !modal.hidden) {
        closeAfiliadoGalleryModal();
      }
    });

    bindAfiliadoGalleryZoom(modal);
    return modal;
  }

  function openAfiliadoGalleryModal(src, alt) {
    var modal = ensureAfiliadoGalleryModal();
    var img = getAfiliadoGalleryImg(modal);
    if (!img) return;
    img.src = src;
    img.alt = alt || 'Imagen de galería';
    resetAfiliadoGalleryZoom(modal);
    modal.hidden = false;
    document.body.classList.add('afiliado-gallery-modal-open');
    var closeBtn = modal.querySelector('.afiliado-gallery-modal__close');
    if (closeBtn) closeBtn.focus();
  }

  function closeAfiliadoGalleryModal() {
    var modal = document.getElementById('afiliado-gallery-modal');
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('afiliado-gallery-modal-open');
    resetAfiliadoGalleryZoom(modal);
    var img = getAfiliadoGalleryImg(modal);
    if (img) {
      img.removeAttribute('src');
      img.alt = '';
    }
  }

  function initAfiliadoGallery(root) {
    if (!root) return;

    root.querySelectorAll('.afiliado-gallery').forEach(function (gallery) {
      if (gallery.dataset.galleryBound) return;
      gallery.dataset.galleryBound = '1';
      gallery.addEventListener('click', function (e) {
        var slide = e.target.closest('.afiliado-gallery__slide');
        if (!slide) return;
        e.preventDefault();
        var img = slide.querySelector('img');
        var src = slide.getAttribute('data-src') || (img && img.getAttribute('src')) || '';
        if (!src) return;
        openAfiliadoGalleryModal(src, img ? img.getAttribute('alt') : '');
      });
    });
  }

  function initReviewForm(root, a) {
    var form = root.querySelector('#afiliado-review-form');
    if (!form) return;
    var starsWrap = form.querySelector('.afiliado-stars-input');
    var ratingInput = form.querySelector('input[name="puntuacion"]');
    var selected = 0;
    if (starsWrap) {
      var btns = starsWrap.querySelectorAll('button');
      btns.forEach(function (btn, idx) {
        btn.addEventListener('click', function (e) {
          e.preventDefault();
          selected = idx + 1;
          if (ratingInput) ratingInput.value = String(selected);
          btns.forEach(function (b, i) { b.classList.toggle('is-on', i < selected); });
        });
      });
    }
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!window.userIsLoggedIn) {
        window.location.href = '/login?redir=' + encodeURIComponent(window.location.pathname + window.location.search);
        return;
      }
      var fd = new FormData(form);
      fd.append('id_afiliado', String(a.id_afiliado));
      fd.append('csrf_token', window.CSRF_TOKEN || '');
      fetch('/models/directorio_valoracion.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.ok) {
            window.location.reload();
          } else {
            alert(data.error || 'No se pudo enviar la valoración');
          }
        });
    });
  }

  function initAfiliadoMap() {
    /* El mapa se renderiza al abrir la pestaña Mapa (evita contenedor oculto). */
  }

  function buildAfiliadoInicioBlock(title, icon, tabId, bodyHtml) {
    var link = tabId
      ? '<button type="button" class="afiliado-inicio-block__link" data-goto-tab="' + esc(tabId) + '">Ver sección <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>'
      : '';
    return '<section class="afiliado-inicio-block">' +
      '<header class="afiliado-inicio-block__head">' +
        '<h2 class="afiliado-inicio-block__title"><i class="fa-solid ' + esc(icon) + '" aria-hidden="true"></i> ' + esc(title) + '</h2>' +
        link +
      '</header>' +
      '<div class="afiliado-inicio-block__body">' + bodyHtml + '</div>' +
    '</section>';
  }

  function buildAfiliadoInicioLayout(blocks, pubHtml) {
    var leftHtml = blocks.map(function (html, i) {
      return html.replace(
        'class="afiliado-inicio-block"',
        'class="afiliado-inicio-block" style="order:' + i + '"'
      );
    }).join('');

    if (!pubHtml) {
      return '<div class="afiliado-inicio-grid afiliado-inicio-grid--single">' +
        '<div class="afiliado-inicio-grid__col afiliado-inicio-grid__col--main">' + leftHtml + '</div>' +
      '</div>';
    }

    return '<div class="afiliado-inicio-grid">' +
      '<div class="afiliado-inicio-grid__col afiliado-inicio-grid__col--main">' + leftHtml + '</div>' +
      '<div class="afiliado-inicio-grid__col afiliado-inicio-grid__col--pub">' + pubHtml + '</div>' +
    '</div>';
  }

  function buildAfiliadoPerfilBannerHtml(a) {
    var banners = (a && a.banners_perfil) || [];
    if (!banners.length) return '';
    var items = banners.map(function (ban) {
      var img = esc(ban.url_imagen || '');
      var tit = esc(ban.titulo || 'Publicidad');
      var href = ban.url_seccion ? esc(ban.url_seccion) : '';
      var imgTag = '<img src="' + img + '" alt="' + tit + '" width="620" loading="lazy" decoding="async">';
      if (href) {
        return '<a class="afiliado-perfil-banner" href="' + href + '" rel="noopener sponsored" target="_blank">' + imgTag + '</a>';
      }
      return '<div class="afiliado-perfil-banner">' + imgTag + '</div>';
    }).join('');
    return '<aside class="afiliado-perfil-banners" aria-label="Publicidad">' + items + '</aside>';
  }

  function buildAfiliadoPubComposerHtml(a, idPrefix) {
    if (!a || !a.puede_publicar) return '';
    idPrefix = idPrefix || 'afiliado-pub';
    var nombre = esc(a.nombre_comercial || '');
    var initial = esc((a.nombre_comercial || 'N').charAt(0).toUpperCase());
    var avatarHtml = a.logotipo
      ? '<img src="' + esc(a.logotipo) + '" alt="" class="cuenta-pub-composer__avatar">'
      : '<span class="cuenta-pub-composer__avatar cuenta-pub-composer__avatar--initial">' + initial + '</span>';
    return (
      '<div class="afiliado-pub-composer-wrap">' +
        '<div id="' + idPrefix + '-msg" class="panel-message" style="display:none;" role="alert"></div>' +
        '<div class="cuenta-pub-composer" id="' + idPrefix + '-composer">' +
          '<h3 class="cuenta-pub-composer__title">Crear publicación</h3>' +
          '<form id="' + idPrefix + '-form" class="cuenta-pub-composer__form" enctype="multipart/form-data">' +
            '<input type="hidden" name="csrf_token" value="">' +
            '<input type="hidden" name="id_publicacion" id="' + idPrefix + '-id" value="0">' +
            '<input type="hidden" name="imagen_actual" id="' + idPrefix + '-imagen-actual" value="">' +
            '<input type="hidden" name="tipo_autor" value="afiliado">' +
            '<input type="hidden" name="id_afiliado" value="' + esc(String(a.id_afiliado)) + '">' +
            '<div class="cuenta-pub-composer__head">' +
              '<div class="cuenta-pub-composer__avatar-wrap" aria-hidden="true">' + avatarHtml + '</div>' +
              '<div class="cuenta-pub-composer__meta">' +
                '<span class="cuenta-pub-composer__autor-label">Publicando como</span>' +
                '<span class="cuenta-pub-composer__autor-name">' + nombre + '</span>' +
              '</div>' +
            '</div>' +
            '<label class="sr-only" for="' + idPrefix + '-contenido">Contenido de la publicación</label>' +
            '<textarea id="' + idPrefix + '-contenido" name="contenido" rows="2" maxlength="2000" required placeholder="¿Qué novedades de ' + nombre + ' quieres compartir?"></textarea>' +
            '<div id="' + idPrefix + '-preview" class="cuenta-pub-preview" hidden></div>' +
            '<div class="cuenta-pub-composer__actions">' +
              '<div class="cuenta-pub-composer__actions-left">' +
                '<span class="cuenta-pub-composer__toolbar-label">Agregar a tu publicación</span>' +
                '<label for="' + idPrefix + '-imagen" class="cuenta-pub-composer__tool" title="Foto">' +
                  '<i class="fa-solid fa-image" aria-hidden="true"></i>' +
                  '<span class="sr-only">Foto</span>' +
                '</label>' +
                '<input type="file" id="' + idPrefix + '-imagen" name="imagen" accept="image/jpeg,image/png,image/webp" class="cuenta-pub-composer__file" hidden>' +
              '</div>' +
              '<div class="cuenta-pub-composer__footer">' +
                '<button type="submit" class="cuenta-pub-composer__submit" id="' + idPrefix + '-submit" disabled>Publicar</button>' +
              '</div>' +
            '</div>' +
          '</form>' +
        '</div>' +
      '</div>'
    );
  }

  function buildAfiliadoDetail(a) {
    var f = a.plan_features || {};
    var feat = function (key) { return f[key] !== false && !!f[key]; };
    var hasPortada = !!(a.imagen_portada && String(a.imagen_portada).trim());
    var tabLink = function (tabId) { return hasPortada ? tabId : ''; };
    var rubroLabel = a.rubro || a.rubro_nombre || '';
    var rubroSlug = a.rubro_slug || '';
    var imgs = [];
    if (feat('galeria')) {
      if (a.imagen_portada) imgs.push(a.imagen_portada);
      if (a.galeria && a.galeria.length) {
        a.galeria.forEach(function (u) {
          if (imgs.indexOf(u) === -1) imgs.push(u);
        });
      }
      if (!imgs.length && feat('logotipo') && a.logotipo) imgs.push(a.logotipo);
    }

    var galleryHtml = imgs.length
      ? imgs.map(function (u) {
          return '<button type="button" class="afiliado-gallery__slide" data-src="' + esc(u) + '" aria-label="Ver imagen ampliada">' +
            '<img src="' + esc(u) + '" alt="' + esc(a.nombre_comercial) + '" loading="lazy" decoding="async">' +
          '</button>';
        }).join('')
      : '<p class="afiliado-empty">Sin fotos disponibles.</p>';

    var contactRows = '';
    if (feat('ubicacion') && a.direccion) {
      contactRows += '<li><span class="afiliado-contact-list__label">Dirección :</span><span class="afiliado-contact-list__value">' + esc(a.direccion) + '</span></li>';
    }
    if (feat('whatsapp_celular') && a.whatsapp) {
      contactRows += '<li><span class="afiliado-contact-list__label">WhatsApp :</span><span class="afiliado-contact-list__value"><a href="' + esc(whatsappConsultUrl(a.whatsapp, a.nombre_comercial) || '#') + '" target="_blank" rel="noopener noreferrer">' + esc(a.whatsapp) + '</a></span></li>';
    }
    if (feat('whatsapp_celular') && a.celular) {
      contactRows += '<li><span class="afiliado-contact-list__label">Celular :</span><span class="afiliado-contact-list__value"><a href="tel:' + esc(String(a.celular).replace(/\s/g, '')) + '">' + esc(a.celular) + '</a></span></li>';
    }
    if (feat('datos_contacto') && a.correo) {
      contactRows += '<li><span class="afiliado-contact-list__label">Correo :</span><span class="afiliado-contact-list__value"><a href="mailto:' + esc(a.correo) + '">' + esc(a.correo) + '</a></span></li>';
    }
    if (feat('datos_principales') && a.ruc) {
      contactRows += '<li><span class="afiliado-contact-list__label">RUC :</span><span class="afiliado-contact-list__value">' + esc(a.ruc) + '</span></li>';
    }

    var socialIcons = '';
    if (feat('datos_contacto') || feat('whatsapp_celular')) {
      if (feat('whatsapp_celular') && a.whatsapp) {
        var waConsultUrl = whatsappConsultUrl(a.whatsapp, a.nombre_comercial);
        if (waConsultUrl) {
          socialIcons += '<a href="' + esc(waConsultUrl) + '" class="afiliado-contact-list__social-wa" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i></a>';
        }
      }
      if (feat('datos_contacto')) {
        if (Array.isArray(a.redes_sociales) && a.redes_sociales.length) {
          a.redes_sociales.forEach(function (red) {
            if (red.key === 'enlace_externo') return;
            var iconClass = red.brand !== false ? 'fa-brands ' + esc(red.icon) : 'fa-solid ' + esc(red.icon);
            socialIcons += '<a href="' + esc(red.url) + '" target="_blank" rel="noopener noreferrer" aria-label="' + esc(red.label || red.key) + '"><i class="' + iconClass + '" aria-hidden="true"></i></a>';
          });
        } else {
          var socialLinks = [
            { key: 'facebook', icon: 'fa-facebook-f' },
            { key: 'instagram', icon: 'fa-instagram' },
            { key: 'tiktok', icon: 'fa-tiktok' },
            { key: 'youtube', icon: 'fa-youtube' },
            { key: 'linkedin', icon: 'fa-linkedin-in' }
          ];
          socialLinks.forEach(function (s) {
            if (a[s.key]) {
              socialIcons += '<a href="' + esc(a[s.key]) + '" target="_blank" rel="noopener noreferrer" aria-label="' + s.key + '"><i class="fa-brands ' + s.icon + '" aria-hidden="true"></i></a>';
            }
          });
        }
      }
    }
    if (socialIcons) {
      contactRows += '<li><span class="afiliado-contact-list__label">Redes Sociales :</span><span class="afiliado-contact-list__value"><span class="afiliado-contact-list__social">' + socialIcons + '</span></span></li>';
    }

    var webUrl = '';
    if (feat('datos_contacto')) {
      if (Array.isArray(a.redes_sociales)) {
        a.redes_sociales.forEach(function (red) {
          if (red.key === 'enlace_externo' && red.url) webUrl = red.url;
        });
      }
      if (!webUrl && a.enlace_externo) {
        webUrl = String(a.enlace_externo);
        if (!/^https?:\/\//i.test(webUrl)) {
          webUrl = 'https://' + webUrl.replace(/^\/+/, '');
        }
      }
    }
    if (webUrl) {
      var webLabel = webUrl.replace(/^https?:\/\//i, '').replace(/\/$/, '');
      contactRows += '<li><span class="afiliado-contact-list__label">Página web :</span><span class="afiliado-contact-list__value"><a href="' + esc(webUrl) + '" target="_blank" rel="noopener noreferrer">' + esc(webLabel) + '</a></span></li>';
    }

    var horarios = feat('horarios')
      ? (a.horarios || []).map(function (h) {
          return '<li><span class="afiliado-contact-list__label">' + esc(h.dia_semana) + ' :</span><span class="afiliado-contact-list__value">' +
            esc(String(h.hora_inicio).slice(0, 5)) + ' - ' + esc(String(h.hora_fin).slice(0, 5)) + '</span></li>';
        }).join('')
      : '';

    var tags = (feat('datos_principales') ? (a.etiquetas || []) : []).map(function (t) {
      return '<span class="afiliado-tag">' + esc(t) + '</span>';
    }).join('');
    if (!tags) tags = '<p class="afiliado-empty">Sin etiquetas.</p>';

    var reviews = (a.valoraciones || []).map(function (v) {
      var stars = '';
      for (var i = 1; i <= 5; i++) {
        stars += '<i class="fa-solid fa-star' + (i <= v.puntuacion ? '' : ' opacity-30') + '"></i>';
      }
      return '<li><div class="afiliado-reviews__stars">' + stars + '</div>' +
        '<div class="afiliado-reviews__meta">' + esc(v.nombres || 'Usuario') + '</div>' +
        (v.comentario ? '<p>' + esc(v.comentario) + '</p>' : '') + '</li>';
    }).join('');
    if (!reviews) reviews = '<li class="afiliado-empty">Sin comentarios aún.</li>';

    var favClass = a.es_favorito ? ' active' : '';
    var mapBlock = buildAfiliadoMapBlockHtml(a, feat, 'afiliado-map');
    var mapInicioBlock = buildAfiliadoMapBlockHtml(a, feat, 'afiliado-map-inicio');
    var hasMapa = mapBlock !== '';

    var detalleText = feat('perfil')
      ? esc(a.detalle_completo || a.detalle || 'Sin descripción.')
      : esc('Sin descripción.');
    var inicioBlocks = [];

    var inicioPubLink = hasPortada && feat('publicaciones')
      ? '<button type="button" class="afiliado-inicio-block__link" data-goto-tab="publicaciones">Ver sección <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>'
      : '';
    var bannerPerfilHtml = (!a.es_busqueda_internet && String(a.plan_slug || '').toLowerCase() === 'gratuito')
      ? buildAfiliadoPerfilBannerHtml(a)
      : '';
    var inicioPubHtml = '';
    if (feat('publicaciones')) {
      inicioPubHtml = (
        '<section class="afiliado-inicio-block afiliado-inicio-block--publicaciones" id="afiliado-inicio-pub-block">' +
          '<header class="afiliado-inicio-block__head">' +
            '<h2 class="afiliado-inicio-block__title"><i class="fa-solid fa-newspaper" aria-hidden="true"></i> Publicaciones</h2>' +
            inicioPubLink +
          '</header>' +
          '<div class="afiliado-inicio-block__body">' +
            buildAfiliadoPubComposerHtml(a, 'afiliado-inicio-pub') +
            '<div id="afiliado-inicio-pub-feed" class="pub-feed" aria-live="polite">' +
              '<p class="pub-feed__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando publicaciones…</p>' +
            '</div>' +
          '</div>' +
        '</section>'
      );
    }
    var colPubHtml = bannerPerfilHtml + inicioPubHtml;

    if (feat('galeria') && imgs.length) {
      inicioBlocks.push(buildAfiliadoInicioBlock(
        'Galería de Fotos',
        'fa-images',
        tabLink('foto'),
        '<div class="afiliado-gallery">' + galleryHtml + '</div>'
      ));
    }

    if ((feat('datos_contacto') || feat('whatsapp_celular') || feat('ubicacion') || feat('horarios')) && (contactRows || horarios)) {
      var contactBody = '<ul class="afiliado-contact-list">' + contactRows + horarios + '</ul>';
      inicioBlocks.push(buildAfiliadoInicioBlock('Datos de Contacto', 'fa-address-book', tabLink('contacto'), contactBody));
    }

    if (hasMapa) {
      inicioBlocks.push(buildAfiliadoInicioBlock('Mapa', 'fa-map-location-dot', tabLink('mapa'), mapInicioBlock));
    }

    if (feat('perfil')) {
      inicioBlocks.push(buildAfiliadoInicioBlock(
        'Detalle',
        'fa-circle-info',
        tabLink('detalle'),
        '<div class="afiliado-detail-text">' + detalleText + '</div>'
      ));
    }

    if (feat('datos_principales') && a.etiquetas && a.etiquetas.length) {
      inicioBlocks.push(buildAfiliadoInicioBlock(
        'Etiquetas de búsqueda',
        'fa-tags',
        tabLink('etiquetas'),
        '<div class="afiliado-tags">' + tags + '</div>'
      ));
    }

    if (feat('comentarios')) {
      inicioBlocks.push(buildAfiliadoInicioBlock(
        'Comentarios y valoraciones',
        'fa-comments',
        tabLink('comentarios'),
        '<ul class="afiliado-reviews">' + reviews + '</ul>'
      ));
    }

    var inicioGridHtml = buildAfiliadoInicioLayout(inicioBlocks, colPubHtml);

    if (!hasPortada) {
      return (
        '<div class="afiliado-detail afiliado-detail--no-cover">' +
          '<div class="afiliado-tabs__panels">' +
            '<div class="dir-container">' +
              '<div id="afiliado-tab-inicio" class="afiliado-tabs__panel is-active" role="tabpanel">' +
                inicioGridHtml +
              '</div>' +
            '</div>' +
          '</div>' +
        '</div>'
      );
    }

    var tabFoto = feat('galeria')
      ? '<button type="button" class="afiliado-tabs__btn" data-tab="foto" role="tab" aria-selected="false">Foto</button>'
      : '';
    var tabContacto = (feat('datos_contacto') || feat('whatsapp_celular') || feat('ubicacion') || feat('horarios')) && (contactRows || horarios)
      ? '<button type="button" class="afiliado-tabs__btn" data-tab="contacto" role="tab" aria-selected="false">Datos de Contacto</button>'
      : '';
    var tabMapa = hasMapa
      ? '<button type="button" class="afiliado-tabs__btn" data-tab="mapa" role="tab" aria-selected="false">Mapa</button>'
      : '';
    var tabDetalle = feat('perfil')
      ? '<button type="button" class="afiliado-tabs__btn" data-tab="detalle" role="tab" aria-selected="false">Detalle</button>'
      : '';
    var tabEtiquetas = feat('datos_principales')
      ? '<button type="button" class="afiliado-tabs__btn" data-tab="etiquetas" role="tab" aria-selected="false">Etiquetas</button>'
      : '';

    var panelFoto = feat('galeria')
      ? '<div id="afiliado-tab-foto" class="afiliado-tabs__panel" role="tabpanel">' +
          '<div class="afiliado-panel">' +
            '<h2 class="afiliado-panel__title">Galería de Fotos</h2>' +
            '<div class="afiliado-gallery">' + galleryHtml + '</div>' +
          '</div>' +
        '</div>'
      : '';
    var panelContacto = (feat('datos_contacto') || feat('whatsapp_celular') || feat('ubicacion') || feat('horarios')) && (contactRows || horarios)
      ? '<div id="afiliado-tab-contacto" class="afiliado-tabs__panel" role="tabpanel">' +
          '<div class="afiliado-panel">' +
            '<h2 class="afiliado-panel__title">Datos de Contacto</h2>' +
            '<ul class="afiliado-contact-list">' + contactRows + horarios + '</ul>' +
          '</div>' +
        '</div>'
      : '';
    var panelMapa = hasMapa
      ? '<div id="afiliado-tab-mapa" class="afiliado-tabs__panel" role="tabpanel">' +
          '<div class="afiliado-panel">' +
            '<h2 class="afiliado-panel__title">Mapa</h2>' +
            mapBlock +
          '</div>' +
        '</div>'
      : '';
    var panelDetalle = feat('perfil')
      ? '<div id="afiliado-tab-detalle" class="afiliado-tabs__panel" role="tabpanel">' +
          '<div class="afiliado-panel">' +
            '<h2 class="afiliado-panel__title">Detalle</h2>' +
            '<div class="afiliado-detail-text">' + detalleText + '</div>' +
          '</div>' +
        '</div>'
      : '';
    var panelEtiquetas = feat('datos_principales')
      ? '<div id="afiliado-tab-etiquetas" class="afiliado-tabs__panel" role="tabpanel">' +
          '<div class="afiliado-panel">' +
            '<h2 class="afiliado-panel__title">Etiquetas de búsqueda</h2>' +
            '<div class="afiliado-tags">' + tags + '</div>' +
          '</div>' +
        '</div>'
      : '';

    return (
      '<div class="afiliado-detail">' +
        '<div class="afiliado-tabs afiliado-tabs--sticky">' +
          '<div class="dir-container afiliado-tabs__inner">' +
            '<div class="afiliado-tabs__nav" role="tablist">' +
              '<button type="button" class="afiliado-tabs__btn is-active" data-tab="inicio" role="tab" aria-selected="true">Inicio</button>' +
              tabFoto +
              tabContacto +
              tabMapa +
              tabDetalle +
              tabEtiquetas +
              (feat('publicaciones')
                ? '<button type="button" class="afiliado-tabs__btn" data-tab="publicaciones" role="tab" aria-selected="false">Publicaciones</button>'
                : '') +
              (feat('comentarios')
                ? '<button type="button" class="afiliado-tabs__btn" data-tab="comentarios" role="tab" aria-selected="false">Comentarios</button>'
                : '') +
            '</div>' +
            '<button type="button" class="afiliado-tabs__fav dir-fav-btn' + favClass + '" data-id-afiliado="' + esc(a.id_afiliado) + '">' +
              '<i class="fa-regular fa-bookmark"></i> Favoritos' +
            '</button>' +
          '</div>' +
        '</div>' +
        '<div class="afiliado-tabs__panels">' +
          '<div class="dir-container">' +
            '<div id="afiliado-tab-inicio" class="afiliado-tabs__panel is-active" role="tabpanel">' +
              inicioGridHtml +
            '</div>' +
            panelFoto +
            panelContacto +
            panelMapa +
            panelDetalle +
            panelEtiquetas +
            (feat('publicaciones')
              ? '<div id="afiliado-tab-publicaciones" class="afiliado-tabs__panel" role="tabpanel">' +
                  '<div class="afiliado-panel afiliado-panel--publicaciones">' +
                    '<div class="afiliado-pub-home">' +
                      '<h2 class="afiliado-panel__title">Publicaciones</h2>' +
                      buildAfiliadoPubComposerHtml(a) +
                      '<div id="afiliado-pub-feed" class="pub-feed" aria-live="polite">' +
                        '<p class="pub-feed__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando publicaciones…</p>' +
                      '</div>' +
                      '<div id="afiliado-pub-pagination" class="panel-pagination-wrap" role="navigation" aria-label="Paginación de publicaciones"></div>' +
                    '</div>' +
                  '</div>' +
                '</div>'
              : '') +
            (feat('comentarios')
              ? '<div id="afiliado-tab-comentarios" class="afiliado-tabs__panel" role="tabpanel">' +
                  '<div class="afiliado-panel">' +
                    '<h2 class="afiliado-panel__title">Agregar comentario y calificación</h2>' +
                    '<ul class="afiliado-reviews">' + reviews + '</ul>' +
                    '<form id="afiliado-review-form" class="afiliado-review-form">' +
                      '<label>Calificación</label>' +
                      '<input type="hidden" name="puntuacion" value="0">' +
                      '<div class="afiliado-stars-input" aria-label="Estrellas">' +
                        [1, 2, 3, 4, 5].map(function () { return '<button type="button" aria-label="Estrella"><i class="fa-solid fa-star"></i></button>'; }).join('') +
                      '</div>' +
                      '<label for="afiliado-comentario">Comentario</label>' +
                      '<textarea id="afiliado-comentario" name="comentario" placeholder="Escribe tu opinión..."></textarea>' +
                      '<button type="submit" class="dir-btn dir-btn--gold">Enviar comentario</button>' +
                    '</form>' +
                  '</div>' +
                '</div>'
              : '') +
          '</div>' +
        '</div>' +
      '</div>'
    );
  }

  function loadAfiliadoDetalle() {
    var root = document.getElementById('afiliado-root');
    if (!root) return;
    var slug = root.getAttribute('data-slug');
    fetch('/models/directorio_detalle.php?slug=' + encodeURIComponent(slug))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) { root.innerHTML = '<div class="dir-container"><p>Afiliado no encontrado.</p></div>'; return; }
        var a = data.afiliado;
        document.title = (a.meta_titulo || a.nombre_comercial) + ' | Directorio Chincha';
        var meta = document.querySelector('meta[name="description"]');
        if (meta && a.meta_descripcion) meta.setAttribute('content', a.meta_descripcion);
        var viewsEl = document.getElementById('afiliado-detail-views');
        if (viewsEl) {
          viewsEl.innerHTML = '<i class="fa-regular fa-eye" aria-hidden="true"></i> ' + esc(formatVisitasHeroLabel(a.visitas));
        }
        root.innerHTML = buildAfiliadoDetail(a);
        if (hasAfiliadoCoords(a) && a.plan_features && a.plan_features.mapa) {
          window._afiliadoMapPending = a;
        }
        initAfiliadoCoverActions();
        bindFavoritos(root);
        initAfiliadoTabs(root, a);
        refreshAfiliadoHeaderStickyOffset();
        requestAnimationFrame(refreshAfiliadoHeaderStickyOffset);
        initAfiliadoGallery(root);
        initReviewForm(root, a);
        initAfiliadoMap();
        bindAfiliadoQrButtons(root);
        if (a.plan_features && a.plan_features.publicaciones && typeof window.initAfiliadoPublicacionesFeed === 'function') {
          window.initAfiliadoPublicacionesFeed(a);
        }
        if (window.location.hash === '#afiliado-map') {
          activateAfiliadoTab(root, 'mapa');
          renderAfiliadoPanelMap(a);
          scrollToAfiliadoTab(root, 'mapa');
        } else if (window.__afiliadoGoogleMapsReady && window._afiliadoMapPending) {
          renderAfiliadoInicioMap(window._afiliadoMapPending);
        } else if (hasAfiliadoCoords(a) && a.plan_features && a.plan_features.mapa) {
          renderAfiliadoInicioMap(a);
        }
        registrarVisitaAfiliado(a.id_afiliado);
      });
  }

  function initDirectorioSearchSuggest() {
    var input = document.getElementById('dir-search-q');
    var field = input ? input.closest('.dir-search-bar__field') : null;
    if (!input || !field) return;
    var box = document.createElement('ul');
    box.id = 'dir-search-suggest';
    box.className = 'dir-search-suggest';
    box.hidden = true;
    field.style.position = 'relative';
    field.appendChild(box);
    var timer = null;
    var lastQ = '';

    function hide() {
      box.hidden = true;
      box.innerHTML = '';
    }

    function render(items) {
      if (!items.length) {
        hide();
        return;
      }
      box.innerHTML = items.map(function (it) {
        var etiqueta = it.etiqueta || (it.es_busqueda_internet ? 'Buscado en Internet con IA' : '');
        var href = it.url || (it.sin_perfil_publico ? '#' : ('/' + encodeURIComponent(it.slug || '') + '/'));
        var tag = etiqueta ? '<span class="dir-search-suggest__tag">' + esc(etiqueta) + '</span>' : '';
        var rubro = it.rubro ? '<span class="dir-search-suggest__rubro">' + esc(it.rubro) + '</span>' : '';
        if (it.sin_perfil_publico || !it.url) {
          return '<li class="dir-search-suggest__item dir-search-suggest__item--static" role="option">' +
            '<span class="dir-search-suggest__name">' + esc(it.nombre || '') + '</span>' + rubro + tag + '</li>';
        }
        return '<li role="option"><a class="dir-search-suggest__item" href="' + esc(href) + '">' +
          '<span class="dir-search-suggest__name">' + esc(it.nombre || '') + '</span>' + rubro + tag + '</a></li>';
      }).join('');
      box.hidden = false;
    }

    input.addEventListener('input', function () {
      var q = String(input.value || '').trim();
      clearTimeout(timer);
      if (q.length < 2) {
        hide();
        return;
      }
      timer = setTimeout(function () {
        if (q === lastQ) return;
        lastQ = q;
        fetch('/models/directorio_buscar.php?q=' + encodeURIComponent(q))
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (String(input.value || '').trim() !== q) return;
            render((data && data.ok && data.items) ? data.items : []);
          })
          .catch(function () { hide(); });
      }, 220);
    });
    input.addEventListener('blur', function () {
      setTimeout(hide, 180);
    });
  }

  function initHeroPortadaBanner() {
    document.querySelectorAll('.home-directorio-hero__media').forEach(function (media) {
      var slides = media.querySelectorAll('.home-directorio-hero__slide');
      if (!slides.length) return;
      if (slides.length === 1) {
        slides[0].classList.add('is-active');
        return;
      }
      var current = 0;
      slides[current].classList.add('is-active');
      setInterval(function () {
        slides[current].classList.remove('is-active');
        current = (current + 1) % slides.length;
        slides[current].classList.add('is-active');
      }, 6000);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initHeroPortadaBanner();
    initAfiliadoCoverActions();
    initDirectorioMapToggle();
    initDirectorioViewToggle();
    applyDirectorioFiltersFromUrl();
    initDirectorioPerPageFromUrl();
    loadRubros();
    loadDistritos();
    loadRecomendados();
    loadDirectorioList();
    initFiltersToggle();
    loadAfiliadoDetalle();
    initDirectorioSearchSuggest();
    if (window.__directorioGoogleMapsReady) {
      bootDirectorioMapWhenReady();
    }
  });
})();
