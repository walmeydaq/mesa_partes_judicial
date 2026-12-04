document.addEventListener('DOMContentLoaded', () => {
    const grid = document.getElementById('ganadores-fotos-grid');
    const tituloHeader = document.getElementById('sorteo-titulo');
    const esc = (s) => (typeof escapeHtml === 'function' ? escapeHtml(s) : String(s == null ? '' : s));

    function fotoUrl(raw) {
        const u = String(raw || '').trim();
        if (!u) return '/img/no-image.png';
        if (/^https?:\/\//i.test(u)) return u;
        return '/' + u.replace(/^\/+/, '');
    }

    const urlParams = new URLSearchParams(window.location.search);
    const token = urlParams.get('token');

    if (!token) {
        grid.innerHTML = '<p class="ganadores-panel__empty">Error: token de sorteo no válido.</p>';
        return;
    }

    fetch(`/models/ver_ganadores_model.php?token=${encodeURIComponent(token)}`)
        .then((res) => res.json())
        .then((data) => {
            if (!data.ok) {
                grid.innerHTML = `<p class="ganadores-panel__empty">${esc(data.msg)}</p>`;
                return;
            }

            tituloHeader.textContent = data.titulo;

            if (!data.fotos || data.fotos.length === 0) {
                grid.innerHTML = `
                    <div class="ganadores-panel__empty">
                        <i class="fas fa-images" aria-hidden="true"></i>
                        <p>Aún no se han subido fotos de los ganadores para este sorteo.</p>
                    </div>`;
                return;
            }

            let html = '';
            data.fotos.forEach((f) => {
                const src = fotoUrl(f.url_foto);
                html += `
                <div class="ganador-card">
                    <img src="${esc(src)}" alt="Foto ganador" class="foto-ganador" data-zoom-src="${esc(src)}" role="button" tabindex="0">
                </div>`;
            });
            grid.innerHTML = html;
            grid.querySelectorAll('[data-zoom-src]').forEach((img) => {
                const open = () => window.open(img.getAttribute('data-zoom-src'), '_blank');
                img.addEventListener('click', open);
                img.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        open();
                    }
                });
            });
        })
        .catch((err) => {
            console.error('Error:', err);
            grid.innerHTML = '<p class="ganadores-panel__empty">Error al conectar con el servidor.</p>';
        });
});