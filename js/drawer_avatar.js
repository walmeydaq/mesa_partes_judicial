(function () {
  'use strict';

  const API_CUENTA = '/modules/cuenta/models/cuenta_model.php';

  function esAvatarPlaceholder(url) {
    if (!url) return true;
    const u = String(url).toLowerCase().replace(/\\/g, '/');
    return u.includes('default.jpg')
      || u.includes('default.webp')
      || u.includes('default.png')
      || u.includes('no-image')
      || u.endsWith('/img/usuarios/default')
      || u === 'img/usuarios/default'
      || u === '/img/usuarios/default';
  }

  function getAvatarInitialFromWrap(wrap) {
    if (!wrap) return '?';
    const fromData = wrap.getAttribute('data-avatar-initial');
    if (fromData) return fromData;
    const fromHeader = wrap.getAttribute('data-fallback-letter');
    if (fromHeader) return fromHeader;
    const existing = wrap.querySelector('.user-avatar-initial, .drawer-avatar--initial');
    if (existing && existing.textContent) return existing.textContent.trim();
    return '?';
  }

  function getAvatarContentRoot(wrap) {
    if (!wrap) return null;
    if (wrap.classList.contains('drawer-avatar-wrap')) {
      return wrap.querySelector('.drawer-avatar-circle') || wrap;
    }
    return wrap.querySelector('.avatar-circle') || wrap;
  }

  function setWrapAvatarMode(wrap, mode) {
    if (!wrap) return;
    const drawerCircle = wrap.classList.contains('drawer-avatar-wrap')
      ? wrap.querySelector('.drawer-avatar-circle')
      : null;
    if (drawerCircle) {
      drawerCircle.classList.toggle('drawer-avatar-wrap--photo', mode === 'photo');
      drawerCircle.classList.toggle('drawer-avatar-wrap--initial', mode === 'initial');
    }
    const circle = wrap.querySelector('.avatar-circle');
    if (circle) {
      circle.classList.toggle('avatar-circle--photo', mode === 'photo');
      circle.classList.toggle('avatar-circle--initial', mode === 'initial');
    }
  }

  function showAvatarInitialInWrap(wrap, initial) {
    if (!wrap) return;
    const letter = initial || getAvatarInitialFromWrap(wrap);

    wrap.querySelectorAll('img.user-avatar-img, img.drawer-avatar, img.header-user-avatar-img').forEach((img) => {
      img.classList.add('user-avatar-img--hidden', 'drawer-avatar--hidden');
      img.hidden = true;
    });

    setWrapAvatarMode(wrap, 'initial');

    let initialEl = wrap.querySelector('.user-avatar-initial, .drawer-avatar--initial');
    if (!initialEl) {
      initialEl = document.createElement('span');
      initialEl.className = wrap.classList.contains('drawer-avatar-wrap')
        ? 'drawer-avatar drawer-avatar--initial'
        : 'user-avatar-initial';
      const contentRoot = getAvatarContentRoot(wrap);
      if (contentRoot) contentRoot.appendChild(initialEl);
      else wrap.appendChild(initialEl);
    }
    initialEl.textContent = letter;
    initialEl.hidden = false;
    initialEl.removeAttribute('aria-hidden');
  }

  function showAvatarPhotoInWrap(wrap, bust) {
    if (!wrap) return;

    setWrapAvatarMode(wrap, 'photo');

    wrap.querySelectorAll('.user-avatar-initial, .drawer-avatar--initial').forEach((el) => {
      el.hidden = true;
      el.setAttribute('aria-hidden', 'true');
    });

    let img = wrap.querySelector('#user-avatar-img, #drawer-avatar-img, img.user-avatar-img, img.drawer-avatar:not(.drawer-avatar--initial)');
    if (!img) {
      img = document.createElement('img');
      img.className = wrap.classList.contains('drawer-avatar-wrap') ? 'drawer-avatar' : 'user-avatar-img';
      if (wrap.classList.contains('drawer-avatar-wrap')) img.id = 'drawer-avatar-img';
      else img.id = 'user-avatar-img';
      img.alt = wrap.classList.contains('drawer-avatar-wrap') ? 'Perfil' : 'Foto de perfil';
      const contentRoot = getAvatarContentRoot(wrap);
      if (contentRoot) contentRoot.appendChild(img);
      else wrap.appendChild(img);
    }
    img.src = bust;
    img.hidden = false;
    img.classList.remove('user-avatar-img--hidden', 'drawer-avatar--hidden');
  }

  function showAvatarUploadMessage(type, message) {
    const panelMsg = document.getElementById('panel-msg');
    if (panelMsg) {
      panelMsg.className = `panel-message ${type === 'success' ? 'success' : 'error'}`;
      panelMsg.textContent = message;
      panelMsg.style.display = 'block';
      return;
    }

    const drawerMsg = document.getElementById('drawer-photo-msg');
    if (drawerMsg) {
      drawerMsg.className = `drawer-photo-msg drawer-photo-msg--${type}`;
      drawerMsg.textContent = message;
      drawerMsg.hidden = false;
      window.clearTimeout(drawerMsg._hideTimer);
      drawerMsg._hideTimer = window.setTimeout(() => {
        drawerMsg.hidden = true;
      }, 4000);
    }
  }

  function actualizarAvataresEnPagina(publicUrl) {
    const hasPhoto = !esAvatarPlaceholder(publicUrl);
    const bust = hasPhoto
      ? `${publicUrl}${publicUrl.includes('?') ? '&' : '?'}t=${Date.now()}`
      : '';

    const panelWrap = document.querySelector('.user-panel-profile__avatar-wrap');
    if (panelWrap) {
      if (hasPhoto) showAvatarPhotoInWrap(panelWrap, bust);
      else showAvatarInitialInWrap(panelWrap);
    }

    const drawerWrap = document.querySelector('.drawer-avatar-wrap');
    if (drawerWrap) {
      if (hasPhoto) showAvatarPhotoInWrap(drawerWrap, bust);
      else showAvatarInitialInWrap(drawerWrap);
    }

    const headerAvatar = document.querySelector('.header-user-avatar');
    if (headerAvatar) {
      const initial = getAvatarInitialFromWrap(headerAvatar);
      if (hasPhoto) {
        headerAvatar.classList.add('header-user-avatar--photo');
        let headerImg = headerAvatar.querySelector('.header-user-avatar-img');
        if (!headerImg) {
          headerAvatar.textContent = '';
          headerImg = document.createElement('img');
          headerImg.className = 'header-user-avatar-img';
          headerImg.alt = '';
          headerImg.decoding = 'async';
          headerAvatar.appendChild(headerImg);
        }
        headerImg.src = bust;
        headerImg.hidden = false;
      } else {
        headerAvatar.classList.remove('header-user-avatar--photo');
        headerAvatar.querySelectorAll('.header-user-avatar-img').forEach((img) => img.remove());
        headerAvatar.textContent = initial;
      }
    }
  }

  function initAvatarPhotoUpload() {
    const input = document.getElementById('panel-foto-file');
    if (!input || input.dataset.bound === '1') return;

    const buttons = [
      document.getElementById('drawer-avatar-photo-btn'),
      document.getElementById('sidebar-avatar-photo-btn'),
    ].filter(Boolean);

    if (!buttons.length) return;

    input.dataset.bound = '1';

    buttons.forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', () => input.click());
    });

    input.addEventListener('change', async () => {
      const file = input.files && input.files[0];
      if (!file) return;

      const csrf = document.getElementById('panel-foto-csrf')?.value
        || document.getElementById('sidebar-logout')?.getAttribute('data-csrf')
        || window.CSRF_TOKEN
        || '';

      buttons.forEach((btn) => {
        btn.disabled = true;
        btn.classList.add('is-uploading');
      });

      try {
        const formData = new FormData();
        formData.append('foto', file);
        formData.append('action', 'foto_update');
        formData.append('csrf_token', csrf);

        const res = await fetch(API_CUENTA, { method: 'POST', body: formData });
        const json = await res.json();
        showAvatarUploadMessage(
          json.ok ? 'success' : 'error',
          json.msg || (json.ok ? 'Foto actualizada.' : 'No se pudo subir la foto.')
        );
        if (json.ok) {
          actualizarAvataresEnPagina(json.url || '');
        }
      } catch (err) {
        console.error(err);
        showAvatarUploadMessage('error', 'Error de conexión al subir la foto.');
      } finally {
        input.value = '';
        buttons.forEach((btn) => {
          btn.disabled = false;
          btn.classList.remove('is-uploading');
        });
      }
    });
  }

  window.actualizarAvataresEnPagina = actualizarAvataresEnPagina;
  window.esAvatarPlaceholder = esAvatarPlaceholder;

  function boot() {
    initAvatarPhotoUpload();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
