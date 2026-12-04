(function () {
'use strict';

const API_CONFIG = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/configuracion_model.php')
    : 'models/configuracion_model.php';

const MEDIA_HIDDEN = {
    'logo-input': 'url_logo_actual',
    'favicon-input': 'url_favicon_actual',
    'fondo-input': 'url_fondo_actual',
    'pwa-icon-input': 'url_pwa_icon_actual',
    'pwa-splash-input': 'url_pwa_splash_actual',
    'qr-yape-input': 'qr_yape_actual',
    'qr-plin-input': 'qr_plin_actual',
};

function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s == null ? '' : s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function getMediaContainer(inputId) {
    const input = document.getElementById(inputId);
    return input ? input.closest('[data-admin-media]') : null;
}

function updateMediaTile(inputId, path, opts) {
    if (typeof AdminMediaTile === 'undefined') return;
    const container = getMediaContainer(inputId);
    if (container) AdminMediaTile.update(container, path, opts || {});
}

function bindMediaTiles() {
    if (typeof AdminMediaTile === 'undefined') return;
    document.querySelectorAll('#form-configuracion [data-admin-media]').forEach((container) => {
        AdminMediaTile.bind(container, {
            onClear(result) {
                if (!result.hadSaved) return;
                const input = container.querySelector('input[type="file"]');
                const hiddenId = input && MEDIA_HIDDEN[input.id];
                if (hiddenId) {
                    const el = document.getElementById(hiddenId);
                    if (el) el.value = '';
                }
            },
        });
    });
}

function fondoPreviewUrl(relPath, version) {
    const clean = String(relPath || 'img/fondo/fondo.webp').replace(/^\//, '');
    let url = '/' + clean;
    const v = Number(version) || 0;
    if (v > 0) {
        url += (url.includes('?') ? '&' : '?') + 'v=' + v;
    }
    return url;
}

function logoPreviewUrl(relPath) {
    const clean = String(relPath || '').trim();
    if (!clean) return '';
    return '/' + clean.replace(/^\//, '');
}

function applyConfigPreviews(c) {
    updateMediaTile('logo-input', logoPreviewUrl(c.url_logo));
    updateMediaTile('favicon-input', c.favicon_preview || '');
    if (c.fondo_preview) {
        updateMediaTile('fondo-input', c.fondo_preview);
    } else {
        updateMediaTile('fondo-input', fondoPreviewUrl(c.url_fondo_web || 'img/fondo/fondo.webp', c.fondo_updated_at));
    }
    updateMediaTile('pwa-icon-input', c.pwa_icon_preview || '');
    updateMediaTile('pwa-splash-input', c.pwa_splash_preview || '');
    updateMediaTile('qr-yape-input', c.qr_yape_preview || '');
    updateMediaTile('qr-plin-input', c.qr_plin_preview || '');
}

async function cargarConfiguracion() {
    try {
        const res = await fetch(`${API_CONFIG}?action=get`);
        const data = await res.json();

        if (data.ok && data.config) {
            const c = data.config;
            document.getElementById('titulo_web').value = c.titulo_web || '';
            document.getElementById('descripcion_web').value = c.descripcion_web || '';
            if (document.getElementById('url_web')) {
                document.getElementById('url_web').value = c.url_web || '';
            }
            document.getElementById('whatsapp').value = c.Whatsapp_Central || '';
            if (document.getElementById('correo_admin_notificaciones')) {
                document.getElementById('correo_admin_notificaciones').value = c.correo_admin_notificaciones || '';
            }
            document.getElementById('link_facebook').value = c.link_facebook || '';
            document.getElementById('link_instagram').value = c.link_instagram || '';
            document.getElementById('link_tiktok').value = c.link_tiktok || '';
            document.getElementById('link_youtube').value = c.link_youtube || '';
            document.getElementById('link_x').value = c.link_x || '';
            document.getElementById('url_logo_actual').value = c.url_logo || '';
            document.getElementById('url_favicon_actual').value = c.url_favicon || '';
            document.getElementById('url_fondo_actual').value = c.url_fondo_web || 'img/fondo/fondo.webp';
            document.getElementById('fondo_updated_at').value = c.fondo_updated_at || '';
            document.getElementById('qr_yape_actual').value = c.qr_yape || '';
            document.getElementById('qr_plin_actual').value = c.qr_plin || '';
            document.getElementById('numero_yape').value = c.numero_yape || '';
            document.getElementById('numero_plin').value = c.numero_plin || '';
            if (document.getElementById('pwa_activo')) {
                document.getElementById('pwa_activo').checked = Number(c.pwa_activo) === 1;
            }
            if (document.getElementById('url_pwa_icon_actual')) {
                document.getElementById('url_pwa_icon_actual').value = c.url_pwa_icon || '';
            }
            if (document.getElementById('url_pwa_splash_actual')) {
                document.getElementById('url_pwa_splash_actual').value = c.url_pwa_splash || '';
            }
            if (document.getElementById('pwa_assets_updated_at')) {
                document.getElementById('pwa_assets_updated_at').value = c.pwa_assets_updated_at || '';
            }

            if (document.getElementById('modo_sistema')) {
                document.getElementById('modo_sistema').value = c.modo_sistema || 'produccion';
                actualizarBloqueLanzamiento();
            }
            const fechaLanz = document.getElementById('fecha_hora_lanzamiento');
            if (fechaLanz) {
                fechaLanz.value = c.fecha_hora_lanzamiento_input || '';
            }
            if (document.getElementById('id_giro') && c.id_giro) {
                document.getElementById('id_giro').value = String(c.id_giro);
            }
            if (document.getElementById('privacidad_razon_social')) {
                document.getElementById('privacidad_razon_social').value = c.privacidad_razon_social || '';
            }
            if (document.getElementById('privacidad_ruc')) {
                document.getElementById('privacidad_ruc').value = c.privacidad_ruc || '';
            }
            if (document.getElementById('privacidad_domicilio')) {
                document.getElementById('privacidad_domicilio').value = c.privacidad_domicilio || '';
            }
            if (document.getElementById('privacidad_distrito')) {
                document.getElementById('privacidad_distrito').value = c.privacidad_distrito || '';
            }
            if (document.getElementById('privacidad_provincia')) {
                document.getElementById('privacidad_provincia').value = c.privacidad_provincia || '';
            }
            if (document.getElementById('privacidad_departamento')) {
                document.getElementById('privacidad_departamento').value = c.privacidad_departamento || '';
            }
            if (document.getElementById('privacidad_correo_arco')) {
                document.getElementById('privacidad_correo_arco').value = c.privacidad_correo_arco || '';
            }
            if (document.getElementById('privacidad_telefono_arco')) {
                document.getElementById('privacidad_telefono_arco').value = c.privacidad_telefono_arco || '';
            }
            if (document.getElementById('privacidad_plazo_arco_dias')) {
                document.getElementById('privacidad_plazo_arco_dias').value = c.privacidad_plazo_arco_dias || 10;
            }
            if (document.getElementById('privacidad_encargados')) {
                document.getElementById('privacidad_encargados').value = c.privacidad_encargados || '';
            }
            if (document.getElementById('privacidad_transferencias')) {
                document.getElementById('privacidad_transferencias').value = c.privacidad_transferencias || '';
            }
            aplicarCamposSmtp(c);
            if (Array.isArray(data.giros) && data.giros.length && document.getElementById('id_giro')) {
                const selectGiro = document.getElementById('id_giro');
                const valorActual = c.id_giro ? String(c.id_giro) : '';
                selectGiro.innerHTML = '<option value="">Seleccione un giro...</option>' +
                    data.giros.map((g) =>
                        `<option value="${g.id_giro}">${g.nombre}</option>`
                    ).join('');
                if (valorActual) selectGiro.value = valorActual;
            }
            applyConfigPreviews(c);
        }
    } catch (err) { console.error('Error al cargar config:', err); }
}

document.getElementById('form-configuracion').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action', 'save');

    try {
        const res = await adminFetch(API_CONFIG, { method: 'POST', body: formData });
        const data = await res.json();
        alert(data.msg);
        if (data.ok) {
            if (data.url_fondo_web) {
                document.getElementById('url_fondo_actual').value = data.url_fondo_web;
            }
            if (data.fondo_updated_at) {
                document.getElementById('fondo_updated_at').value = String(data.fondo_updated_at);
            }
            if (data.qr_yape !== undefined) {
                document.getElementById('qr_yape_actual').value = data.qr_yape || '';
            }
            if (data.qr_plin !== undefined) {
                document.getElementById('qr_plin_actual').value = data.qr_plin || '';
            }
            if (data.url_favicon !== undefined) {
                document.getElementById('url_favicon_actual').value = data.url_favicon || '';
            }
            if (data.url_pwa_icon !== undefined && document.getElementById('url_pwa_icon_actual')) {
                document.getElementById('url_pwa_icon_actual').value = data.url_pwa_icon || '';
            }
            if (data.url_pwa_splash !== undefined && document.getElementById('url_pwa_splash_actual')) {
                document.getElementById('url_pwa_splash_actual').value = data.url_pwa_splash || '';
            }
            if (data.pwa_assets_updated_at && document.getElementById('pwa_assets_updated_at')) {
                document.getElementById('pwa_assets_updated_at').value = String(data.pwa_assets_updated_at);
            }
            applyConfigPreviews({
                url_logo: document.getElementById('url_logo_actual').value,
                favicon_preview: data.favicon_preview,
                fondo_preview: data.fondo_preview,
                url_fondo_web: data.url_fondo_web,
                fondo_updated_at: data.fondo_updated_at,
                pwa_icon_preview: data.pwa_icon_preview,
                pwa_splash_preview: data.pwa_splash_preview,
                qr_yape_preview: data.qr_yape_preview,
                qr_plin_preview: data.qr_plin_preview,
            });
            Object.keys(MEDIA_HIDDEN).forEach((inputId) => {
                const input = document.getElementById(inputId);
                if (input) input.value = '';
            });
            await cargarConfiguracion();
        }
    } catch (err) { alert('Error al guardar'); }
});

function actualizarBloqueLanzamiento() {
    const modo = document.getElementById('modo_sistema');
    const bloque = document.getElementById('bloque-lanzamiento');
    const fecha = document.getElementById('fecha_hora_lanzamiento');
    if (!modo || !bloque) return;
    const esLanzamiento = modo.value === 'lanzamiento';
    bloque.style.display = esLanzamiento ? '' : 'none';
    if (fecha) fecha.required = esLanzamiento;
}

document.getElementById('modo_sistema')?.addEventListener('change', actualizarBloqueLanzamiento);

const SMTP_PRESETS = {
    gmail: { host: 'smtp.gmail.com', puerto: 587, encriptacion: 'tls' },
    outlook: { host: 'smtp.office365.com', puerto: 587, encriptacion: 'tls' },
};

function detectarSmtpProveedor(host) {
    const h = String(host || '').trim().toLowerCase();
    if (h === 'smtp.gmail.com') return 'gmail';
    if (h === 'smtp.office365.com' || h === 'smtp-mail.outlook.com') return 'outlook';
    return 'custom';
}

function aplicarCamposSmtp(c) {
    const activo = document.getElementById('smtp_activo');
    if (activo) activo.checked = Number(c.smtp_activo) === 1;

    const host = document.getElementById('smtp_host');
    if (host) host.value = c.smtp_host || '';

    const puerto = document.getElementById('smtp_puerto');
    if (puerto) puerto.value = c.smtp_puerto || 587;

    const enc = document.getElementById('smtp_encriptacion');
    if (enc) enc.value = c.smtp_encriptacion || 'tls';

    const fromEmail = document.getElementById('smtp_from_email');
    if (fromEmail) fromEmail.value = c.smtp_from_email || '';

    const fromNombre = document.getElementById('smtp_from_nombre');
    if (fromNombre) fromNombre.value = c.smtp_from_nombre || '';

    const replyTo = document.getElementById('smtp_reply_to');
    if (replyTo) replyTo.value = c.smtp_reply_to || '';

    const proveedor = document.getElementById('smtp_proveedor');
    if (proveedor) proveedor.value = detectarSmtpProveedor(c.smtp_host);
}

function aplicarSmtpPreset(proveedor) {
    const preset = SMTP_PRESETS[proveedor];
    if (!preset) return;
    const host = document.getElementById('smtp_host');
    const puerto = document.getElementById('smtp_puerto');
    const enc = document.getElementById('smtp_encriptacion');
    if (host) host.value = preset.host;
    if (puerto) puerto.value = String(preset.puerto);
    if (enc) enc.value = preset.encriptacion;
}

document.getElementById('smtp_proveedor')?.addEventListener('change', function () {
    aplicarSmtpPreset(this.value);
});

async function enviarCorreoPrueba() {
    const btn = document.getElementById('btn-smtp-test');
    const to = (document.getElementById('smtp_test_to')?.value || '').trim();
    const asunto = (document.getElementById('smtp_test_asunto')?.value || '').trim();
    const mensaje = (document.getElementById('smtp_test_mensaje')?.value || '').trim();

    if (!to) {
        alert('Indique el correo destinatario de la prueba.');
        return;
    }

    const original = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando…';
    }

    try {
        const formData = new FormData();
        formData.append('action', 'test_email');
        formData.append('to', to);
        formData.append('asunto', asunto || 'Prueba de correo SMTP');
        formData.append('mensaje', mensaje || 'Este es un correo de prueba desde la configuración SMTP del panel admin.');
        const res = await adminFetch(API_CONFIG, { method: 'POST', body: formData });
        const data = await res.json();
        alert(data.msg || (data.ok ? 'Correo enviado.' : 'No se pudo enviar el correo.'));
    } catch (err) {
        alert('Error al enviar el correo de prueba.');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    }
}

document.getElementById('btn-smtp-test')?.addEventListener('click', enviarCorreoPrueba);

async function verMailLog() {
    const box = document.getElementById('smtp-log-box');
    const pre = document.getElementById('smtp-log-contenido');
    const meta = document.getElementById('smtp-log-meta');
    const btn = document.getElementById('btn-smtp-log-ver');
    const original = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cargando…';
    }
    try {
        const res = await fetch(`${API_CONFIG}?action=mail_log_get`);
        const data = await res.json();
        if (!data.ok) {
            alert(data.msg || 'No se pudo leer el log.');
            return;
        }
        if (pre) pre.textContent = data.contenido || '(vacío)';
        if (box) box.style.display = '';
        if (meta) {
            const bytes = Number(data.bytes) || 0;
            meta.textContent = bytes > 0
                ? `${(bytes / 1024).toFixed(1)} KB · ${data.ruta || 'core/logs/mail.log'}`
                : `Vacío · ${data.ruta || 'core/logs/mail.log'}`;
        }
    } catch (err) {
        alert('Error al cargar el log de correo.');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    }
}

