/* Films page stage: the film under the pointer (or focused) fills the background with its title;
   "Play Film" plays it; the arrows scroll the row of films. Playing itself is done by media.js (card click). */
(function () {
  var stage = document.querySelector('[data-films-stage]');
  if (!stage) return;
  var row = stage.querySelector('.films-row');
  var bg = stage.querySelector('.films-stage__bg');
  var title = stage.querySelector('.films-stage__title');
  var cat = stage.querySelector('.films-stage__cat');
  var play = stage.querySelector('.films-stage__play');
  var prev = stage.querySelector('.films-stage__arrow--prev');
  var next = stage.querySelector('.films-stage__arrow--next');
  var active = null;

  function show(card) {
    if (!card || card === active) return;
    active = card;
    row.querySelectorAll('.vcard.is-active').forEach(function (c) { c.classList.remove('is-active'); });
    card.classList.add('is-active');
    title.textContent = card.dataset.title || '';
    cat.textContent = card.dataset.cat || '';
    play.hidden = false;
    var el;
    if (card.dataset.poster) {
      el = document.createElement('img'); el.className = 'films-stage__img'; el.alt = ''; el.src = card.dataset.poster;
    } else if (card.dataset.file) {
      el = document.createElement('video'); el.className = 'films-stage__vid'; el.muted = true; el.playsInline = true;
      el.preload = 'metadata'; el.tabIndex = -1; el.src = card.dataset.file + '#t=0.5';
    }
    if (!el) { bg.innerHTML = ''; return; }
    el.classList.add('is-new');
    bg.appendChild(el);
    var done = function () {
      el.classList.remove('is-new');
      Array.prototype.slice.call(bg.children).forEach(function (c) { if (c !== el) setTimeout(function () { c.remove(); }, 700); });
    };
    if (el.tagName === 'IMG') { if (el.complete) done(); else { el.onload = done; el.onerror = done; } }
    else { el.addEventListener('loadeddata', done, { once: true }); setTimeout(done, 1500); }
  }

  row.addEventListener('mouseover', function (e) { var c = e.target.closest('.vcard'); if (c) show(c); });
  row.addEventListener('focusin', function (e) { var c = e.target.closest('.vcard'); if (c) show(c); });
  play.addEventListener('click', function () { if (active) active.click(); });

  // category filter / load more replace the row: show its first film
  new MutationObserver(function () {
    if (!active || !row.contains(active)) { active = null; show(row.querySelector('.vcard')); }
    arrows();
  }).observe(row, { childList: true });

  function step() { return Math.max(row.clientWidth * 0.85, 200); }
  function arrows() {
    var max = row.scrollWidth - row.clientWidth - 2;
    prev.hidden = row.scrollLeft <= 2;
    next.hidden = row.scrollLeft >= max;
  }
  prev.addEventListener('click', function () { row.scrollBy({ left: -step(), behavior: 'smooth' }); });
  next.addEventListener('click', function () { row.scrollBy({ left: step(), behavior: 'smooth' }); });
  row.addEventListener('scroll', arrows, { passive: true });
  window.addEventListener('resize', arrows);

  var first = row.querySelector('.vcard');
  if (first) { active = first; first.classList.add('is-active'); }
  arrows();
})();
