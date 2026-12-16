/* Slideshow: the pictures slide sideways, one after another, every few seconds. Pauses in a hidden tab and for "reduce motion" users. */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('[data-slides]').forEach(function (root) {
    var track = root.querySelector('.slides__track');
    var items = root.querySelectorAll('.slides__item');
    var dots = root.querySelectorAll('.slides__dot');
    if (!track || items.length < 2) return;
    var current = 0;
    var interval = Number(root.getAttribute('data-interval')) || 2500;
    function show(n) {
      current = (n + items.length) % items.length;
      track.style.transform = 'translateX(-' + (current * 100) + '%)';
      items[current].setAttribute('aria-hidden', 'false');
      for (var k = 0; k < items.length; k++) {
        if (k !== current) items[k].setAttribute('aria-hidden', 'true');
        if (dots[k]) dots[k].classList.toggle('is-active', k === current);
      }
      var img = items[current].querySelector('img');
      if (img) img.loading = 'eager';
    }
    if (reduce) return;
    setInterval(function () {
      if (!document.hidden) show(current + 1);
    }, interval);
  });
})();
