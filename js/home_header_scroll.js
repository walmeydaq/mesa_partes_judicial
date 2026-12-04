(function () {
  'use strict';

  function initHomeHeaderScroll() {
    function syncHeaderHeightVar() {
      var headerEl = document.querySelector('header.site-header');
      if (!headerEl) return;
      var h = Math.ceil(headerEl.getBoundingClientRect().height || headerEl.offsetHeight || 0);
      if (h > 0) {
        document.documentElement.style.setProperty('--header-height', h + 'px');
        document.body.style.setProperty('--header-height', h + 'px');
      }
    }

    syncHeaderHeightVar();
    window.addEventListener('resize', syncHeaderHeightVar, { passive: true });

    if (!document.body.classList.contains('page-inicio')) return;
    // Celular: no animar ni ocultar la cabecera al hacer scroll
    if (window.matchMedia && window.matchMedia('(max-width: 1024px)').matches) {
      document.body.style.setProperty('--header-hide-progress', '0');
      document.body.classList.remove('page-inicio--portada-collapsed');
      var headerMobile = document.querySelector('header.site-header');
      if (headerMobile) {
        headerMobile.classList.remove('site-header--past-hero', 'site-header--hiding');
      }
      return;
    }

    var hero = document.querySelector('.home-directorio-hero');
    var header = document.querySelector('header.site-header');
    if (!hero || !header) return;

    var ticking = false;
    var hideStartY = 0;
    var fadeDistance = 72;

    function headerHeight() {
      return Math.max(header.offsetHeight || 0, header.getBoundingClientRect().height, 48);
    }

    function isCollapsed() {
      if (window.homePortadaScroll && typeof window.homePortadaScroll.isCollapsed === 'function') {
        return window.homePortadaScroll.isCollapsed();
      }
      return (window.scrollY || window.pageYOffset || 0) >= Math.max(0, hero.offsetTop + hero.offsetHeight) - 2;
    }

    function syncPortadaColHeight() {
      var section = document.querySelector('.home-section--portada-grid');
      if (!section || !window.matchMedia || !window.matchMedia('(min-width: 992px)').matches) {
        if (section) section.style.removeProperty('--home-portada-col-h');
        return;
      }
      if (!isCollapsed()) {
        section.style.removeProperty('--home-portada-col-h');
        return;
      }
      var h = window.innerHeight - headerHeight();
      if (h > 0) {
        section.style.setProperty('--home-portada-col-h', h + 'px');
      }
    }

    function recalcThresholds() {
      var headerH = headerHeight();
      fadeDistance = Math.max(48, headerH);
      hideStartY = hero.offsetTop + hero.offsetHeight - headerH;
      if (hideStartY < 0) hideStartY = 0;
    }

    function isDesktopHeaderHide() {
      return !!(window.matchMedia && window.matchMedia('(min-width: 992px)').matches);
    }

    function setProgress(progress) {
      // Cabecera siempre visible: no aplicar fade/ocultar
      document.body.style.setProperty('--header-hide-progress', '0');
      header.classList.remove('site-header--past-hero', 'site-header--hiding');
    }

    function measure() {
      recalcThresholds();
      var collapsed = isCollapsed();
      document.body.classList.toggle('page-inicio--portada-collapsed', collapsed);

      setProgress(0);
      syncPortadaColHeight();

      if (!isDesktopHeaderHide()) {
        return;
      }

      if (collapsed) {
        var maxScroll = Math.max(
          document.documentElement.scrollHeight,
          document.body ? document.body.scrollHeight : 0
        ) - window.innerHeight;
        var scrollY = window.scrollY || window.pageYOffset || 0;
        if (scrollY > maxScroll + 1) {
          window.scrollTo(0, Math.max(0, maxScroll));
        }
      }
    }

    function onScroll() {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(function () {
        measure();
        ticking = false;
      });
    }

    function bindScrollable(el) {
      if (!el || el.dataset.headerScrollBound === '1') return;
      el.dataset.headerScrollBound = '1';
      el.addEventListener('scroll', onScroll, { passive: true });
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', function () {
      measure();
      syncPortadaColHeight();
    }, { passive: true });

    document.querySelectorAll('.home-portada-grid__col').forEach(bindScrollable);
    var pubBody = document.querySelector('.home-portada-block__body--pub');
    if (pubBody) bindScrollable(pubBody);

    if (typeof MutationObserver !== 'undefined') {
      var grid = document.querySelector('.home-portada-grid');
      if (grid) {
        var mo = new MutationObserver(function () {
          document.querySelectorAll('.home-portada-grid__col').forEach(bindScrollable);
          var pubScroll = document.querySelector('.home-portada-block__body--pub');
          if (pubScroll) bindScrollable(pubScroll);
        });
        mo.observe(grid, { childList: true, subtree: true });
      }
    }

    if (typeof IntersectionObserver !== 'undefined') {
      var io = new IntersectionObserver(
        function () {
          onScroll();
        },
        {
          root: null,
          rootMargin: '-' + headerHeight() + 'px 0px 0px 0px',
          threshold: [0, 0.01, 0.25, 0.5, 0.75, 1],
        }
      );
      io.observe(hero);
    }

    window.syncHomeHeaderScroll = measure;
    syncPortadaColHeight();
    measure();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomeHeaderScroll);
  } else {
    initHomeHeaderScroll();
  }
})();
