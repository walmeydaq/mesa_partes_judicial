// js/favoritos_card.js
// Módulo compartido para el botón corazón (favoritos) en las tarjetas de productos.
// Expone window.Favoritos con utilidades para renderizar y sincronizar el estado.
(function () {
  'use strict';

  /**
   * URL absoluta a /models/ (válida en /categoria/{slug}/… y /producto/{slug}).
   */
  function modelsUrl(filename) {
    if (window.catalogoShared && typeof window.catalogoShared.modelsUrl === 'function') {
      return window.catalogoShared.modelsUrl(filename);
    }
    const clean = String(filename || '').replace(/^models\//, '');
    return `${window.location.origin}/models/${clean}`;
  }

  const state = {
    loggedIn: !!window.userIsLoggedIn,
    favoriteIds: new Set(),
    loaded: false,
    loadingPromise: null,
  };

  async function loadFavoritesOnce() {
    if (!state.loggedIn) {
      state.loaded = true;
      return;
    }
    if (state.loaded) return;
    if (state.loadingPromise) return state.loadingPromise;

    state.loadingPromise = (async () => {
      try {
        const res = await fetch(modelsUrl('favoritos_ids.php'), {
          credentials: 'same-origin',
          cache: 'no-store',
        });
        if (res.ok) {
          const json = await res.json();
          if (json && json.ok && Array.isArray(json.ids)) {
            state.favoriteIds = new Set(json.ids.map((id) => Number(id)));
          }
        }
      } catch (e) {
        console.warn('favoritos_listar', e);
      } finally {
        state.loaded = true;
        state.loadingPromise = null;
      }
    })();

    return state.loadingPromise;
  }

  function isFavorite(id) {
    return state.favoriteIds.has(Number(id));
  }

  /**
   * HTML del botón corazón. Devuelve cadena vacía si el usuario no está logueado,
   * para no mostrar la opción a invitados (mismo criterio que el detalle).
   */
  function buildHeartButton(id) {
    if (!state.loggedIn) return '';
    const isFav = isFavorite(id);
    const aria = isFav ? 'true' : 'false';
    const iconClass = isFav ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
    const label = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
    return (
      '<button type="button" class="btn-card-fav" data-fav-id="' +
      id +
      '" aria-pressed="' +
      aria +
      '" aria-label="' +
      label +
      '" title="' +
      label +
      '">' +
      '<i class="' +
      iconClass +
      '" aria-hidden="true"></i>' +
      '</button>'
    );
  }

  function applyButtonState(btn, isFav) {
    btn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
    const label = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
    btn.setAttribute('aria-label', label);
    btn.setAttribute('title', label);
    const icon = btn.querySelector('i');
    if (icon) icon.className = isFav ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
  }

  /** Sincroniza el estado visual de todos los botones presentes en el DOM. */
  async function syncAll(scope) {
    await loadFavoritesOnce();
    const root = scope || document;
    root.querySelectorAll('.btn-card-fav[data-fav-id]').forEach((btn) => {
      const id = Number(btn.dataset.favId);
      applyButtonState(btn, isFavorite(id));
    });
  }

  /** Sincroniza únicamente los botones asociados a un id concreto. */
  function syncOne(id) {
    const isFav = isFavorite(id);
    document
      .querySelectorAll('.btn-card-fav[data-fav-id="' + Number(id) + '"]')
      .forEach((btn) => applyButtonState(btn, isFav));
  }

  async function toggleFavorite(id) {
    if (!state.loggedIn) {
      window.location.href = '/login.php';
      return null;
    }
    try {
      const fd = new FormData();
      fd.append('id_producto', String(id));
      fd.append('csrf_token', window.CSRF_TOKEN || (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''));
      const res = await fetch(modelsUrl('favoritos_toggle.php'), {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
      });
      if (res.status === 401) {
        window.location.href = '/login.php';
        return null;
      }
      const json = await res.json();
      if (!json || !json.ok) {
        if (json && json.msg) alert(json.msg);
        return null;
      }
      const idNum = Number(id);
      if (json.favorito) state.favoriteIds.add(idNum);
      else state.favoriteIds.delete(idNum);
      return json.favorito === true;
    } catch (e) {
      console.warn('favoritos_toggle', e);
      return null;
    }
  }

  async function handleClick(id) {
    const idNum = Number(id);
    if (!idNum) return null;
    const result = await toggleFavorite(idNum);
    if (result !== null) syncOne(idNum);
    return result;
  }

  // API pública.
  window.Favoritos = {
    buildHeartButton,
    isFavorite,
    syncAll,
    syncOne,
    loadFavoritesOnce,
    handleClick,
    isLoggedIn: () => state.loggedIn,
  };

  // Carga inicial del listado de favoritos y sincroniza cualquier botón ya pintado.
  document.addEventListener('DOMContentLoaded', async () => {
    await loadFavoritesOnce();
    syncAll();
  });
})();