async function borrarMailLog() {
    if (!confirm('¿Borrar el log de correo? Esta acción no se puede deshacer.')) {
        return;
    }
    const btn = document.getElementById('btn-smtp-log-borrar');
    const original = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Borrando…';
    }
    try {
        const formData = new FormData();
        formData.append('action', 'mail_log_clear');
        const res = await adminFetch(API_CONFIG, { method: 'POST', body: formData });
        const data = await res.json();
        alert(data.msg || (data.ok ? 'Log borrado.' : 'No se pudo borrar.'));
        if (data.ok) {
            const pre = document.getElementById('smtp-log-contenido');
            const meta = document.getElementById('smtp-log-meta');
            const box = document.getElementById('smtp-log-box');
            if (pre) pre.textContent = '(vacío)';
            if (meta) meta.textContent = 'Vacío · core/logs/mail.log';
            if (box) box.style.display = '';
        }
    } catch (err) {
        alert('Error al borrar el log de correo.');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    }
}

document.getElementById('btn-smtp-log-ver')?.addEventListener('click', verMailLog);
document.getElementById('btn-smtp-log-borrar')?.addEventListener('click', borrarMailLog);

function initConfigTabs() {
    const tabs = document.querySelectorAll('.config-tab');
    const panels = document.querySelectorAll('.config-tab-panel');
    if (!tabs.length) return;

    const formActions = document.getElementById('config-form-actions');

    tabs.forEach((btn) => {
        btn.addEventListener('click', () => {
            const tab = btn.getAttribute('data-tab');
            tabs.forEach((t) => {
                const active = t === btn;
                t.classList.toggle('active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            panels.forEach((panel) => {
                panel.classList.toggle('active', panel.id === 'tab-panel-' + tab);
            });
            // Guardar principal no aplica a Mantenimiento, QR del sitio ni CEO (formulario propio).
            if (formActions) {
                formActions.style.display = (tab === 'mantenimiento' || tab === 'qr-sitio' || tab === 'ceo') ? 'none' : '';
            }
            if (tab === 'qr-sitio') {
                renderConfigQrSitio();
            }
            if (tab === 'ceo') {
                cargarCeoEstado();
            }
        });
    });
}

function getConfigSiteUrl() {
    const raw = String(document.getElementById('url_web')?.value || '').trim().replace(/\/+$/, '');
    if (/^https?:\/\//i.test(raw)) return raw + '/';
    if (raw) return 'https://' + raw.replace(/^\/+/, '') + '/';
    return String(window.location.origin || '').replace(/\/+$/, '') + '/';
}

function getConfigSiteTitle() {
    return String(document.getElementById('titulo_web')?.value || '').trim() || 'Chincha.pe';
}

function setConfigQrHint(text, ok) {
    const hint = document.getElementById('config-qr-sitio-hint');
    if (!hint) return;
    if (!text) {
        hint.hidden = true;
        hint.textContent = '';
        return;
    }
    hint.hidden = false;
    hint.textContent = text;
    hint.style.color = ok ? '#047857' : '#b91c1c';
    setTimeout(() => {
        hint.hidden = true;
    }, 2500);
}

function renderConfigQrSitio() {
    const box = document.getElementById('config-qr-sitio-canvas');
    const urlEl = document.getElementById('config-qr-sitio-url');
    if (!box) return;
    const url = getConfigSiteUrl();
    if (urlEl) {
        urlEl.innerHTML = url
            ? ('<a href="' + esc(url) + '" target="_blank" rel="noopener noreferrer">' + esc(url) + '</a>')
            : 'Define la URL canónica en Identidad.';
    }
    box.innerHTML = '';
    if (!url) {
        box.innerHTML = '<p class="form-hint">Falta la URL del sitio.</p>';
        return;
    }
    if (typeof QRCode === 'undefined') {
        box.innerHTML = '<p class="form-hint">No se pudo cargar el generador de QR.</p>';
        return;
    }
    // eslint-disable-next-line no-new
    new QRCode(box, {
        text: url,
        width: 256,
        height: 256,
        colorDark: '#111111',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M,
    });
}

function downloadConfigQrSitio() {
    const box = document.getElementById('config-qr-sitio-canvas');
    const el = box ? (box.querySelector('canvas') || box.querySelector('img')) : null;
    if (!el) {
        setConfigQrHint('Genera el QR primero.', false);
        return;
    }
    let dataUrl = '';
    if (el.tagName === 'CANVAS') dataUrl = el.toDataURL('image/png');
    else if (el.tagName === 'IMG') dataUrl = el.src;
    if (!dataUrl) return;
    const a = document.createElement('a');
    a.href = dataUrl;
    a.download = 'chincha-sitio-qr.png';
    document.body.appendChild(a);
    a.click();
    a.remove();
}

function copyConfigQrSitioUrl() {
    const url = getConfigSiteUrl();
    if (!url) {
        setConfigQrHint('No hay URL para copiar.', false);
        return;
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(() => setConfigQrHint('Enlace copiado.', true))
            .catch(() => setConfigQrHint('No se pudo copiar.', false));
        return;
    }
    setConfigQrHint('No se pudo copiar.', false);
}

function openConfigQrSitioModal() {
    if (typeof window.openAfiliadoQr !== 'function') {
        setConfigQrHint('No se pudo abrir el modal QR.', false);
        return;
    }
    window.openAfiliadoQr({
        nombre: getConfigSiteTitle(),
        url: getConfigSiteUrl(),
        fileBase: 'chincha-sitio',
        lead: 'Escanea este código para abrir el sitio',
        shareLabel: 'Visita ',
    });
}

function initConfigQrSitio() {
    document.getElementById('config-qr-sitio-refresh')?.addEventListener('click', renderConfigQrSitio);
    document.getElementById('config-qr-sitio-download')?.addEventListener('click', downloadConfigQrSitio);
    document.getElementById('config-qr-sitio-print')?.addEventListener('click', () => {
        openConfigQrSitioModal();
        setTimeout(() => window.print(), 400);
    });
    document.getElementById('config-qr-sitio-copy')?.addEventListener('click', copyConfigQrSitioUrl);
    document.getElementById('config-qr-sitio-modal')?.addEventListener('click', openConfigQrSitioModal);
    document.getElementById('url_web')?.addEventListener('change', () => {
        if (document.getElementById('tab-panel-qr-sitio')?.classList.contains('active')) {
            renderConfigQrSitio();
        }
    });
}

async function cargarMantenimientoConteos() {
    const cont = document.getElementById('mant-lista');
    if (!cont) return;
    try {
        const res = await fetch(`${API_CONFIG}?action=mantenimiento_conteo`);
        const data = await res.json();
        if (!data.ok || !Array.isArray(data.dominios)) {
            cont.innerHTML = '<p class="form-hint">No se pudieron cargar los dominios.</p>';
            return;
        }
        cont.innerHTML = data.dominios.map((d) => {
            const conteo = d.conteo === null || typeof d.conteo === 'undefined'
                ? 'n/d'
                : `${d.conteo} registro${d.conteo === 1 ? '' : 's'}`;
            const aiNota = d.reinicia_ai ? '' : ' <em>(sin reinicio de ID)</em>';
            return `<div class="mant-card">
                <div class="mant-card__head">
                    <span class="mant-card__title">${esc(d.label)}</span>
                    <span class="mant-card__count">${esc(conteo)}</span>
                </div>
                <p class="mant-card__note">${esc(d.nota || '')}${aiNota}</p>
                <button type="button" class="btn danger" data-dominio="${esc(d.clave)}" data-label="${esc(d.label)}">
                    <i class="fas fa-trash-alt"></i> Limpiar
                </button>
            </div>`;
        }).join('');
    } catch (err) {
        cont.innerHTML = '<p class="form-hint">Error al cargar los dominios.</p>';
    }
}

async function limpiarDominio(btn) {
    const dominio = btn.getAttribute('data-dominio');
    const label = btn.getAttribute('data-label') || dominio;
    if (!dominio) return;

    if (!confirm(`Vas a BORRAR permanentemente los datos de "${label}". Esta acción no se puede deshacer.\n\n¿Deseas continuar?`)) {
        return;
    }
    const typed = prompt(`Para confirmar el borrado de "${label}", escribe BORRAR (en mayúsculas):`);
    if (typed === null) return;
    if (typed.trim() !== 'BORRAR') {
        alert('Confirmación incorrecta. No se borró nada.');
        return;
    }

    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Limpiando…';
    try {
        const formData = new FormData();
        formData.append('action', 'mantenimiento_limpiar');
        formData.append('dominio', dominio);
        formData.append('confirmacion', typed.trim());
        const res = await adminFetch(API_CONFIG, { method: 'POST', body: formData });
        const data = await res.json();
        alert(data.msg || (data.ok ? 'Limpieza completada.' : 'No se pudo completar la limpieza.'));
    } catch (err) {
        alert('Error al ejecutar la limpieza.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = original;
        cargarMantenimientoConteos();
    }
}

function initMantenimiento() {
    const cont = document.getElementById('mant-lista');
    if (!cont) return;
    cont.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-dominio]');
        if (btn) limpiarDominio(btn);
    });
    cargarMantenimientoConteos();
}

