(function () {
  'use strict';
  const cfg = window.ENC_PUBLIC || {};
  const root = document.getElementById('enc-detalle');
  const form = document.getElementById('enc-form-public');
  const msgEl = document.getElementById('enc-msg');
  const resBox = document.getElementById('enc-resultados');

  function showMsg(text, ok) {
    if (!msgEl) return;
    msgEl.textContent = text;
    msgEl.className = 'enc-msg ' + (ok ? 'enc-msg--ok' : 'enc-msg--err');
    msgEl.style.display = 'block';
  }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function renderResultados(data) {
    if (!resBox || !data) return;
    resBox.hidden = false;
    const preguntas = data.preguntas || [];
    resBox.innerHTML = '<h2>Resultados</h2><p>Total de respuestas: <strong>' + esc(data.total_respuestas || 0) + '</strong></p>' +
      preguntas.map((p) => {
        let inner = '';
        if (p.opciones && p.opciones.length) {
          inner = '<ul>' + p.opciones.map((o) =>
            `<li>${esc(o.texto)}: <strong>${esc(o.votos)}</strong> (${esc(o.pct)}%)</li>`
          ).join('') + '</ul>';
        } else if (p.tipo === 'escala') {
          inner = `<p>Promedio: <strong>${p.promedio != null ? esc(p.promedio) : '—'}</strong></p>`;
        } else if (p.tipo === 'si_no') {
          inner = `<p>Sí: <strong>${esc(p.si)}</strong> · No: <strong>${esc(p.no)}</strong></p>`;
        } else {
          inner = '<p>Respuestas de texto (solo resumen en admin).</p>';
        }
        return `<div class="enc-result-block"><h3>${esc(p.enunciado)}</h3>${inner}</div>`;
      }).join('');
  }

  async function loadResultadosIfNeeded() {
    if (!root || !resBox) return;
    if (root.getAttribute('data-mostrar') !== '1') return;
    if (root.getAttribute('data-ya') !== '1') return;
    const slug = root.getAttribute('data-slug');
    try {
      const r = await fetch((cfg.api || '') + '?action=resultados&slug=' + encodeURIComponent(slug), { credentials: 'same-origin' });
      const j = await r.json();
      if (j.ok) renderResultados(j.data);
    } catch (e) { /* ignore */ }
  }

  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const items = [];
      form.querySelectorAll('.enc-q').forEach((fs) => {
        const qid = Number(fs.getAttribute('data-id'));
        const tipo = fs.getAttribute('data-tipo');
        const item = { id_pregunta: qid };
        if (tipo === 'opcion_unica') {
          const sel = fs.querySelector('input[type="radio"]:checked');
          if (sel) item.id_opcion = Number(sel.value);
        } else if (tipo === 'opcion_multiple') {
          item.id_opciones = Array.from(fs.querySelectorAll('input[type="checkbox"]:checked')).map((c) => Number(c.value));
        } else if (tipo === 'escala') {
          const sel = fs.querySelector('input[type="radio"]:checked');
          if (sel) item.valor_numero = Number(sel.value);
        } else if (tipo === 'si_no') {
          const sel = fs.querySelector('input[type="radio"]:checked');
          if (sel) item.valor_texto = sel.value;
        } else {
          const inp = fs.querySelector('textarea, input[type="text"]');
          if (inp) item.valor_texto = inp.value;
        }
        items.push(item);
      });

      const fd = new FormData();
      fd.append('action', 'enviar');
      fd.append('csrf_token', cfg.csrf || form.querySelector('[name="csrf_token"]').value);
      fd.append('id_encuesta', form.querySelector('[name="id_encuesta"]').value);
      fd.append('items', JSON.stringify(items));

      try {
        const r = await fetch(cfg.api, { method: 'POST', body: fd, credentials: 'same-origin' });
        const j = await r.json();
        showMsg(j.msg || (j.ok ? 'Enviado' : 'Error'), !!j.ok);
        if (j.ok) {
          form.style.display = 'none';
          if (j.resultados) renderResultados(j.resultados);
          else if (root) root.setAttribute('data-ya', '1');
        } else if (j.login) {
          window.location.href = '/login?redir=' + encodeURIComponent('encuesta/' + (root?.getAttribute('data-slug') || ''));
        }
      } catch (err) {
        showMsg('Error de conexión', false);
      }
    });
  }

  loadResultadosIfNeeded();
})();
