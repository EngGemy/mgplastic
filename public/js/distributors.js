/* Distributor network: reveal, counters, card glow/tilt and the live search + city filter. */
(function () {
  'use strict';
  var RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var cl = function (v, a, b) { return Math.min(b, Math.max(a, v)); };

  /* ---------- reveal (cards always; [data-rv] only when home.js is not on the page) ---------- */
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -5% 0px' });
  $$('.dcell').forEach(function (el) { io.observe(el); });
  if (!window.MG_HOME) $$('[data-rv]').forEach(function (el) { io.observe(el); });

  /* ---------- counters ---------- */
  var cio = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      if (!e.isIntersecting) return;
      cio.unobserve(e.target);
      var el = e.target, to = +el.dataset.dcount || 0;
      if (RM) { el.textContent = to; return; }
      var st = performance.now();
      (function f(n) {
        var k = 1 - Math.pow(1 - cl((n - st) / 1500, 0, 1), 3);
        el.textContent = Math.round(to * k);
        if (k < 1) requestAnimationFrame(f);
      })(st);
    });
  }, { threshold: 0.6 });
  $$('[data-dcount]').forEach(function (el) { cio.observe(el); });

  /* ---------- pointer glow + subtle tilt (mouse only) ---------- */
  if (!RM && matchMedia('(hover: hover) and (pointer: fine)').matches) {
    $$('.dcard').forEach(function (card) {
      card.addEventListener('pointermove', function (e) {
        var r = card.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
        card.style.setProperty('--mx', (x * 100) + '%');
        card.style.setProperty('--my', (y * 100) + '%');
        card.style.transform = 'perspective(900px) rotateX(' + ((0.5 - y) * 5) + 'deg) rotateY(' + ((x - 0.5) * 6) + 'deg) translateY(-6px)';
      });
      card.addEventListener('pointerleave', function () { card.style.transform = ''; });
    });
  }

  /* ---------- search + city + featured filter (full page only) ---------- */
  var grid = $('#dgrid');
  if (!grid) return;

  var cells = $$('.dcell', grid), q = $('#dq'), qx = $('#dqx'), chips = $$('#dchips button'), ft = $('#dft'),
      num = $('#dn'), empty = $('#dempty'), reset = $('#dreset');
  var state = { q: '', city: '', ft: false };

  var norm = function (s) {
    return String(s || '').toLowerCase()
      .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
      .replace(/[\u0623\u0625\u0622]/g, '\u0627')
      .replace(/\u0649/g, '\u064A')
      .replace(/\u0629/g, '\u0647')
      .replace(/\s+/g, ' ').trim();
  };
  cells.forEach(function (c) { c._q = norm(c.dataset.q); });

  function apply(animate) {
    var words = norm(state.q).split(' ').filter(Boolean), shown = 0;
    cells.forEach(function (c) {
      var ok = (!state.city || c.dataset.city === state.city) &&
               (!state.ft || c.dataset.featured === '1') &&
               words.every(function (w) { return c._q.indexOf(w) !== -1; });
      var was = !c.hidden;
      c.hidden = !ok;
      if (ok) {
        c.classList.add('in');
        if (animate && !RM && (!was || animate === 'all')) {
          c.classList.remove('pop');
          void c.offsetWidth;
          c.style.setProperty('--pd', Math.min(shown, 10) * 0.045 + 's');
          c.classList.add('pop');
        }
        shown++;
      }
    });
    num.textContent = shown;
    empty.hidden = shown !== 0;
    grid.hidden = shown === 0;
    qx.hidden = !state.q;
    chips.forEach(function (b) {
      var on = b.dataset.city === state.city;
      b.classList.toggle('on', on);
      b.setAttribute('aria-pressed', on);
    });
    if (ft) ft.setAttribute('aria-pressed', state.ft);
    var u = new URL(location.href);
    state.city ? u.searchParams.set('city', state.city) : u.searchParams.delete('city');
    state.q ? u.searchParams.set('q', state.q) : u.searchParams.delete('q');
    history.replaceState(null, '', u);
  }

  q.addEventListener('input', function () { state.q = q.value; apply('new'); });
  qx.addEventListener('click', function () { state.q = ''; q.value = ''; apply('all'); q.focus(); });
  chips.forEach(function (b) {
    b.addEventListener('click', function () {
      state.city = b.dataset.city;
      apply('all');
      b.scrollIntoView({ inline: 'center', block: 'nearest', behavior: RM ? 'auto' : 'smooth' });
      if (navigator.vibrate) navigator.vibrate(8);
    });
  });
  if (ft) ft.addEventListener('click', function () { state.ft = !state.ft; apply('all'); });
  reset.addEventListener('click', function () { state = { q: '', city: '', ft: false }; q.value = ''; apply('all'); });

  /* deep links: /distributors?city=مصراتة&q=... */
  var p = new URL(location.href).searchParams;
  if (p.get('city') && chips.some(function (b) { return b.dataset.city === p.get('city'); })) state.city = p.get('city');
  if (p.get('q')) { state.q = p.get('q'); q.value = state.q; }
  if (state.city || state.q) {
    apply(false);
    var bar = $('#dbar');
    if (bar) setTimeout(function () { window.scrollTo({ top: bar.getBoundingClientRect().top + scrollY - 62, behavior: RM ? 'auto' : 'smooth' }); }, 350);
  }
})();