function ceoSetMsg(text, ok) {
    const el = document.getElementById('ceo-msg');
    if (!el) return;
    el.textContent = text || '';
    el.style.color = ok ? '#047857' : '#b91c1c';
}

function ceoFillForm(contenido) {
    const c = contenido || {};
    const setVal = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.value = v == null ? '' : String(v);
    };
    setVal('ceo-nombre', c.nombre);
    setVal('ceo-lead', c.lead);
    setVal('ceo-lead-destacado', c.lead_destacado);
    setVal('ceo-intro', c.intro);
    setVal('ceo-intro-destacado', c.intro_destacado);
    setVal('ceo-chip-1', c.chip1);
    setVal('ceo-chip-2', c.chip2);
    setVal('ceo-chip-3', c.chip3);
}

function ceoCollectPayload() {
    return {
        nombre: document.getElementById('ceo-nombre')?.value || '',
        lead: document.getElementById('ceo-lead')?.value || '',
        lead_destacado: document.getElementById('ceo-lead-destacado')?.value || '',
        intro: document.getElementById('ceo-intro')?.value || '',
        intro_destacado: document.getElementById('ceo-intro-destacado')?.value || '',
        chip1: document.getElementById('ceo-chip-1')?.value || '',
        chip2: document.getElementById('ceo-chip-2')?.value || '',
        chip3: document.getElementById('ceo-chip-3')?.value || '',
    };
}

