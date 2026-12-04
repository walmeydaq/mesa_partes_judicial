/**
 * admin_fetch.js — fetch con CSRF y credentials para panel admin
 */
(function (global) {
  'use strict';

  function getAdminCsrf() {
    if (global.ADMIN_CSRF) return String(global.ADMIN_CSRF);
    const meta = global.document && global.document.querySelector('meta[name="csrf-token"]');
    return meta ? String(meta.getAttribute('content') || '') : '';
  }

  function appendCsrf(body) {
    const token = getAdminCsrf();
    if (!token) return body;
    if (body instanceof FormData) {
      if (!body.has('csrf_token')) body.append('csrf_token', token);
      return body;
    }
    if (body && typeof body === 'object' && !(body instanceof URLSearchParams)) {
      body.csrf_token = body.csrf_token || token;
      return body;
    }
    const fd = new FormData();
    fd.append('csrf_token', token);
    return fd;
  }

  const nativeFetch = global.fetch.bind(global);

  function adminResolveUrl(url) {
    const s = String(url ?? '');
    if (s === '' || /^https?:\/\//i.test(s) || s.startsWith('//')) {
      return s;
    }
    if (s.startsWith('/')) {
      return s;
    }
    const base = String(global.ADMIN_MODULE_BASE || '/admin/');
    const absBase = global.location.origin + (base.endsWith('/') ? base : base + '/');
    try {
      const resolved = new URL(s, absBase);
      return resolved.pathname + resolved.search + resolved.hash;
    } catch (e) {
      return adminModuleUrl(s);
    }
  }

  function adminFetch(url, options) {
    options = options || {};
    const method = String(options.method || 'GET').toUpperCase();
    options.credentials = options.credentials || 'same-origin';
    if (method === 'POST' && options.body !== undefined) {
      options.body = appendCsrf(options.body);
    }
    return nativeFetch(adminResolveUrl(url), options);
  }

  global.fetch = function patchedFetch(url, options) {
    options = options || {};
    const method = String(options.method || 'GET').toUpperCase();
    const resolvedUrl = typeof url === 'string' ? adminResolveUrl(url) : url;
    if (method === 'POST' && options.body !== undefined && getAdminCsrf()) {
      options.credentials = options.credentials || 'same-origin';
      options.body = appendCsrf(options.body);
    }
    return nativeFetch(resolvedUrl, options);
  };

  global.getAdminCsrf = getAdminCsrf;
  global.adminAppendCsrf = appendCsrf;
  global.adminFetch = adminFetch;
  global.adminResolveUrl = adminResolveUrl;

  global.adminModuleUrl = function adminModuleUrl(path) {
    return adminResolveUrl(String(path || '').replace(/^\//, ''));
  };
})(window);
