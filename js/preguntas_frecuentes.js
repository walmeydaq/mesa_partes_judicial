(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('faq-search');
    var empty = document.getElementById('faq-search-empty');
    if (!input) return;

    var items = Array.prototype.slice.call(document.querySelectorAll('[data-faq-item]'));
    var cats = Array.prototype.slice.call(document.querySelectorAll('[data-faq-cat]'));

    function filterFaq() {
      var q = (input.value || '').trim().toLowerCase();
      var any = false;

      items.forEach(function (el) {
        var text = el.getAttribute('data-faq-text') || '';
        var show = q === '' || text.indexOf(q) !== -1;
        el.classList.toggle('is-hidden', !show);
        if (show) any = true;
      });

      cats.forEach(function (cat) {
        var visible = cat.querySelectorAll('[data-faq-item]:not(.is-hidden)').length > 0;
        cat.classList.toggle('is-hidden', !visible);
      });

      if (empty) empty.hidden = any || q === '';
    }

    input.addEventListener('input', filterFaq);
  });
})();