function ceoRenderGaleria(items) {
    const grid = document.getElementById('ceo-galeria-grid');
    if (!grid) return;
    const list = Array.isArray(items) ? items : [];
    grid.innerHTML = list.map((item) => {
        const archivo = esc(item.archivo || '');
        const url = esc(item.url || '');
        return '<div class="admin-galeria__thumb" data-archivo="' + archivo + '">' +
            '<img src="' + url + '" alt="">' +
            '<button type="button" class="admin-media-clear" data-archivo="' + archivo + '" aria-label="Eliminar" title="Quitar">&times;</button>' +
            '</div>';
    }).join('');
    grid.querySelectorAll('.admin-media-clear').forEach((btn) => {
        btn.addEventListener('click', () => {
            const archivo = btn.getAttribute('data-archivo') || '';
            if (!archivo) return;
            ceoEliminarGaleria(archivo);
        });
    });
}

async function cargarCeoEstado() {
    const form = document.getElementById('form-ceo');
    if (!form) return;
    try {
        const res = await fetch(`${API_CONFIG}?action=ceo_get`);
        const data = await res.json();
        if (!data.ok) {
            ceoSetMsg(data.msg || 'No se pudo cargar el CEO.', false);
            return;
        }
        ceoFillForm(data.contenido || {});
        ceoRenderGaleria(data.galeria || []);
        if (data.perfil_url && typeof AdminMediaTile !== 'undefined') {
            const cont = document.getElementById('ceo-perfil-media');
            if (cont) {
                AdminMediaTile.update(cont, data.perfil_url, {
                    urlPrefix: '',
                    emptyMarkers: ['imagen-no-disponible'],
                });
            }
        }
        form.dataset.loaded = '1';
        ceoSetMsg('', true);
    } catch (err) {
        ceoSetMsg('Error al cargar datos del CEO.', false);
    }
}

