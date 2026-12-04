// js/eventos_public.js

function eventoPublicCsrfToken() {
    if (typeof window !== 'undefined' && window.CSRF_TOKEN) return window.CSRF_TOKEN;
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function escEvtPublic(str) {
    if (typeof escapeHtml === 'function') return escapeHtml(str);
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const codigo = urlParams.get('c');

    if (!codigo) {
        window.location.href = 'index.php';
        return;
    }

    cargarEventoPublico(codigo);

    document.getElementById('close-modal-regalo')?.addEventListener('click', () => {
        document.getElementById('modal-regalo').style.display = 'none';
    });

    document.getElementById('regalos-grid')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-regalo-action="abrir"]');
        if (!btn) return;
        const id = parseInt(btn.getAttribute('data-id-lista') || '0', 10);
        const nombre = btn.getAttribute('data-nombre') || '';
        if (id) abrirModalRegalo(id, nombre);
    });

    document.getElementById('form-confirmar-regalo')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        fd.append('accion', 'realizar_regalo');
        const tokenRegalo = eventoPublicCsrfToken();
        if (tokenRegalo && !fd.has('csrf_token')) fd.append('csrf_token', tokenRegalo);

        try {
            const res = await fetch('models/evento.php', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.ok) {
                alert(json.msg);
                location.reload();
            } else {
                alert(json.msg);
            }
        } catch (err) {
            console.error(err);
        }
    });
});

async function cargarEventoPublico(codigo) {
    try {
        const res = await fetch(`models/evento.php?accion=ver_publico&codigo=${codigo}`);
        const json = await res.json();

        document.getElementById('evento-loader').style.display = 'none';

        if (!json.ok) {
            mostrarError(json.error_type, json.msg, codigo);
            return;
        }

        renderEvento(json.evento, json.regalos, json.usuario_logueado);
    } catch (err) {
        console.error(err);
        mostrarError('error', 'Error al cargar el evento');
    }
}

function renderEvento(evt, regalos, isLogged) {
    document.getElementById('evento-public-content').style.display = 'block';

    document.getElementById('evt-banner').style.backgroundImage = `url('${evt.url_imagen_portada}')`;
    document.getElementById('evt-titulo').textContent = evt.titulo;
    document.getElementById('evt-fecha').textContent = evt.fecha_evento;

    document.getElementById('evt-descripcion').innerHTML = evt.descripcion.replace(/\n/g, '<br>');
    document.getElementById('evt-organizador').textContent = `${evt.nombres} ${evt.apellidos}`;

    const grid = document.getElementById('regalos-grid');
    grid.innerHTML = '';

    if (regalos.length === 0) {
        grid.innerHTML = typeof buildSectionEmptyBlock === 'function'
            ? buildSectionEmptyBlock('No hay regalos en la lista.', 'fa-solid fa-gift')
            : '<p>No hay regalos en la lista.</p>';
        return;
    }

    regalos.forEach((r) => {
        const div = document.createElement('div');
        const esRegalado = r.estado_regalo === 'regalado';
        div.className = `regalo-card ${esRegalado ? 'regalado' : ''}`;

        let btnHtml = '';
        if (esRegalado) {
            btnHtml = '<button type="button" class="btn btn-secondary btn-block" disabled>No disponible</button>';
        } else if (isLogged) {
            btnHtml = `<button type="button" class="btn btn-primary btn-block" data-regalo-action="abrir" data-id-lista="${r.id_lista}" data-nombre="${escEvtPublic(r.nombre || '')}">Regalar</button>`;
        } else {
            btnHtml = `<a href="login.php?redir=eventos.php?c=${encodeURIComponent(evt.codigo_corto)}" class="btn btn-outline-primary btn-block">Inicia sesión</a>`;
        }

        div.innerHTML = `
            <div class="regalo-img">
                <img src="${escEvtPublic(r.url_imagen || '')}">
                ${esRegalado ? '<div class="badge-overlay">YA REGALADO</div>' : ''}
            </div>
            <div class="regalo-details">
                <h4>${escEvtPublic(r.nombre || '')}</h4>
                <p class="price">S/ ${parseFloat(r.precio).toFixed(2)}</p>
                ${btnHtml}
            </div>
        `;
        grid.appendChild(div);
    });
}

function mostrarError(type, msg, codigo) {
    const box = document.getElementById('evento-error');
    const title = document.getElementById('error-title');
    const txt = document.getElementById('error-msg');
    const btn = document.getElementById('btn-error-action');

    box.style.display = 'block';
    txt.textContent = msg;

    if (type === 'auth_required') {
        title.textContent = 'Acceso Restringido';
        btn.textContent = 'Iniciar Sesión';
        btn.href = `login.php?redir=eventos.php?c=${codigo}`;
    } else {
        title.textContent = 'Aviso';
        btn.textContent = 'Volver al Inicio';
        btn.href = 'index.php';
    }
}

function abrirModalRegalo(id, nombre) {
    document.getElementById('modal-id-lista').value = id;
    document.getElementById('modal-prod-name').textContent = nombre;
    document.getElementById('modal-regalo').style.display = 'flex';
}
