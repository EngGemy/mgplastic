/* MG home — typewriter for the vision + mission block.
 *
 * - Every [data-tw] element is typed word by word, character by character, like a real typewriter,
 *   with synthesized key / space / carriage-return / bell sounds (WebAudio, no audio files).
 * - Arabic stays correct: each word keeps an invisible full-word ghost (for layout) and the typed
 *   prefix is rendered as ONE string on top of it, so letters join and re-shape exactly like
 *   when typing in a text field. No per-letter spans.
 * - Scroll-assisted: scrolling ahead speeds typing up (never skips); scrolling past finishes it silently.
 * - Browsers block audio until a user gesture, so a sound button explains and enables it.
 * - prefers-reduced-motion: text stays static, no controls, no sound.
 */
(() => {
  'use strict';
  const sec = document.querySelector('[data-pin=mani]');
  const els = sec ? [...sec.querySelectorAll('[data-tw]')] : [];
  if (!sec || !els.length) return;
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const rnd = (a, b) => a + Math.random() * (b - a);
  const CHAR = /[\s\S][\u064B-\u065F\u0670\u06D6-\u06ED]*/g; // a letter plus its diacritics = one keystroke

  /* ---------- build the typing script ---------- */
  const units = []; // {k:'c'|'s'|'r', w, i, col}
  const cols = [];
  const groups = [];
  els.forEach((el, ei) => {
    const full = el.textContent.replace(/\s+/g, ' ').trim();
    const parts = [];
    el.childNodes.forEach((nd) => {
      (nd.textContent || '').split(/(\s+)/).forEach((w) => {
        if (!w) return;
        if (!w.trim()) { parts.push(null); return; }
        parts.push({ w: w.trim(), hl: nd.nodeType === 1 });
      });
    });
    const words = [];
    let html = '';
    parts.forEach((p) => {
      if (p === null) { if (words.length) html += ' '; return; }
      words.push(p);
      html += `<span class="w${p.hl ? ' hl' : ''}"><span class="g">${esc(p.w)}</span><span class="t"></span></span>`;
    });
    el.innerHTML = `<span class="sr">${esc(full)}</span><span class="tv" aria-hidden="true">${html}</span>`;
    const ws = [...el.querySelectorAll('.w')];
    const col = el.closest('.mani-col');
    cols.push(col);
    const objs = ws.map((node, wi) => ({
      node, col, view: el.querySelector('.tv'), t: node.querySelector('.t'),
      chars: words[wi].w.match(CHAR) || [], full: words[wi].w, nextW: null, nextCol: null,
    }));
    objs.forEach((w, wi) => {
      w.nextW = objs[wi + 1] || null;
      w.chars.forEach((_, i) => units.push({ k: 'c', w, i }));
      if (w.nextW) units.push({ k: 's', w });
    });
    groups.push(objs);
    if (ei < els.length - 1) units.push({ k: 'r', w: objs[objs.length - 1] });
  });
  groups.forEach((g, gi) => { if (groups[gi + 1]) g[g.length - 1].nextCol = { col: cols[gi + 1], first: groups[gi + 1][0] }; });
  const firstW = groups[0][0];
  sec.classList.add('tw-on');
  const total = units.length;

  /* ---------- sound ---------- */
  const AC = window.AudioContext || window.webkitAudioContext;
  let ctx = null, master = null, noise = null, lastSnd = 0;
  let muted = false;
  try { muted = localStorage.getItem('mg-tw-muted') === '1'; } catch (e) { /* private mode */ }
  const running = () => !!ctx && ctx.state === 'running';

  const ctl = document.getElementById('twCtl');
  const btnS = document.getElementById('twSound');
  const btnR = document.getElementById('twReplay');

  function updateUI() {
    if (!btnS) return;
    const s = muted ? 'off' : running() ? 'on' : 'ask';
    btnS.dataset.s = s;
    btnS.setAttribute('aria-pressed', String(s === 'on'));
    btnS.lastElementChild.textContent = ctl.dataset[s === 'ask' ? 'enable' : s];
  }

  function ensureCtx() {
    if (!AC) return null;
    if (!ctx) {
      ctx = new AC();
      master = ctx.createGain();
      master.gain.value = 0.62;
      const comp = ctx.createDynamicsCompressor();
      master.connect(comp);
      comp.connect(ctx.destination);
      noise = ctx.createBuffer(1, Math.floor(ctx.sampleRate * 0.4), ctx.sampleRate);
      const d = noise.getChannelData(0);
      for (let i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
      ctx.onstatechange = updateUI;
    }
    return ctx;
  }

  function unlock() {
    if (muted) return;
    const c = ensureCtx();
    if (c && c.state !== 'running') c.resume().then(updateUI, () => {});
    if (c && c.state === 'running') offGesture();
  }
  const gestureEvents = ['pointerdown', 'keydown', 'touchend', 'click'];
  const offGesture = () => gestureEvents.forEach((e) => removeEventListener(e, unlock, true));
  gestureEvents.forEach((e) => addEventListener(e, unlock, { capture: true, passive: true }));

  function hit(t, freq, q, dur, gain, type) {
    const s = ctx.createBufferSource();
    s.buffer = noise;
    s.playbackRate.value = rnd(0.8, 1.25);
    const f = ctx.createBiquadFilter();
    f.type = type || 'bandpass';
    f.frequency.value = freq;
    f.Q.value = q;
    const g = ctx.createGain();
    g.gain.setValueAtTime(gain, t);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    s.connect(f); f.connect(g); g.connect(master);
    s.start(t, rnd(0, 0.1));
    s.stop(t + dur + 0.03);
  }
  function tone(t, freq, dur, gain, drop, type) {
    const o = ctx.createOscillator();
    o.type = type || 'sine';
    o.frequency.setValueAtTime(freq, t);
    if (drop) o.frequency.exponentialRampToValueAtTime(freq * drop, t + dur);
    const g = ctx.createGain();
    g.gain.setValueAtTime(gain, t);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    o.connect(g); g.connect(master);
    o.start(t);
    o.stop(t + dur + 0.03);
  }
  const live = () => !muted && running();

  const sound = {
    key() { // sharp strike + type-bar thud
      const t = ctx.currentTime;
      hit(t, rnd(2400, 4200), 0.8, 0.028, 1.0);
      hit(t + 0.008, rnd(900, 1300), 1.1, 0.06, 0.55);
      tone(t, rnd(150, 200), 0.06, 0.55, 0.5);
    },
    space() { // deeper bar
      const t = ctx.currentTime;
      hit(t, 650, 0.7, 0.09, 0.95, 'lowpass');
      tone(t, 96, 0.11, 0.85, 0.55);
    },
    ret() { // carriage slide + bell
      const t = ctx.currentTime;
      const s = ctx.createBufferSource();
      s.buffer = noise; s.loop = true;
      const f = ctx.createBiquadFilter();
      f.type = 'bandpass'; f.Q.value = 1.6;
      f.frequency.setValueAtTime(420, t);
      f.frequency.exponentialRampToValueAtTime(2600, t + 0.28);
      const g = ctx.createGain();
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(0.38, t + 0.05);
      g.gain.exponentialRampToValueAtTime(0.0001, t + 0.3);
      s.connect(f); f.connect(g); g.connect(master);
      s.start(t); s.stop(t + 0.34);
      tone(t + 0.3, 2093, 1.3, 0.2); // bell
      tone(t + 0.3, 3136, 0.9, 0.1);
      tone(t + 0.3, 4186, 0.5, 0.05);
      hit(t + 0.3, 1800, 1.2, 0.05, 0.6); // carriage stop
    },
  };
  function play(kind, fast) {
    if (!live()) return;
    const now = performance.now();
    if (kind !== 'ret' && now - lastSnd < (fast ? 38 : 20)) return;
    lastSnd = now;
    sound[kind]();
  }

  btnS && btnS.addEventListener('click', () => {
    // Decide from what the visitor saw: a context created by this very click is already
    // "running", which must not be mistaken for "sound was on, so mute it".
    const shown = btnS.dataset.s;
    if (shown === 'off') muted = false;
    else if (shown === 'on') muted = true;
    try { localStorage.setItem('mg-tw-muted', muted ? '1' : '0'); } catch (e) { /* ignore */ }
    if (!muted) { const c = ensureCtx(); c && c.resume().then(updateUI, () => {}); }
    updateUI();
  });

  /* ---------- typing ---------- */
  let idx = 0, timer = null, state = 'idle', active = false, prog = 0, floorOff = false, curW = null, kTimer = null;

  const lineOf = (w) => w.node.getBoundingClientRect().top;
  const wave = (el, dx, dy, ms) => el.animate && el.animate(
    [{ transform: 'translate(0,0)' }, { transform: `translate(${dx}px,${dy}px)` }, { transform: 'translate(0,0)' }],
    { duration: ms, easing: 'ease-out' });

  function setCur(w) {
    if (curW && curW !== w) curW.node.classList.remove('cur', 'k');
    curW = w;
    if (w) w.node.classList.add('cur');
  }
  function strike(w) {
    if (!w) return;
    w.node.classList.add('k');
    clearTimeout(kTimer);
    kTimer = setTimeout(() => w.node.classList.remove('k'), 140);
  }
  function lit(col) { col && col.classList.add('live'); }

  function apply(u, fast) {
    const w = u.w;
    if (u.k === 'c') {
      lit(w.col);
      setCur(w);
      w.t.textContent = w.chars.slice(0, u.i + 1).join('');
      strike(w);
      play('key', fast);
      if (!fast) wave(w.view, rnd(-1.2, 1.2), rnd(0.2, 1.6), 70);
    } else if (u.k === 's') {
      const nw = w.nextW;
      const wrap = nw && Math.abs(lineOf(nw) - lineOf(w)) > 8;
      if (wrap && !fast) { play('ret'); wave(w.view, 12, 0, 260); } else play('space', fast);
      if (nw) setCur(nw);
    } else {
      play('ret');
      wave(w.view, 14, 0, 300);
      if (w.nextCol) { lit(w.nextCol.col); setCur(w.nextCol.first); }
    }
  }
  function delayFor(u) {
    if (u.k === 'c') {
      const last = u.i === u.w.chars.length - 1;
      const ch = u.w.chars[u.i];
      let d = rnd(34, 78);
      if (u.i === 0) d += rnd(10, 50);
      if (last && /[.،,؛:!؟?]$/.test(u.w.full)) d += 90;
      return ch ? d : 40;
    }
    if (u.k === 's') {
      const w = u.w;
      let d = rnd(70, 140);
      if (/[.،,؛:!؟?]$/.test(w.full)) d += rnd(180, 320);
      return d;
    }
    return 760;
  }

  function schedule(first) {
    if (timer || state !== 'run' || !active) return;
    timer = setTimeout(tick, first ? 650 : 0);
  }
  function tick() {
    timer = null;
    if (state !== 'run' || !active || document.hidden) return;
    if (idx >= total) { finish(); return; }
    const floor = floorOff ? 0 : Math.floor(Math.min(1, prog * 1.15) * total);
    const fast = idx < floor;
    const u = units[idx++];
    apply(u, fast);
    if (idx >= total) { timer = setTimeout(finish, 500); return; }
    timer = setTimeout(tick, fast ? 9 : delayFor(u));
  }
  function finish() {
    timer = null;
    state = 'done';
    setCur(null);
    sec.classList.add('tw-done');
  }
  function completeAll() {
    clearTimeout(timer); timer = null;
    units.forEach((u) => { if (u.k === 'c') u.w.t.textContent = u.w.chars.slice(0, u.i + 1).join(''); });
    cols.forEach((c) => c && c.classList.add('live'));
    idx = total;
    finish();
  }
  function reset() {
    clearTimeout(timer); timer = null;
    units.forEach((u) => { if (u.k === 'c') u.w.t.textContent = ''; });
    cols.forEach((c, i) => c && c.classList.toggle('live', i === 0));
    idx = 0; state = 'run'; floorOff = true;
    sec.classList.remove('tw-done');
    setCur(firstW);
  }

  btnR && btnR.addEventListener('click', () => {
    unlock();
    reset();
    active = true;
    schedule(true);
  });

  /* ---------- scroll wiring ---------- */
  function measure() {
    const r = sec.getBoundingClientRect(), vh = innerHeight;
    const span = Math.max(1, r.height - vh);
    prog = Math.min(1, Math.max(0, -r.top / span));
    if (r.bottom < vh * 0.4) { // scrolled past: finish silently
      if (state !== 'done') completeAll();
      active = false;
      return;
    }
    const on = r.top < vh * 0.2;
    if (on && !active) {
      active = true;
      if (state === 'idle') { state = 'run'; setCur(firstW); }
      schedule(units.length && idx === 0);
    } else if (!on && active) {
      active = false;
      clearTimeout(timer); timer = null;
    }
    if (active) schedule(false);
  }
  addEventListener('scroll', () => requestAnimationFrame(measure), { passive: true });
  addEventListener('resize', measure);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) schedule(false); });

  /* ---------- init ---------- */
  cols.forEach((c, i) => c && c.classList.toggle('live', i === 0));
  setCur(firstW);
  if (ctl) { ctl.hidden = false; updateUI(); }
  measure();
})();
