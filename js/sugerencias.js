document.addEventListener('DOMContentLoaded', () => {
  initSugerenciasForm();
});

function initSugerenciasForm() {
  const form = document.getElementById('form-sugerencias');
  const statusDiv = document.getElementById('form-status');
  const captchaImg = document.getElementById('captcha-img');
  const btnRefresh = document.getElementById('btn-refresh-captcha');
  const celular = document.getElementById('celular');
  const mediaContainer = document.getElementById('sug-imagen-media')
    || document.querySelector('#form-sugerencias [data-admin-media]');

  if (!form || !statusDiv || !captchaImg || !btnRefresh) return;

  if (mediaContainer && typeof AdminMediaTile !== 'undefined') {
    AdminMediaTile.bind(mediaContainer, {
      onChange: function (file, input, container) {
        if (file && file.size > 5 * 1024 * 1024) {
          alert('La imagen no debe superar 5 MB.');
          AdminMediaTile.clear(container);
        }
      },
    });
  }

  btnRefresh.addEventListener('click', () => {
    captchaImg.src = '/includes/captcha.php?t=' + Date.now();
  });

  if (celular) {
    celular.addEventListener('input', () => {
      celular.value = celular.value.replace(/[^\d+]/g, '').slice(0, 15);
    });
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const btnSubmit = document.getElementById('sugerencias-btn-enviar') || form.querySelector('button[type="submit"]');
    const originalText = btnSubmit ? btnSubmit.textContent : '';
    if (btnSubmit) {
      btnSubmit.disabled = true;
      btnSubmit.textContent = 'Enviando…';
    }
    statusDiv.style.display = 'none';
    statusDiv.className = 'alert';

    try {
      const formData = new FormData(form);
      const res = await fetch('/models/sugerencias_model.php', {
        method: 'POST',
        body: formData,
      });
      const json = await res.json();

      statusDiv.textContent = json.msg || (json.ok ? 'Enviado.' : 'No se pudo enviar.');
      statusDiv.style.display = 'block';

      if (json.ok) {
        statusDiv.classList.add('ok');
        form.reset();
        if (mediaContainer && typeof AdminMediaTile !== 'undefined') {
          AdminMediaTile.clear(mediaContainer);
        }
        const tipo = document.getElementById('tipo');
        if (tipo) tipo.value = 'sugerencia';
      } else {
        statusDiv.classList.add('err');
      }
      captchaImg.src = '/includes/captcha.php?t=' + Date.now();
    } catch (err) {
      console.error(err);
      statusDiv.textContent = 'Ocurrió un error de conexión. Intente nuevamente.';
      statusDiv.style.display = 'block';
      statusDiv.classList.add('err');
      captchaImg.src = '/includes/captcha.php?t=' + Date.now();
    } finally {
      if (btnSubmit) {
        btnSubmit.disabled = false;
        btnSubmit.textContent = originalText || 'Enviar sugerencia';
      }
    }
  });
}
