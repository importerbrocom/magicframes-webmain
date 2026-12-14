/* =========================================================
   Magic Frames — dynamic behaviour (forms, transitions, text reveal)
   ========================================================= */
(function () {
  'use strict';
  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Enquiry form → POST /api/v1/enquiries ---------- */
  /* Events list inside the form: add / delete events, pick a type or type your own (Customize → Save → Edit / Remove). */
  function setupEvents(form) {
    const box = $('[data-events]', form), tpl = $('template[data-event-tpl]', form);
    if (!box || !tpl) return null;
    const list = $('[data-event-list]', box), addBtn = $('[data-event-add]', box);
    const max = +box.dataset.max || 20;

    const mode = (row, m) => $$('.event__pick', row).forEach(p => (p.hidden = p.dataset.mode !== m));
    const renumber = () => {
      const rows = $$('[data-event]', list);
      rows.forEach((row, i) => {
        $('[data-event-num]', row).textContent = 'Event ' + (i + 1);
        $$('[data-error]', row).forEach(e => (e.dataset.error = e.dataset.error.replace(/^events\.(\d+|N)\./, `events.${i}.`)));
        $('[data-event-date]', row).dataset.err = `events.${i}.date`;
        $('[data-event-place]', row).dataset.err = `events.${i}.place`;
        $('[data-event-custom]', row).dataset.err = `events.${i}.type`;
      });
      addBtn.hidden = rows.length >= max;
    };

    const add = focus => {
      const row = tpl.content.firstElementChild.cloneNode(true);
      const custom = $('[data-event-custom]', row), name = $('[data-event-name]', row);
      row.dataset.custom = '';
      $('[data-event-customize]', row).addEventListener('click', () => { custom.value = row.dataset.custom || ''; mode(row, 'edit'); custom.focus(); });
      const save = () => {
        const v = custom.value.trim();
        if (!v) { custom.focus(); return; }
        row.dataset.custom = v; name.textContent = v; mode(row, 'saved');
      };
      $('[data-event-save]', row).addEventListener('click', save);
      custom.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); save(); } if (e.key === 'Escape') { e.preventDefault(); $('[data-event-cancel]', row).click(); } });
      $('[data-event-cancel]', row).addEventListener('click', () => mode(row, row.dataset.custom ? 'saved' : 'list'));
      $('[data-event-edit]', row).addEventListener('click', () => { custom.value = row.dataset.custom; mode(row, 'edit'); custom.focus(); custom.select(); });
      $('[data-event-uncustom]', row).addEventListener('click', () => { row.dataset.custom = ''; custom.value = ''; mode(row, 'list'); $('[data-event-select]', row).focus(); });
      $('.event__top [data-event-del]', row).addEventListener('click', () => {
        row.remove(); renumber();
        const last = $$('[data-event]', list).pop(); if (last) $('[data-event-select]', last).focus();
      });
      list.appendChild(row);
      renumber();
      if (focus) $('[data-event-select]', row).focus();
    };

    addBtn.addEventListener('click', () => add(true));
    add(false);

    return {
      values: () => $$('[data-event]', list).map(row => {
        const custom = row.dataset.custom || (!$('[data-mode="edit"]', row).hidden && $('[data-event-custom]', row).value.trim()) || '';
        return {
          type: custom || $('[data-event-select]', row).value || null,
          custom: !!custom,
          date: $('[data-event-date]', row).value || null,
          place: $('[data-event-place]', row).value.trim() || null,
        };
      }).filter(e => e.type || e.date || e.place),
      reset: () => { list.innerHTML = ''; add(false); },
    };
  }

  $$('form[data-enquiry]').forEach(form => {
    const status = $('[data-status]', form);
    const btn = $('button[type=submit]', form);
    const label = btn.textContent;
    const events = setupEvents(form);

    const clearErrors = () => {
      $$('[data-error]', form).forEach(e => (e.textContent = ''));
      $$('.field.has-error', form).forEach(f => f.classList.remove('has-error'));
      status.textContent = ''; status.className = 'form-status';
    };
    const showErrors = errors => {
      Object.entries(errors).forEach(([name, msgs]) => {
        const holder = $(`[data-error="${name}"]`, form) || (name.startsWith('events') && $('[data-error="events"]', form));
        if (holder) { holder.textContent = msgs[0]; (holder.closest('.field') || holder.parentNode).classList.add('has-error'); }
      });
      const first = $('.has-error input, .has-error select, .has-error textarea', form);
      if (first) first.focus();
    };

    form.addEventListener('submit', async e => {
      e.preventDefault();
      clearErrors();
      if (!form.checkValidity()) {
        // browser-native hints first (required, email, min length)
        const bad = [...form.elements].find(el => el.willValidate && !el.checkValidity());
        const key = bad && (bad.name || bad.dataset.err);
        const holder = key && $(`[data-error="${key}"]`, form);
        if (holder) { holder.textContent = bad.validationMessage; holder.closest('.field').classList.add('has-error'); }
        if (bad) bad.focus();
        return;
      }

      const payload = Object.fromEntries(new FormData(form).entries());
      payload.source_page = location.pathname;
      Object.keys(payload).forEach(k => payload[k] === '' && delete payload[k]);
      if (events) payload.events = events.values();

      btn.disabled = true; btn.textContent = 'Sending…';
      try {
        const res = await fetch('/api/v1/enquiries', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify(payload),
        });
        const data = await res.json().catch(() => ({}));
        if (res.status === 201) {
          form.reset();
          if (events) events.reset();
          status.textContent = data.message || 'Thank you! We will get back to you soon.';
          status.classList.add('ok');
        } else if (res.status === 422 && data.errors) {
          showErrors(data.errors);
          status.textContent = 'Please check the highlighted fields.'; status.classList.add('err');
        } else if (res.status === 429) {
          status.textContent = 'You have sent several requests in a short time. Please wait a minute and try again.'; status.classList.add('err');
        } else {
          throw new Error('Unexpected response ' + res.status);
        }
      } catch (err) {
        status.textContent = 'Sorry, something went wrong. Please try again or contact us directly.'; status.classList.add('err');
      } finally {
        btn.disabled = false; btn.textContent = label;
      }
    });
  });

  /* ---------- Swipe carousel (Instagram block): one row; ← / → (or swipe, drag, keys) move a whole row ---------- */
  $$('[data-carousel]').forEach(box => {
    const track = $('[data-carousel-track]', box);
    if (!track) return;
    const prev = $('[data-carousel-prev]', box), next = $('[data-carousel-next]', box);
    const step = () => track.clientWidth + (parseFloat(getComputedStyle(track).columnGap) || 0);
    const max = () => track.scrollWidth - track.clientWidth;
    let raf = 0;
    const update = () => {
      const scrollable = max() > 2;
      box.classList.toggle('is-static', !scrollable);
      if (prev) prev.disabled = track.scrollLeft <= 2;
      if (next) next.disabled = track.scrollLeft >= max() - 2;
    };
    const move = dir => track.scrollBy({ left: dir * step(), behavior: reduceMotion ? 'auto' : 'smooth' });
    track.addEventListener('scroll', () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(update); }, { passive: true });
    window.addEventListener('resize', update);
    if (prev) prev.addEventListener('click', () => move(-1));
    if (next) next.addEventListener('click', () => move(1));
    track.addEventListener('keydown', e => {
      if (e.key === 'ArrowRight') { e.preventDefault(); move(1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); move(-1); }
    });
    // mouse / pen drag (touch swipes natively and snaps by row in CSS); a drag must not open the link
    let down = null, dragged = false;
    track.addEventListener('pointerdown', e => {
      if (e.pointerType === 'touch' || e.button !== 0) return;
      down = { x: e.clientX, left: track.scrollLeft }; dragged = false;
    });
    window.addEventListener('pointermove', e => {
      if (!down) return;
      const dx = e.clientX - down.x;
      if (!dragged && Math.abs(dx) > 6) { dragged = true; track.classList.add('is-dragging'); }
      if (dragged) { e.preventDefault(); track.scrollLeft = down.left - dx; }
    });
    window.addEventListener('pointerup', e => {
      if (!down) return;
      const dx = e.clientX - down.x, start = down.left; down = null;
      if (!dragged) return;
      track.classList.remove('is-dragging');
      const target = Math.abs(dx) > track.clientWidth * 0.15 ? start + (dx < 0 ? 1 : -1) * step() : start;
      track.scrollTo({ left: Math.max(0, Math.min(max(), target)), behavior: reduceMotion ? 'auto' : 'smooth' });
    });
    track.addEventListener('click', e => { if (dragged) { e.preventDefault(); e.stopPropagation(); dragged = false; } }, true);
    track.addEventListener('dragstart', e => e.preventDefault());
    if ('ResizeObserver' in window) new ResizeObserver(update).observe(track);
    update();
  });

  /* ---------- Instagram grid: "Load More" shows the next posts (already on the page) ---------- */
  $$('[data-ig-more]').forEach(btn => {
    const grid = btn.closest('.ig-feed').querySelector('[data-ig-grid]');
    const step = +grid.dataset.step || 12;
    btn.addEventListener('click', () => {
      const hidden = $$('.ig-feed__tile[hidden]', grid);
      hidden.slice(0, step).forEach(t => t.removeAttribute('hidden'));
      if (hidden.length <= step) btn.remove();
    });
  });

  /* ---------- Section title word reveal ---------- */
  if (!reduceMotion && 'IntersectionObserver' in window) {
    const titles = $$('.section-title, .quote__title').filter(t => !t.closest('.hero') && !t.querySelector('*'));
    const io = new IntersectionObserver((entries, obs) => entries.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('in'); obs.unobserve(en.target); }
    }), { threshold: 0.4 });
    titles.forEach(t => {
      const text = t.textContent.trim();
      t.setAttribute('aria-label', text);
      t.classList.add('words');
      t.innerHTML = text.split(/\s+/).map((w, i) =>
        `<span class="w" aria-hidden="true"><span style="--i:${i}">${w.replace(/[&<>]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]))}</span></span>`
      ).join(' ');
      io.observe(t);
    });
  }

  /* ---------- Smooth page transitions (internal links only) ---------- */
  if (!reduceMotion) {
    document.addEventListener('click', e => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
      if (a.target && a.target !== '_self') return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin || url.pathname.startsWith('/admin')) return;
      if (url.pathname === location.pathname && url.search === location.search) return; // same page / anchors
      if (a.hasAttribute('download')) return;
      e.preventDefault();
      document.body.classList.add('is-leaving');
      setTimeout(() => (location.href = a.href), 280);
    });
    // restore page when coming back via the browser's back button
    window.addEventListener('pageshow', e => { if (e.persisted) document.body.classList.remove('is-leaving'); });
  }
})();
