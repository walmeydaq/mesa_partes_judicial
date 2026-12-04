const API = document.body.dataset.apiUrl || '/admin/modules/sorteos/models/sorteos_model.php';
const idSorteo = parseInt(document.body.dataset.idSorteo || '0', 10);

async function cargarElegibles() {
    const res = await fetch(`${API}?action=count_elegibles&id_sorteo=${idSorteo}`);
    const json = await res.json();
    if (json.ok) {
        document.getElementById('count-elegibles').textContent = String(json.total);
    }
}

async function cargarPremiosEHistorial() {
    const res = await fetch(`${API}?action=draw_history&id_sorteo=${idSorteo}`);
    const json = await res.json();
    if (!json.ok) return;
    const sel = document.getElementById('select-premio');
    (json.premios || []).forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.id_premio;
        opt.textContent = p.nombre;
        sel.appendChild(opt);
    });
    renderHistorial(json.historial || []);
}

function renderHistorial(items) {
    const ul = document.getElementById('historial-list');
    ul.innerHTML = items.map(h => `
        <li><strong>${h.codigo_ticket}</strong> — ${h.nombres || ''} ${h.apellidos || ''}
        ${h.premio_nombre ? `<br><small>${h.premio_nombre}</small>` : ''}</li>
    `).join('') || '<li>Sin sorteos aún</li>';
}

function animarShuffle(callback) {
    const wrap = document.getElementById('animacion');
    const display = document.getElementById('shuffle-display');
    const panel = document.getElementById('ganador-panel');
    panel.hidden = true;
    wrap.hidden = false;
    wrap.classList.add('shuffling');
    let n = 0;
    const iv = setInterval(() => {
        display.textContent = 'TK' + String(Math.floor(Math.random() * 9999999)).padStart(7, '0');
        n++;
        if (n > 35) {
            clearInterval(iv);
            wrap.classList.remove('shuffling');
            callback();
        }
    }, 80);
}

document.getElementById('btn-sortear')?.addEventListener('click', async () => {
    const btn = document.getElementById('btn-sortear');
    btn.disabled = true;
    const idPremio = parseInt(document.getElementById('select-premio').value, 10) || 0;
    animarShuffle(async () => {
        try {
            const fd = new FormData();
            fd.append('action', 'draw_random');
            fd.append('id_sorteo', String(idSorteo));
            fd.append('id_premio', String(idPremio));
            const res = await fetch(API, { method: 'POST', body: fd });
            const json = await res.json();
            if (!json.ok) {
                alert(json.msg || 'Error');
                document.getElementById('animacion').hidden = false;
                document.getElementById('shuffle-display').textContent = '—';
            } else {
                const g = json.ganador;
                document.getElementById('animacion').hidden = true;
                const panel = document.getElementById('ganador-panel');
                panel.hidden = false;
                document.getElementById('ganador-nombre').textContent =
                    `${g.nombres || ''} ${g.apellidos || ''}`.trim();
                document.getElementById('ganador-ticket').textContent = g.codigo_ticket || '';
                document.getElementById('ganador-dni').textContent = g.dni ? `DNI: ${g.dni}` : '';
            }
            await cargarElegibles();
            await cargarPremiosEHistorial();
        } catch (e) {
            alert('Error de conexión');
        }
        btn.disabled = false;
    });
});

document.addEventListener('DOMContentLoaded', () => {
    cargarElegibles();
    cargarPremiosEHistorial();
});
