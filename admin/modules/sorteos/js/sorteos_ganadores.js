(function () {
'use strict';

const API_GANADORES = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/sorteos_ganadores_model.php')
    : '/admin/modules/sorteos/models/sorteos_ganadores_model.php';
const idSorteo = new URLSearchParams(window.location.search).get('id');
let ganadorFotoMedia = null;

function getGanadorFotoMedia() {
    return document.getElementById('ganador-foto-media');
}

function esc(str) {
    if (typeof escapeHtml === 'function') return escapeHtml(str);
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function adminEmptyRender(el, icon, message) {
  if (!el) return;
  if (typeof AdminEmptyState !== 'undefined') AdminEmptyState.render(el, { icon: icon, message: message });
  else el.innerHTML = '<div style="text-align:center;">' + esc(message) + '</div>';
}

function ganadorFotoUrl(raw) {
    const u = String(raw || '').trim();
    if (!u) return '/img/no-image.png';
    if (/^https?:\/\//i.test(u)) return u;
    return '/' + u.replace(/^\/+/, '');
}

async function listarFotos() {
    const contenedor = document.getElementById('listado-ganadores');
    contenedor.innerHTML = '<p>Cargando fotos...</p>';
    
    try {
        const res = await fetch(`${API_GANADORES}?action=list&id_sorteo=${encodeURIComponent(idSorteo || '')}`, { credentials: 'same-origin' });
        const json = await res.json();
        
        contenedor.innerHTML = '';
        if (!json.data || json.data.length === 0) {
            adminEmptyRender(contenedor, 'fas fa-folder-open', 'No hay fotos registradas para este sorteo.');
            return;
        }

        json.data.forEach(f => {
            const div = document.createElement('div');
            div.className = 'card-ganador';
            div.innerHTML = `
                <button type="button" class="btn-del-foto" data-action="eliminar-foto" data-id="${esc(f.id_foto)}" title="Eliminar"><i class="fas fa-trash"></i></button>
                <img src="${esc(ganadorFotoUrl(f.url_foto))}" alt="Ganador">
            `;
            contenedor.appendChild(div);
        });
    } catch (e) {
        adminEmptyRender(contenedor, 'fas fa-circle-exclamation', 'Error al cargar la galería.');
    }
}

async function eliminarFoto(id) {
    if (!confirm('¿Seguro que deseas eliminar esta foto de ganador?')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id_foto', String(id));

    await fetch(API_GANADORES, { method: 'POST', body: formData, credentials: 'same-origin' });
    listarFotos();
}

document.addEventListener('DOMContentLoaded', () => {
    ganadorFotoMedia = getGanadorFotoMedia();
    if (ganadorFotoMedia && typeof AdminMediaTile !== 'undefined') {
        AdminMediaTile.bind(ganadorFotoMedia);
    }

    listarFotos();

    document.getElementById('form-ganadores')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        formData.append('action', 'upload');

        const btn = e.target.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        try {
            const res = await fetch(API_GANADORES, { method: 'POST', body: formData, credentials: 'same-origin' });
            const json = await res.json();
            if (json.ok) {
                e.target.reset();
                if (ganadorFotoMedia && typeof AdminMediaTile !== 'undefined') {
                    AdminMediaTile.clear(ganadorFotoMedia);
                }
                listarFotos();
            } else {
                alert(json.msg);
            }
        } catch (error) {
            alert('Error de conexión');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-upload"></i> Subir foto';
        }
    });

    document.getElementById('listado-ganadores')?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-action="eliminar-foto"]');
        if (!btn) return;
        const id = parseInt(btn.dataset.id || '0', 10);
        if (!id) return;
        await eliminarFoto(id);
    });
});
})();
