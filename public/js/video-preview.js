/* Film cards with an uploaded video: show its first frame, play it silently while the pointer is over the card. */
(function () {
  if (!window.matchMedia || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  function vid(e) { var c = e.target.closest && e.target.closest('.vcard'); return c && c.querySelector('.vcard__video'); }
  document.addEventListener('mouseover', function (e) {
    var v = vid(e); if (!v || !v.paused) return;
    var p = v.play(); if (p && p.catch) p.catch(function () {});
  });
  document.addEventListener('mouseout', function (e) {
    var v = vid(e); if (!v) return;
    var to = e.relatedTarget && e.relatedTarget.closest && e.relatedTarget.closest('.vcard');
    if (to && to.contains(v)) return;
    v.pause(); try { v.currentTime = 0.5; } catch (x) {}
  });
})();
