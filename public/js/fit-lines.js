/* Services list: each name gets the font size that makes it exactly as wide as the list (like a justified block). */
(function () {
  var lists = document.querySelectorAll('[data-fit-lines]');
  if (!lists.length) return;
  function fit() {
    lists.forEach(function (ul) {
      var w = ul.clientWidth; if (!w) return;
      ul.classList.remove('is-fit');
      ul.querySelectorAll('.svc-list__link').forEach(function (a) {
        a.style.setProperty('--fs', '100px'); a.style.fontSize = '100px';
        var tw = a.getBoundingClientRect().width;
        a.style.fontSize = '';
        // very short names (one word) stop at 2.3× the list's other lines, so they do not become huge
        var fs = tw ? Math.min(100 * w / tw, w / 4.2) : 0;
        if (fs) a.style.setProperty('--fs', fs.toFixed(2) + 'px');
      });
      ul.classList.add('is-fit');
    });
  }
  var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(fit, 120); });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
  fit();
})();