async function ceoSubirPerfil(file) {
    if (!file) return;
    if (file.size > 5 * 1024 * 1024) {
        ceoSetMsg('La imagen no debe superar 5 MB.', false);
        const cont = document.getElementById('ceo-perfil-media');
        if (cont && typeof AdminMediaTile !== 'undefined') AdminMediaTile.clear(cont);
        return;
    }
    const fd = new FormData();
    fd.append('action', 'ceo_perfil_subir');
    fd.append('perfil', file);
    try {
        const res = await adminFetch(API_CONFIG, { method: 'POST', body: fd });
        const data = await res.json();
        ceoSetMsg(data.msg || (data.ok ? 'Perfil actualizado.' : 'No se pudo subir.'), !!data.ok);
        if (data.ok && data.url && typeof AdminMediaTile !== 'undefined') {
            const cont = document.getElementById('ceo-perfil-media');
            if (cont) {
                AdminMediaTile.update(cont, data.url, { urlPrefix: '' });
            }
            const input = document.getElementById('ceo-perfil-input');
            if (input) input.value = '';
        }
    } catch (err) {
        ceoSetMsg('Error al subir la foto de perfil.', false);
    }
}

async function ceoSubirGaleria(files) {
    if (!files || !files.length) return;
    const fd = new FormData();
    fd.append('action', 'ceo_galeria_subir');
    Array.prototype.forEach.call(files, (f) => {
        fd.append('galeria[]', f);
    });
    try {
        const res = await adminFetch(API_CONFIG, { method: 'POST', body: fd });
        const data = await res.json();
        ceoSetMsg(data.msg || (data.ok ? 'Fotos subidas.' : 'No se pudieron subir.'), !!data.ok);
        if (data.ok) {
            ceoRenderGaleria(data.galeria || []);
            const input = document.getElementById('ceo-galeria-files');
            if (input) input.value = '';
        }
    } catch (err) {
        ceoSetMsg('Error al subir fotos de la galería.', false);
    }
}

