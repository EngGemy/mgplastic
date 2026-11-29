/* MG home: typewriter for the vision + mission block.
 *
 * - Every [data-tw] element is typed word by word, letter by letter, like a real typewriter.
 * - Sound: every clack is rendered ONCE up front (OfflineAudioContext) and only played back,
 *   so all keys sound the same. No random pitch, no per-key node graphs, nothing dropped.
 * - Arabic stays correct: each word keeps an invisible full-word ghost for layout; the typed
 *   prefix is one string drawn on top, so letters join and re-shape like in a text field.
 * - Scroll-assisted: scrolling ahead speeds typing up (never skips). Scrolling past finishes it.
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
  const PUNCT = /[.،,؛:!؟?]$/;

  /* ---------- build the typing script ---------- */
  const units = [];   // {k:'c' char | 's' space | 'r' return, w, i}
  const cols = [];    // .mani-col wrappers, in reading order
  const groups = [];  // per-element word lists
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
    let html = '';
    const words = [];
    parts.forEach((p) => {
      if (p === null) { if (words.length) html += ' '; return; }
      words.push(p);
      html += `<span class="w${p.hl ? ' hl' : ''}"><span class="g">${esc(p.w)}</span><span class="t"></span></span>`;
    });
    el.innerHTML = `<span class="sr">${esc(full)}</span><span class="tv" aria-hidden="true">${html}</span>`;
    const ws = [...el.querySelectorAll('.w')];
    const col = el.closest('.mani-col');
    const view = el.querySelector('.tv');
    cols.push(col);
    const objs = ws.map((node, wi) => ({
      node, col, view, t: node.querySelector('.t'),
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

  /* ---------- controls ---------- */
  const ctl = document.getElementById('twCtl');
  const btnS = document.getElementById('twSound');
  const btnR = document.getElementById('twReplay');

  /* ---------- sound ----------
   * Rendered once. Playback is just a buffer source per key, through one shared gain + compressor.
   */
  const AC = window.AudioContext || window.webkitAudioContext;
  const OAC = window.OfflineAudioContext || window.webkitOfflineAudioContext;
  const soundOK = !!(AC && OAC);
  const SR = 44100;
  const bank = { key: [], space: [], ret: [] };
  const rr = { key: 0, space: 0, ret: 0 };
  let ctx = null, master = null, lastSnd = 0, muted = false;
  try { muted = localStorage.getItem('mg-tw-muted') === '1'; } catch (e) { /* private mode */ }
  const running = () => !!ctx && ctx.state === 'running';

  // deterministic white noise, so the rendered clacks are identical on every visit
  function noiseBuf(oc, dur, seed) {
    const b = oc.createBuffer(1, Math.floor(SR * dur), SR);
    const d = b.getChannelData(0);
    let s = seed >>> 0 || 1;
    for (let i = 0; i < d.length; i++) {
      s ^= s << 13; s ^= s >>> 17; s ^= s << 5;
      d[i] = ((s >>> 0) / 4294967296) * 2 - 1;
    }
    return b;
  }
  function env(g, t, peak, dur) {
    g.gain.setValueAtTime(peak, t);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
  }

  // one key: a bright type-bar strike + a short platen thump
  function renderKey(seed) {
    const oc = new OAC(1, Math.floor(SR * 0.09), SR);
    const n = oc.createBufferSource();
    n.buffer = noiseBuf(oc, 0.05, seed);
    const bp = oc.createBiquadFilter();
    bp.type = 'bandpass'; bp.frequency.value = 2600; bp.Q.value = 1.4;
    const g1 = oc.createGain();
    env(g1, 0, 0.9, 0.022);
    n.connect(bp); bp.connect(g1); g1.connect(oc.destination);
    n.start(0);

    const o = oc.createOscillator();
    o.type = 'sine';
    o.frequency.setValueAtTime(190, 0);
    o.frequency.exponentialRampToValueAtTime(95, 0.04);
    const g2 = oc.createGain();
    env(g2, 0, 0.55, 0.05);
    o.connect(g2); g2.connect(oc.destination);
    o.start(0); o.stop(0.06);
    return oc.startRendering();
  }

  // space bar: a deeper, softer thud
  function renderSpace(seed) {
    const oc = new OAC(1, Math.floor(SR * 0.2), SR);
    const n = oc.createBufferSource();
    n.buffer = noiseBuf(oc, 0.12, seed);
    const lp = oc.createBiquadFilter();
    lp.type = 'lowpass'; lp.frequency.value = 1100;
    const g1 = oc.createGain();
    env(g1, 0, 0.7, 0.09);
    n.connect(lp); lp.connect(g1); g1.connect(oc.destination);
    n.start(0);

    const o = oc.createOscillator();
    o.type = 'sine';
    o.frequency.setValueAtTime(120, 0);
    o.frequency.exponentialRampToValueAtTime(70, 0.1);
    const g2 = oc.createGain();
    env(g2, 0, 0.6, 0.12);
    o.connect(g2); g2.connect(oc.destination);
    o.start(0); o.stop(0.13);
    return oc.startRendering();
  }

  // return: carriage slide, a stop clack, then a bell
  function renderReturn() {
    const oc = new OAC(1, Math.floor(SR * 1.7), SR);
    const n = oc.createBufferSource();
    n.buffer = noiseBuf(oc, 0.4, 7);
    const bp = oc.createBiquadFilter();
    bp.type = 'bandpass'; bp.Q.value = 2;
    bp.frequency.setValueAtTime(500, 0);
    bp.frequency.exponentialRampToValueAtTime(2400, 0.3);
    const g1 = oc.createGain();
    g1.gain.setValueAtTime(0.0001, 0);
    g1.gain.exponentialRampToValueAtTime(0.5, 0.04);
    g1.gain.exponentialRampToValueAtTime(0.0001, 0.34);
    n.connect(bp); bp.connect(g1); g1.connect(oc.destination);
    n.start(0); n.stop(0.36);

    const t0 = 0.34;
    const stop = oc.createBufferSource();
    stop.buffer = noiseBuf(oc, 0.05, 99);
    const sbp = oc.createBiquadFilter();
    sbp.type = 'bandpass'; sbp.frequency.value = 1800; sbp.Q.value = 1.2;
    const gs = oc.createGain();
    env(gs, t0, 0.6, 0.05);
    stop.connect(sbp); sbp.connect(gs); gs.connect(oc.destination);
    stop.start(t0);

    // bell: fundamental + two inharmonic partials, long decay
    [[1046.5, 0.22, 1.4], [2093, 0.09, 0.9], [2886, 0.05, 0.5]].forEach(([f, amp, dur]) => {
      const o = oc.createOscillator();
      o.type = 'sine';
      o.frequency.value = f;
      const g = oc.createGain();
      env(g, t0, amp, dur);
      o.connect(g); g.connect(oc.destination);
      o.start(t0); o.stop(t0 + dur + 0.02);
    });
    return oc.startRendering();
  }

  if (soundOK) {
    const jobs = [];
    for (let i = 0; i < 4; i++) jobs.push(renderKey(1000 + i * 77).then((b) => bank.key.push(b)));
    for (let i = 0; i < 2; i++) jobs.push(renderSpace(5000 + i * 91).then((b) => bank.space.push(b)));
    jobs.push(renderReturn().then((b) => bank.ret.push(b)));
    Promise.all(jobs).catch(() => { /* sound stays off, typing still works */ });
  } else if (btnS) {
    btnS.remove();
  }

  function ensureCtx() {
    if (!AC) return null;
    if (!ctx) {
      ctx = new AC();
      master = ctx.createGain();
      master.gain.value = 0.85;
      const comp = ctx.createDynamicsCompressor();
      comp.threshold.value = -10;
      comp.ratio.value = 4;
      master.connect(comp);
      comp.connect(ctx.destination);
      ctx.onstatechange = updateUI;
    }
    return ctx;
  }

  function updateUI() {
    if (!btnS || !ctl) return;
    const s = muted ? 'off' : running() ? 'on' : 'ask';
    btnS.dataset.s = s;
    btnS.setAttribute('aria-pressed', String(s === 'on'));
    btnS.lastElementChild.textContent = ctl.dataset[s === 'ask' ? 'enable' : s];
  }

  // the first real gesture on the page unlocks audio (browser rule)
  function unlock() {
    if (muted || !soundOK) return;
    const c = ensureCtx();
    if (c && c.state !== 'running') c.resume().then(updateUI, () => {});
    if (c && c.state === 'running') offGesture();
  }
  const gestureEvents = ['pointerdown', 'keydown', 'touchend', 'click'];
  const offGesture = () => gestureEvents.forEach((e) => removeEventListener(e, unlock, true));
  gestureEvents.forEach((e) => addEventListener(e, unlock, { capture: true, passive: true }));

  function play(kind, fast) {
    if (muted || !running() || !bank[kind].length) return;
    const now = performance.now();
    if (now - lastSnd < (fast ? 30 : 8)) return; // only guards same-frame duplicates
    lastSnd = now;
    const list = bank[kind];
    const src = ctx.createBufferSource();
    src.buffer = list[rr[kind]++ % list.length];
    const g = ctx.createGain();
    g.gain.value = fast ? 0.5 : 1;
    src.connect(g); g.connect(master);
    src.start();
  }

  btnS && btnS.addEventListener('click', () => {
    // decide from what the visitor saw on the button
    const shown = btnS.dataset.s;
    muted = shown === 'on';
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
    w.node.classList.add('k');
    clearTimeout(kTimer);
    kTimer = setTimeout(() => w.node.classList.remove('k'), 140);
  }
  const lit = (col) => col && col.classList.add('live');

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
      let d = rnd(34, 78);
      if (u.i === 0) d += rnd(10, 50);
      if (u.i === u.w.chars.length - 1 && PUNCT.test(u.w.full)) d += 90;
      return d;
    }
    if (u.k === 's') return rnd(70, 140) + (PUNCT.test(u.w.full) ? rnd(180, 320) : 0);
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
    cols.forEach((c) => lit(c));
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
      schedule(idx === 0);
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
  if (ctl) ctl.hidden = false;
  updateUI();
  measure();
})();
