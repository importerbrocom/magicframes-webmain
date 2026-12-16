/* Slideshow: fades between pictures every few seconds; pauses in a hidden tab and for "reduce motion" users. */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('[data-slides]').forEach(function (root) {
    var items = root.querySelectorAll('.slides__item');
    var dots = root.querySelectorAll('.slides__dot');
    if (items.length < 2) return;
    var current = 0;
    var interval = Number(root.getAttribute('data-interval')) || 5000;
    function show(n) {
      items[current].classList.remove('is-active');
      if (dots[current]) dots[current].classList.remove('is-active');
      current = (n + items.length) % items.length;
      items[current].classList.add('is-active');
      if (dots[current]) dots[current].classList.add('is-active');
      var img = items[current].querySelector('img');
      if (img) img.loading = 'eager';
    }
    if (reduce) return;
    setInterval(function () {
      if (!document.hidden) show(current + 1);
    }, interval);
  });
})();