async function ceoEliminarGaleria(archivo) {
    if (!window.confirm('¿Eliminar esta foto de la galería?')) return;
    const fd = new FormData();
    fd.append('action', 'ceo_galeria_eliminar');
    fd.append('archivo', archivo);
    try {
        const res = await adminFetch(API_CONFIG, { method: 'POST', body: fd });
        const data = await res.json();
        ceoSetMsg(data.msg || (data.ok ? 'Foto eliminada.' : 'No se pudo eliminar.'), !!data.ok);
        if (data.ok) ceoRenderGaleria(data.galeria || []);
    } catch (err) {
        ceoSetMsg('Error al eliminar la foto.', false);
    }
}

function initCeo() {
    const form = document.getElementById('form-ceo');
    if (!form) return;

    const perfilCont = document.getElementById('ceo-perfil-media');
    if (perfilCont && typeof AdminMediaTile !== 'undefined') {
        AdminMediaTile.bind(perfilCont, {
            onChange(file) {
                if (file) ceoSubirPerfil(file);
            },
            onClear() {
                // No borrar el archivo del servidor al quitar preview local.
            },
        });
    }

    if (typeof AdminMediaTile !== 'undefined' && typeof AdminMediaTile.wireGaleriaAdd === 'function') {
        AdminMediaTile.wireGaleriaAdd('ceo-galeria-add', 'ceo-galeria-files');
    } else {
        const addBtn = document.getElementById('ceo-galeria-add');
        const filesInput = document.getElementById('ceo-galeria-files');
        if (addBtn && filesInput) {
            addBtn.addEventListener('click', () => filesInput.click());
        }
    }
    document.getElementById('ceo-galeria-files')?.addEventListener('change', function () {
        ceoSubirGaleria(this.files);
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = ceoCollectPayload();
        const fd = new FormData();
        fd.append('action', 'ceo_save');
        Object.keys(payload).forEach((k) => {
            fd.append(k, payload[k]);
        });
        const btn = document.getElementById('ceo-btn-guardar');
        if (btn) btn.disabled = true;
        try {
            const res = await adminFetch(API_CONFIG, { method: 'POST', body: fd });
            const data = await res.json();
            ceoSetMsg(data.msg || (data.ok ? 'Guardado.' : 'No se pudo guardar.'), !!data.ok);
            if (data.ok && data.contenido) {
                ceoFillForm(data.contenido);
            }
        } catch (err) {
            ceoSetMsg('Error al guardar textos del CEO.', false);
        } finally {
            if (btn) btn.disabled = false;
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    bindMediaTiles();
    initConfigTabs();
    initConfigQrSitio();
    initMantenimiento();
    initCeo();
    cargarConfiguracion();
});

})();
