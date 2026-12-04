(function (global) {
  'use strict';

  function esc(s) {
    return global.escapeHtml ? global.escapeHtml(String(s ?? '')) : String(s ?? '');
  }

  function formatMapPhone(whatsapp) {
    if (!whatsapp) return '';
    var raw = String(whatsapp).trim();
    var digits = raw.replace(/\D/g, '');
    if (digits.length === 9) {
      return '+51 ' + digits;
    }
    if (digits.length === 11 && digits.indexOf('51') === 0) {
      return '+51 ' + digits.slice(2);
    }
    return raw;
  }

  function buildAffiliateHtml(item) {
    var url = item.url || ('/' + encodeURIComponent(item.slug || '') + '/');
    var cover = item.imagen_portada || item.logotipo || '/img/imagen-no-disponible.webp';
    var logo = item.logotipo || '';
    var showLogo = logo !== '' && logo !== cover;
    var rubro = item.rubro || '';
    var dir = item.direccion || '';
    var phone = formatMapPhone(item.whatsapp || item.celular);
    var mostrarHorario = !!(item.plan_features && item.plan_features.horarios);
    var abierto = mostrarHorario && !!item.abierto;
    var estado = abierto ? 'Abierto' : 'Cerrado';
    var statusClass = abierto ? 'dir-map-popup__status--open' : 'dir-map-popup__status--closed';
    var title = item.nombre_comercial || item.nombre || '';

    var html = '<div class="dir-map-popup" role="dialog" aria-label="' + esc(title) + '">';
    html += '<div class="dir-map-popup__media">';
    html += '<a class="dir-map-popup__cover-link" href="' + esc(url) + '" aria-label="' + esc(title || 'Ver ficha') + '">';
    html += '<img class="dir-map-popup__cover" src="' + esc(cover) + '" alt="" loading="lazy" decoding="async">';
    html += '</a>';
    if (rubro) {
      html += '<span class="dir-map-popup__rubro">' + esc(rubro) + '</span>';
    }
    html += '<button type="button" class="dir-map-popup__close" aria-label="Cerrar">&times;</button>';
    if (showLogo) {
      html += '<img class="dir-map-popup__logo" src="' + esc(logo) + '" alt="" loading="lazy" decoding="async">';
    }
    html += '</div>';
    html += '<div class="dir-map-popup__body">';
    html += '<h3 class="dir-map-popup__title"><a href="' + esc(url) + '">' + esc(title) + '</a></h3>';
    if (dir) {
      html += '<p class="dir-map-popup__row dir-map-popup__row--address">';
      html += '<i class="fa-solid fa-location-dot" aria-hidden="true"></i>';
      html += '<span>' + esc(dir) + '</span></p>';
    }
    if (phone) {
      var telHref = 'tel:' + phone.replace(/\s+/g, '');
      html += '<p class="dir-map-popup__row dir-map-popup__row--phone">';
      html += '<i class="fa-solid fa-phone" aria-hidden="true"></i>';
      html += '<a href="' + esc(telHref) + '">' + esc(phone) + '</a></p>';
    }
    if (mostrarHorario) {
      html += '<p class="dir-map-popup__status ' + statusClass + '">' + esc(estado) + '</p>';
    }
    html += '</div></div>';
    return html;
  }

  function buildEventoHtml(item) {
    var url = item.url || ('/eventos/' + encodeURIComponent(item.slug || ''));
    var cover = item.url_imagen || '';
    if (cover.indexOf('imagen-no-disponible') !== -1 || cover.indexOf('no-image') !== -1) {
      cover = '';
    }
    var categoria = item.categoria_nombre || '';
    var fecha = item.fecha_label || '';
    var lugar = item.lugar || '';
    var title = item.titulo || '';

    var html = '<div class="dir-map-popup" role="dialog" aria-label="' + esc(title) + '">';
    html += '<div class="dir-map-popup__media' + (cover ? '' : ' dir-map-popup__media--empty') + '">';
    if (cover) {
      html += '<a class="dir-map-popup__cover-link" href="' + esc(url) + '" aria-label="' + esc(title || 'Ver evento') + '">';
      html += '<img class="dir-map-popup__cover" src="' + esc(cover) + '" alt="" loading="lazy" decoding="async">';
      html += '</a>';
    }
    if (categoria) {
      html += '<span class="dir-map-popup__rubro">' + esc(categoria) + '</span>';
    }
    html += '<button type="button" class="dir-map-popup__close" aria-label="Cerrar">&times;</button>';
    html += '</div>';
    html += '<div class="dir-map-popup__body">';
    html += '<h3 class="dir-map-popup__title"><a href="' + esc(url) + '">' + esc(title) + '</a></h3>';
    if (fecha) {
      html += '<p class="dir-map-popup__row dir-map-popup__row--address">';
      html += '<i class="fa-regular fa-calendar" aria-hidden="true"></i>';
      html += '<span>' + esc(fecha) + (lugar ? ' · ' + esc(lugar) : '') + '</span></p>';
    } else if (lugar) {
      html += '<p class="dir-map-popup__row dir-map-popup__row--address">';
      html += '<i class="fa-solid fa-location-dot" aria-hidden="true"></i>';
      html += '<span>' + esc(lugar) + '</span></p>';
    }
    html += '</div></div>';
    return html;
  }

  function buildGuiaHtml(item) {
    var url = item.url || ('/guia_turistica/' + encodeURIComponent(item.slug || ''));
    var cover = item.url_imagen || '/img/imagen-no-disponible.webp';
    var logo = '';
    var imagenes = item.imagenes || [];
    if (imagenes.length > 1 && imagenes[1] && imagenes[1] !== cover) {
      logo = imagenes[1];
    }
    var showLogo = logo !== '';
    var tipo = item.tipo_label || '';
    var lat = parseFloat(item.latitud);
    var lng = parseFloat(item.longitud);
    var locationLine = '';
    if (Number.isFinite(lat) && Number.isFinite(lng) && lat !== 0 && lng !== 0) {
      locationLine = lat + ', ' + lng;
    } else {
      var desc = String(item.descripcion || '').trim();
      if (desc) locationLine = desc.substring(0, 100);
    }
    var title = item.nombre || '';

    var html = '<div class="dir-map-popup" role="dialog" aria-label="' + esc(title) + '">';
    html += '<div class="dir-map-popup__media">';
    html += '<a class="dir-map-popup__cover-link" href="' + esc(url) + '" aria-label="' + esc(title || 'Ver punto') + '">';
    html += '<img class="dir-map-popup__cover" src="' + esc(cover) + '" alt="" loading="lazy" decoding="async">';
    html += '</a>';
    if (tipo) {
      html += '<span class="dir-map-popup__rubro">' + esc(tipo) + '</span>';
    }
    html += '<button type="button" class="dir-map-popup__close" aria-label="Cerrar">&times;</button>';
    if (showLogo) {
      html += '<img class="dir-map-popup__logo" src="' + esc(logo) + '" alt="" loading="lazy" decoding="async">';
    }
    html += '</div>';
    html += '<div class="dir-map-popup__body">';
    html += '<h3 class="dir-map-popup__title"><a href="' + esc(url) + '">' + esc(title) + '</a></h3>';
    if (locationLine) {
      html += '<p class="dir-map-popup__row dir-map-popup__row--address">';
      html += '<i class="fa-solid fa-location-dot" aria-hidden="true"></i>';
      html += '<span>' + esc(locationLine) + '</span></p>';
    }
    if (tipo) {
      html += '<p class="dir-map-popup__status dir-map-popup__status--open">' + esc(tipo) + '</p>';
    }
    html += '</div></div>';
    return html;
  }

  function buildAlertaHtml(item) {
    var id = Number(item.id_alerta) || 0;
    var url = item.url || (item.slug
      ? '/alertas_ciudadanas/' + encodeURIComponent(String(item.slug))
      : ('/alertas_ciudadanas/' + id));
    var cover = item.url_imagen || '/img/imagen-no-disponible.webp';
    var tipo = item.tipo_label || '';
    var fecha = item.fecha_publicacion_fmt || '';
    var lugar = String(item.direccion_referencia || '').trim();
    var desc = String(item.descripcion || '').trim();
    var title = desc ? (desc.length > 90 ? desc.substring(0, 89).trim() + '…' : desc) : (tipo || 'Alerta ciudadana');

    var html = '<div class="dir-map-popup" role="dialog" aria-label="' + esc(title) + '">';
    html += '<div class="dir-map-popup__media">';
    html += '<a class="dir-map-popup__cover-link" href="' + esc(url) + '" aria-label="' + esc(title || 'Ver alerta') + '">';
    html += '<img class="dir-map-popup__cover" src="' + esc(cover) + '" alt="" loading="lazy" decoding="async">';
    html += '</a>';
    if (tipo) {
      html += '<span class="dir-map-popup__rubro">' + esc(tipo) + '</span>';
    }
    html += '<button type="button" class="dir-map-popup__close" aria-label="Cerrar">&times;</button>';
    html += '</div>';
    html += '<div class="dir-map-popup__body">';
    html += '<h3 class="dir-map-popup__title"><a href="' + esc(url) + '">' + esc(title) + '</a></h3>';
    if (lugar) {
      html += '<p class="dir-map-popup__row dir-map-popup__row--address">';
      html += '<i class="fa-solid fa-location-dot" aria-hidden="true"></i>';
      html += '<span>' + esc(lugar) + '</span></p>';
    } else if (fecha) {
      html += '<p class="dir-map-popup__row dir-map-popup__row--address">';
      html += '<i class="fa-regular fa-clock" aria-hidden="true"></i>';
      html += '<span>' + esc(fecha) + '</span></p>';
    }
    if (fecha && lugar) {
      html += '<p class="dir-map-popup__status dir-map-popup__status--open">' + esc(fecha) + '</p>';
    } else if (tipo && !lugar) {
      html += '<p class="dir-map-popup__status dir-map-popup__status--open">' + esc(tipo) + '</p>';
    }
    html += '</div></div>';
    return html;
  }

  function bindClose(infoWindow) {
    if (!infoWindow || !global.google || !google.maps) return;
    google.maps.event.addListenerOnce(infoWindow, 'domready', function () {
      var btn = document.querySelector('.dir-map-popup__close');
      if (!btn) return;
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        infoWindow.close();
      });
    });
  }

  global.DirMapPopup = {
    buildAffiliateHtml: buildAffiliateHtml,
    buildEventoHtml: buildEventoHtml,
    buildGuiaHtml: buildGuiaHtml,
    buildAlertaHtml: buildAlertaHtml,
    bindClose: bindClose,
  };
})(window);
