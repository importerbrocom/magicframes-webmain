/* Portfolio page: photos slide one by one on the left; pointing at a function title on the right shows its photos. */
(function () {
  var root = document.querySelector('[data-pf-split]');
  if (!root) return;
  var slides = [].slice.call(root.querySelectorAll('.pf-slide'));
  var dots = [].slice.call(root.querySelectorAll('.pf-split__dots span'));
  var cats = [].slice.call(root.querySelectorAll('.pf-cat'));
  if (slides.length < 2) { mark(0); return; }
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var delay = reduce ? 7000 : 4500, cur = 0, timer = null, held = false;

  function mark(i) {
    var idx = slides[i] && slides[i].getAttribute('data-index');
    cats.forEach(function (c) { c.classList.toggle('is-current', c.getAttribute('data-index') === idx); });
  }
  function show(i) {
    if (i === cur) return;
    slides[cur].classList.remove('is-active'); slides[cur].setAttribute('aria-hidden', 'true'); slides[cur].tabIndex = -1;
    if (dots[cur]) dots[cur].classList.remove('is-active');
    cur = (i + slides.length) % slides.length;
    var s = slides[cur], img = s.querySelector('img');
    if (img && img.loading === 'lazy') img.loading = 'eager';
    s.classList.add('is-active'); s.removeAttribute('aria-hidden'); s.removeAttribute('tabindex');
    if (dots[cur]) dots[cur].classList.add('is-active');
    mark(cur);
    // warm up the next photo
    var nx = slides[(cur + 1) % slides.length].querySelector('img');
    if (nx && nx.loading === 'lazy') nx.loading = 'eager';
  }
  function start() { stop(); if (!held && !document.hidden) timer = setInterval(function () { show(cur + 1); }, delay); }
  function stop() { if (timer) clearInterval(timer); timer = null; }

  cats.forEach(function (c) {
    function go() {
      var idx = c.getAttribute('data-index');
      for (var i = 0; i < slides.length; i++) { if (slides[i].getAttribute('data-index') === idx) { show(i); break; } }
      held = true; stop();
    }
    function leave() { held = false; start(); }
    c.addEventListener('mouseenter', go); c.addEventListener('focusin', go);
    c.addEventListener('mouseleave', leave); c.addEventListener('focusout', leave);
  });
  document.addEventListener('visibilitychange', start);
  mark(0); start();
})();
