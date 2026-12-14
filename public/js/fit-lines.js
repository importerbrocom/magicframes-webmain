/* Services list: the first name is large and bold across the full width; the others are smaller,
   each sized to the same narrower width so they line up as an even block (client reference). */
(function () {
  var lists = document.querySelectorAll('[data-fit-lines]');
  if (!lists.length) return;
  function natural(a) {
    a.style.fontSize = '100px';
    var tw = a.getBoundingClientRect().width;
    a.style.fontSize = '';
    return tw;
  }
  function fit() {
    lists.forEach(function (ul) {
      var w = ul.clientWidth; if (!w) return;
      ul.classList.remove('is-fit');
      var links = [].slice.call(ul.querySelectorAll('.svc-list__link'));
      if (!links.length) return;
      var lead = links[0], rest = links.slice(1);
      var tw = natural(lead);
      var leadFs = tw ? Math.min(100 * w / tw, w / 4.2) : 0;
      if (leadFs) lead.style.setProperty('--fs', leadFs.toFixed(2) + 'px');
      // the other names: one shared width (82% of the list), never more than 66% of the first line's size
      var inner = w * 0.82, cap = leadFs ? leadFs * 0.66 : Infinity;
      rest.forEach(function (a) {
        var t = natural(a);
        var fs = t ? Math.min(100 * inner / t, cap) : 0;
        if (fs) a.style.setProperty('--fs', fs.toFixed(2) + 'px');
      });
      ul.classList.add('is-fit');
    });
  }
  var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(fit, 120); });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
  fit();
})();
