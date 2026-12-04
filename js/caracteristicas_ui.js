/**
 * UI compartida para características de producto (ficha, modal desde tarjetas).
 * Debe cargarse antes que carrito.js y producto.js.
 */
window.__productoCaracteristicasDef = window.__productoCaracteristicasDef || null;

(function () {
  function escapeHtmlCar(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function normalizarOpcion(op) {
    if (op && typeof op === 'object') {
      return {
        etiqueta: String(op.etiqueta ?? ''),
        precio_extra: Math.max(0, parseFloat(op.precio_extra) || 0),
      };
    }
    return { etiqueta: String(op ?? ''), precio_extra: 0 };
  }

  function formatoPrecioExtra(precio) {
    const n = Math.max(0, parseFloat(precio) || 0);
    if (n <= 0) return '';
    return `+ S/ ${n.toFixed(2)}`;
  }

  function htmlPrecioBadge(precio, escapeHtmlFn) {
    const txt = formatoPrecioExtra(precio);
    if (!txt) return '';
    return ` <span class="pc-opcion-precio">${escapeHtmlFn(txt)}</span>`;
  }

  function tituloFichaCar(car) {
    const ficha = String(car.titulo_ficha ?? '').trim();
    if (ficha) return ficha;
    return String(car.titulo ?? '').trim();
  }

  function tituloPedidoCar(car) {
    return String(car.titulo ?? '').trim();
  }

  function emitCaracteristicasChange(containerEl) {
    if (!containerEl) return;
    containerEl.dispatchEvent(
      new CustomEvent('producto-caracteristicas-change', { bubbles: true, detail: {} })
    );
  }

  function htmlCaracteristicasBloque(car, escapeHtmlFn) {
    const id = car.id_caracteristica;
    const tituloPedido = escapeHtmlFn(tituloPedidoCar(car));
    const tituloMostrar = escapeHtmlFn(tituloFichaCar(car));
    const oblig = Number(car.obligatorio) === 1;
    const opcionesRaw = Array.isArray(car.opciones) ? car.opciones : [];
    const opciones = opcionesRaw.map(normalizarOpcion);
    const tipo = car.tipo;

    let body = '';
    if (tipo === 'parrafo') {
      body = `<textarea class="pc-parrafo filter-input" rows="3" placeholder="Escriba aquí…" data-id="${id}" aria-label="${tituloMostrar}"></textarea>`;
    } else if (tipo === 'opcion_unica') {
      body = `<div class="pc-chips" role="group" aria-label="${tituloMostrar}">${opciones
        .map((o) => {
          const et = escapeHtmlFn(o.etiqueta);
          const pe = o.precio_extra;
          return `<button type="button" class="pc-chip" data-etiqueta="${et}" data-precio-extra="${pe}">${et}${htmlPrecioBadge(pe, escapeHtmlFn)}</button>`;
        })
        .join('')}</div>`;
    } else if (tipo === 'casillas') {
      body = `<div class="pc-checks">${opciones
        .map((o) => {
          const et = escapeHtmlFn(o.etiqueta);
          const pe = o.precio_extra;
          return `<label class="pc-check-label"><input type="checkbox" class="pc-check" value="${et}" data-precio-extra="${pe}"> ${et}${htmlPrecioBadge(pe, escapeHtmlFn)}</label>`;
        })
        .join('')}</div>`;
    } else if (tipo === 'desplegable') {
      const opts = opciones
        .map((o) => {
          const et = escapeHtmlFn(o.etiqueta);
          const pe = o.precio_extra;
          return `<option value="${et}" data-precio-extra="${pe}">${et}${pe > 0 ? ` (+ S/ ${pe.toFixed(2)})` : ''}</option>`;
        })
        .join('');
      body = `<select class="pc-select filter-input" data-id="${id}" aria-label="${tituloMostrar}"><option value="" data-precio-extra="0">Seleccione…</option>${opts}</select>`;
    }

    const labelRow =
      tipo === 'parrafo'
        ? ''
        : `<div class="pc-label-row">
        <span class="pc-val-display">—</span>
      </div>`;

    return `
    <div class="pc-group" data-id="${id}" data-tipo="${tipo}" data-obligatorio="${oblig ? '1' : '0'}" data-titulo="${tituloPedido}">
      <h4 class="pc-question">${tituloMostrar}</h4>
      ${labelRow}
      ${body}
    </div>`;
  }

  /**
   * @param {object[]} caracteristicas
   * @param {string|number} prodId
   * @param {(s:string)=>string} escapeHtmlFn
   * @param {{ wrapId?: string, wrapClass?: string }} [opts]
   */
  function armarHtmlCaracteristicas(caracteristicas, prodId, escapeHtmlFn, opts) {
    opts = opts || {};
    if (!caracteristicas.length) return '';
    const inner = caracteristicas.map((c) => htmlCaracteristicasBloque(c, escapeHtmlFn)).join('');
    const wrapId = opts.wrapId || 'product-detail-caracteristicas';
    const wrapClass = opts.wrapClass || 'product-detail-caracteristicas';
    return `
    <div id="${wrapId}" class="${wrapClass}" data-product-id="${prodId}">
      ${inner}
    </div>`;
  }

  function actualizarEtiquetaValor(groupEl, texto) {
    const disp = groupEl.querySelector('.pc-val-display');
    if (disp) disp.textContent = texto === '' ? '—' : texto;
  }

  function calcularExtrasGrupo(groupEl) {
    const tipo = groupEl.dataset.tipo;
    let total = 0;
    if (tipo === 'opcion_unica') {
      const chip = groupEl.querySelector('.pc-chip.pc-chip-active');
      if (chip) total += parseFloat(chip.dataset.precioExtra || '0') || 0;
    } else if (tipo === 'casillas') {
      groupEl.querySelectorAll('.pc-check:checked').forEach((ch) => {
        total += parseFloat(ch.dataset.precioExtra || '0') || 0;
      });
    } else if (tipo === 'desplegable') {
      const sel = groupEl.querySelector('.pc-select');
      if (sel && sel.selectedIndex >= 0) {
        const opt = sel.options[sel.selectedIndex];
        if (opt && opt.value) total += parseFloat(opt.dataset.precioExtra || '0') || 0;
      }
    }
    return total;
  }

  function calcularExtrasCaracteristicas(wrap) {
    wrap = wrap || document.getElementById('product-detail-caracteristicas');
    if (!wrap) return 0;
    let total = 0;
    wrap.querySelectorAll('.pc-group').forEach((group) => {
      total += calcularExtrasGrupo(group);
    });
    return Math.round(total * 100) / 100;
  }

  /**
   * @param {HTMLElement|null} containerEl
   * @param {object[]} caracteristicas
   * @param {{ skipGlobalDef?: boolean }} [opts]
   */
  function initProductDetailCaracteristicas(containerEl, caracteristicas, opts) {
    opts = opts || {};
    if (opts.skipGlobalDef !== true) {
      window.__productoCaracteristicasDef = caracteristicas.length
        ? { ids: caracteristicas.map((c) => String(c.id_caracteristica)), list: caracteristicas }
        : null;
    }

    if (!containerEl || !caracteristicas.length) return;

    const notify = () => emitCaracteristicasChange(containerEl);

    containerEl.querySelectorAll('.pc-group').forEach((group) => {
      const tipo = group.dataset.tipo;

      if (tipo === 'opcion_unica') {
        const chips = group.querySelectorAll('.pc-chip');
        chips.forEach((chip) => {
          chip.addEventListener('click', () => {
            chips.forEach((c) => c.classList.remove('pc-chip-active'));
            chip.classList.add('pc-chip-active');
            actualizarEtiquetaValor(group, chip.dataset.etiqueta || chip.textContent.trim());
            notify();
          });
        });
      } else if (tipo === 'casillas') {
        const checks = group.querySelectorAll('.pc-check');
        const sync = () => {
          const sel = Array.from(checks)
            .filter((x) => x.checked)
            .map((x) => x.value);
          actualizarEtiquetaValor(group, sel.length ? sel.join(', ') : '—');
          notify();
        };
        checks.forEach((ch) => ch.addEventListener('change', sync));
      } else if (tipo === 'desplegable') {
        const sel = group.querySelector('.pc-select');
        if (sel) {
          sel.addEventListener('change', () => {
            actualizarEtiquetaValor(group, sel.value || '—');
            notify();
          });
        }
      } else if (tipo === 'parrafo') {
        const ta = group.querySelector('.pc-parrafo');
        if (ta) {
          const sync = () => {
            actualizarEtiquetaValor(group, ta.value.trim() || '—');
            notify();
          };
          ta.addEventListener('input', sync);
        }
      }
    });
  }

  window.collectProductoCaracteristicasSeleccion = function collectProductoCaracteristicasSeleccion(wrap) {
    wrap = wrap || document.getElementById('product-detail-caracteristicas');
    if (!wrap) return {};

    const out = {};
    wrap.querySelectorAll('.pc-group').forEach((group) => {
      const id = group.dataset.id;
      const tipo = group.dataset.tipo;
      const tituloCampo = group.dataset.titulo || '';

      if (tipo === 'opcion_unica') {
        const chip = group.querySelector('.pc-chip.pc-chip-active');
        out[id] = {
          tipo,
          valor: chip ? (chip.dataset.etiqueta || chip.textContent.trim()) : '',
          _titulo: tituloCampo,
        };
      } else if (tipo === 'casillas') {
        const vals = Array.from(group.querySelectorAll('.pc-check:checked')).map((x) => x.value);
        out[id] = { tipo, valores: vals, _titulo: tituloCampo };
      } else if (tipo === 'desplegable') {
        const sel = group.querySelector('.pc-select');
        out[id] = { tipo, valor: sel ? sel.value.trim() : '', _titulo: tituloCampo };
      } else if (tipo === 'parrafo') {
        const ta = group.querySelector('.pc-parrafo');
        out[id] = { tipo, texto: ta ? ta.value.trim() : '', _titulo: tituloCampo };
      }
    });
    return out;
  };

  window.calcularExtrasCaracteristicas = calcularExtrasCaracteristicas;

  window.validateProductoCaracteristicasObligatorias = function validateProductoCaracteristicasObligatorias(wrap) {
    wrap = wrap || document.getElementById('product-detail-caracteristicas');
    if (!wrap) return true;

    const sel = window.collectProductoCaracteristicasSeleccion(wrap);
    const groups = wrap.querySelectorAll('.pc-group[data-obligatorio="1"]');

    for (const group of groups) {
      const id = group.dataset.id;
      const tipo = group.dataset.tipo;
      const entry = sel[id];
      const titulo = group.querySelector('.pc-question')?.textContent || group.dataset.titulo || 'Campo';

      if (tipo === 'opcion_unica' && (!entry || !entry.valor)) {
        alert(`Seleccione una opción en: ${titulo}`);
        return false;
      }
      if (tipo === 'casillas' && (!entry || !entry.valores || entry.valores.length === 0)) {
        alert(`Marque al menos una opción en: ${titulo}`);
        return false;
      }
      if (tipo === 'desplegable' && (!entry || !entry.valor)) {
        alert(`Seleccione una opción en: ${titulo}`);
        return false;
      }
      if (tipo === 'parrafo' && (!entry || !entry.texto)) {
        alert(`Complete el texto en: ${titulo}`);
        return false;
      }
    }
    return true;
  };

  window.CaracteristicasUI = {
    escapeHtml: escapeHtmlCar,
    htmlCaracteristicasBloque,
    armarHtmlCaracteristicas,
    initProductDetailCaracteristicas,
    calcularExtrasCaracteristicas,
    normalizarOpcion,
  };
})();
