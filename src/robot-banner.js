/*!
 * RobotBanner v2 — CoreCreationTech hero mascot
 * Plain JavaScript, no React/Node/build step. Include with <script src="src/robot-banner.js" defer>.
 *
 * Phases
 *   greeting : 0 → 2.2s wave + full voice clip ("Hello, welcome to CoreCreationTech!", 3.6s).
 *              Tries to play WITH sound. If the browser blocks sound, the wave plays silently and the
 *              whole greeting (wave + voice from the start) plays once on the visitor's first click/tap/key.
 *   idle     : cursor in centre zone / stopped / outside banner → "alive" loop (blinks, smiles, nods)
 *   track    : cursor in left or right zone → head follows cursor (scrubbed, lerped)
 *
 * How it stays glitch-free
 *   Two stacked <video>s share one in-memory file:
 *     A = scrubber (paused, currentTime driven by rAF lerp)  → greeting + left/right tracking
 *     B = idle player (plays natively, forward loop)          → centre alive loop
 *   Switching between them is a short opacity cross-fade, only ever at a front-facing pose,
 *   so there is never a frame jump. In the centre zone nothing seeks, so vertical mouse
 *   movement cannot cause jitter.
 *
 * Video requirements (robot-banner.mp4 supplied in /assets):
 *   - keyframe on every frame from 0 → 10.3s (instant scrubbing)
 *   - keyframe at IDLE_START (16.667s)
 */
(function (global) {
  'use strict';

  const DEFAULTS = {
    // --- timeline (seconds) ---
    greetEnd:   2.2,     // greeting wave 0 → 2.2 (voice keeps talking until ~3.4s over the idle loop)
    voice: 'assets/robot-greeting.mp3',  // separate voice file so it is never cut off
    voiceWindowMs: 45000, // if the browser blocked sound: first click/tap/key within 45 s plays the greeting with voice
    leftFull:   5.15,    // full-left look (3.6–5.15 is an identical static hold; 5.15 avoids a dead zone)
    centerL:    6.05,    // first fully front-facing frame after the left→centre turn
    centerR:    7.2,     // last front-facing frame before the centre→right turn
    rightFull:  8.6,     // full-right look
    idleStart:  16.667,  // calm idle loop: blink + smile only (skips the arm/mouth move around 14–16s)
    idleEnd:    19.25,   // … loops seamlessly back to idleStart

    // --- zones (normalised cursor X across the banner, or window if track:'window') ---
    zoneL: 0.38,         // < 0.38 → left tracking
    zoneR: 0.62,         // > 0.62 → right tracking
    hysteresis: 0.02,    // must move 2% past an edge to leave the centre zone (prevents flapping)

    // --- feel ---
    ease: 0.08,          // lerp per 60fps frame (frame-rate independent)
    fadeMs: 260,
    parallaxPx: 8,       // whole robot drifts up to 8px toward the cursor (0 = off)         // cross-fade between idle loop and tracking
    idleDelay: 1600,     // ms without mouse movement → return to idle
    track: 'banner',     // 'banner' → zones use banner width, leaving banner = idle
                         // 'window' → zones use window width, leaving window = idle
    preload: 'blob',     // 'blob' = whole file in memory (zero buffering); falls back to stream
    fps: 24,
  };

  class RobotBanner {
    constructor(root, options) {
      this.root = root;
      this.a = root.querySelector('video');
      this.soundBtn = root.querySelector('[data-rb-sound]');
      this.o = Object.assign({}, DEFAULTS, options || {});

      this.phase = 'loading';   // loading | greeting | idle | track | toIdle
      this.T = this.o.centerL;  // smoothed scrub time for video A
      this.targetT = this.T;
      this.nx = 0.5;            // normalised cursor X
      this.inside = false;      // cursor over banner / window
      this.lastMove = 0;
      this.lastSeek = -1;
      this.rafId = 0;
      this.lastTs = 0;
      this.visible = true;
      this.destroyed = false;
      this.objectUrl = null;
      this.voiceRequested = false;   // voice has been started (or a start is pending)
      this.loadedAt = performance.now();
      this.halfFrame = 0.5 / this.o.fps;

      this._tick = this._tick.bind(this);
      this._onMove = this._onMove.bind(this);
      this._onLeave = this._onLeave.bind(this);
      this._onWinOut = this._onWinOut.bind(this);
      this._unlockAudio = this._unlockAudio.bind(this);

      this._init();
    }

    /* ================= setup ================= */

    async _init() {
      const a = this.a;
      prepVideo(a);

      // Idle player B: same file, stacked on top, starts hidden
      const b = this.b = a.cloneNode(false);
      b.removeAttribute('poster');
      b.removeAttribute('aria-label');
      b.setAttribute('aria-hidden', 'true');
      prepVideo(b);
      b.muted = true;
      // Float wrapper: both videos move together (gentle hover + cursor drift)
      const wrap = this.wrap = document.createElement('div');
      wrap.className = 'rb__float';
      a.parentNode.insertBefore(wrap, a);
      wrap.appendChild(a);
      wrap.appendChild(b);

      // Voice: separate audio element, always played from the start
      const voiceSrc = this.root.dataset.voice || this.o.voice;
      if (voiceSrc) {
        this.voice = new Audio();
        this.voice.preload = 'auto';
        this.voice.src = voiceSrc;
        this.voice.addEventListener('ended', () => { this.voiceDone = true; this._removeUnlock(); });
      }
      a.muted = true;            // video itself never makes sound

      const fade = `opacity ${this.o.fadeMs}ms ease`;
      a.style.transition = fade; b.style.transition = fade;
      a.style.opacity = '1';     b.style.opacity = '0';

      // Load the file once (blob), share it between both videos
      const src = a.dataset.src || a.getAttribute('src');
      let url = src;
      if (this.o.preload === 'blob' && src && !src.startsWith('blob:')) {
        try {
          const res = await fetch(src);
          if (!res.ok) throw new Error(res.status);
          const blob = await res.blob();
          if (this.destroyed) return;
          url = this.objectUrl = URL.createObjectURL(blob);
        } catch (_) { /* file:// or CORS → stream */ }
      }
      if (this.destroyed) return;
      a.src = url; b.src = url;

      // Input
      window.addEventListener('pointermove', this._onMove, { passive: true });
      if (this.o.track === 'banner') this.root.addEventListener('pointerleave', this._onLeave);
      document.documentElement.addEventListener('mouseleave', this._onLeave);
      window.addEventListener('pointerout', this._onWinOut);
      window.addEventListener('blur', this._onLeave);
      UNLOCK_EVENTS.forEach(e => window.addEventListener(e, this._unlockAudio, { passive: true }));
      if (this.soundBtn) this.soundBtn.addEventListener('click', this._unlockAudio);

      // Pause everything when scrolled out of view
      if ('IntersectionObserver' in window) {
        this.io = new IntersectionObserver(([e]) => {
          this.visible = e.isIntersecting;
          const rect = e.boundingClientRect;
          this.inBanner = rect.height < 2 ? (this.inBanner !== false) : e.intersectionRatio >= 0.35;   // ignore the empty box before the video loads
          if (this.inBanner) this.seenBanner = true;
          if (!this.visible) { if (!this.b.paused) this.b.pause(); }
          else { if (this.phase === 'idle') this._playIdle(); this._wake(); }
          // Sound belongs to the banner only: leaving it stops the voice, and if the visitor
          // scrolled on without hearing it, the greeting stays silent from then on.
          if (!this.inBanner && this.seenBanner) this._leaveBanner();
        }, { threshold: [0, 0.35, 0.6] });
        this.io.observe(this.root);
      }

      await Promise.all([loaded(a), loaded(b)]);
      if (this.destroyed) return;
      b.currentTime = this.o.idleStart;   // park B at the start of the idle loop
      this._startGreeting();
    }

    async _startGreeting() {
      const a = this.a;
      a.currentTime = 0;
      this._setPhase('greeting');
      try {
        await a.play();                       // muted video → allowed almost everywhere
      } catch (_) {
        // blocked (e.g. iOS Low Power Mode): show the still robot; the first tap plays the greeting
        this.motionBlocked = true;
        if (!this.destroyed) this._afterGreeting();
        return;
      }
      if (this.destroyed) { a.pause(); return; }
      this._wake();
      this._playVoice(true);
    }

    // Try to start the voice. Browsers refuse sound before the first click/tap/key.
    _playVoice(isAutoplay) {
      if (!this.voice || this.voiceRequested || this.voiceDone || this.inBanner === false) return;
      this.voiceRequested = true;
      this.voice.currentTime = 0;
      this.voice.play().then(() => {
        this.root.classList.remove('rb-needs-sound');
        this._removeUnlock();
      }).catch(() => {
        this.voiceRequested = false;          // blocked → wait for first interaction
        if (isAutoplay && !this.destroyed) this.root.classList.add('rb-needs-sound');
      });
    }

    // First click / tap / key: play the full greeting (wave + voice) once, with sound
    // Only removes itself once the voice really started (a touchstart, for example,
    // is not accepted by browsers as permission for sound — the following touchend is).
    _unlockAudio() {
      if (this.destroyed || this.voiceRequested || this.voiceDone) return;
      if (this.inBanner === false) return;              // tap happened below the banner → no sound
      if (this.phase === 'loading') {                  // tapped before the video was ready: start it now
        this.pendingTap = true;
        try { this.a.play().catch(() => {}); this.a.pause(); } catch (_) {}   // gesture "unlocks" the video on iOS
        if (this.voice) { const v = this.voice; v.muted = true; v.play().then(() => { v.pause(); v.currentTime = 0; v.muted = false; }).catch(() => { v.muted = false; }); }   // …and the voice
      }
      if (!this.voice) { if (this.motionBlocked) { this.motionBlocked = false; this._replayGreeting(); } return; }
      if (this.phase === 'loading') return;
      if (performance.now() - this.loadedAt > this.o.voiceWindowMs) {
        this._removeUnlock();
        this.root.classList.remove('rb-needs-sound');
        return;
      }
      this.voiceRequested = true;
      this.voice.currentTime = 0;
      this.voice.play().then(() => {
        if (this.destroyed) return;
        this._removeUnlock();
        this.root.classList.remove('rb-needs-sound');
        this._replayGreeting();
      }).catch(() => {
        this.voiceRequested = false;
        // sound still refused, but the tap is enough to play the wave on phones that blocked it
        if (this.motionBlocked && !this.destroyed) { this.motionBlocked = false; this._replayGreeting(); }
      });
      if (this.motionBlocked) { this.motionBlocked = false; this._replayGreeting(); }
    }

    _replayGreeting() {   // voice already playing from 0 → restart the wave in sync
      const a = this.a;
      clearTimeout(this.pauseTimer);
      this.a.style.opacity = '1';
      this.b.style.opacity = '0';
      this.pauseTimer = setTimeout(() => { if (this.phase !== 'idle') this.b.pause(); }, this.o.fadeMs + 40);
      this._setPhase('greeting');
      a.currentTime = Math.min(this.voice.currentTime, 0.3);
      a.play().catch(() => {});
      this._wake();
    }

    _leaveBanner() {
      if (this.voice && !this.voice.paused) { this.voice.pause(); this.voice.currentTime = 0; }
      this.voiceDone = true;
      this._removeUnlock();
      this.root.classList.remove('rb-needs-sound');
    }

    _removeUnlock() {
      UNLOCK_EVENTS.forEach(e => window.removeEventListener(e, this._unlockAudio));
    }

    _afterGreeting() {
      const a = this.a;
      a.pause();
      // Pill stays a few seconds after the wave if sound is still locked
      if (this.root.classList.contains('rb-needs-sound')) {
        clearTimeout(this.pillTimer);
        this.pillTimer = setTimeout(() => this.root.classList.remove('rb-needs-sound'), 6000);
      }
      // 2.2s is front-facing, same as centerL → seamless hand-off
      this.T = this.targetT = this.o.centerL;
      this._seek(this.T, true);
      const zone = this._zone();
      if (zone === 'C') this._enterIdle();
      else this._enterTrack(zone);
    }

    /* ================= input ================= */

    _onMove(e) {
      if (e.pointerType === 'touch' && e.buttons === 0) return;
      let x, inside;
      if (this.o.track === 'banner') {
        const r = this.root.getBoundingClientRect();
        x = (e.clientX - r.left) / r.width;
        inside = e.clientX >= r.left && e.clientX <= r.right &&
                 e.clientY >= r.top  && e.clientY <= r.bottom;
      } else {
        x = e.clientX / window.innerWidth;
        inside = true;
      }
      this.nx = Math.max(0, Math.min(1, x));
      this.inside = inside;
      this._drift(inside ? (this.nx - 0.5) * 2 : 0);
      this.lastMove = performance.now();
      this._wake();
    }

    _onLeave() { this.inside = false; this._drift(0); this._wake(); }

    _drift(k) {   // k: -1 … 1
      if (this.wrap) this.wrap.style.translate = `${(k * this.o.parallaxPx).toFixed(1)}px 0`;
    }
    _onWinOut(e) { if (!e.relatedTarget && e.pointerType !== 'touch') this._onLeave(); }

    // 'L' | 'C' | 'R' with hysteresis around the centre zone
    _zone() {
      const o = this.o;
      if (!this.inside) return 'C';
      if (performance.now() - this.lastMove > o.idleDelay) return 'C';
      const inIdle = this.phase === 'idle';
      const l = inIdle ? o.zoneL - o.hysteresis : o.zoneL;
      const r = inIdle ? o.zoneR + o.hysteresis : o.zoneR;
      if (this.nx < l) return 'L';
      if (this.nx > r) return 'R';
      return 'C';
    }

    _timeForX(nx) {
      const o = this.o;
      if (nx <= o.zoneL) {                       // 0 → zoneL  maps  leftFull → centerL
        const k = nx / o.zoneL;
        return o.leftFull + k * (o.centerL - o.leftFull);
      }
      if (nx >= o.zoneR) {                       // zoneR → 1  maps  centerR → rightFull
        const k = (nx - o.zoneR) / (1 - o.zoneR);
        return o.centerR + k * (o.rightFull - o.centerR);
      }
      return nx < 0.5 ? o.centerL : o.centerR;
    }

    /* ================= state changes ================= */

    _setPhase(p) { this.phase = p; this.root.dataset.phase = p; }

    _enterIdle() {
      this._setPhase('idle');
      this.a.style.opacity = '0';
      this.b.style.opacity = '1';
      this._playIdle();
      this._wake();
    }

    _playIdle() {
      const b = this.b;
      if (!this.visible || !b.paused) return;
      if (b.currentTime < this.o.idleStart || b.currentTime >= this.o.idleEnd) b.currentTime = this.o.idleStart;
      b.play().catch(() => {});
    }

    _enterTrack(zone) {
      const o = this.o;
      if (this.phase === 'idle') {
        // Start A at the front-facing frame on the side we're heading to, then cross-fade
        this.T = zone === 'L' ? o.centerL : o.centerR;
        this._seek(this.T, true);
        this.a.style.opacity = '1';
        this.b.style.opacity = '0';
        clearTimeout(this.pauseTimer);
        this.pauseTimer = setTimeout(() => {
          if (this.phase !== 'idle') this.b.pause();     // keep its playhead for next time
        }, o.fadeMs + 40);
      }
      this._setPhase('track');
      this._wake();
    }

    /* ================= render loop ================= */

    _wake() {
      if (!this.destroyed && !this.rafId && this.visible && this.phase !== 'loading') {
        this.lastTs = performance.now();
        this.rafId = requestAnimationFrame(this._tick);
      }
    }

    _tick(ts) {
      this.rafId = 0;
      const o = this.o;
      const dt = Math.min(0.1, (ts - this.lastTs) / 1000);
      this.lastTs = ts;
      let keepGoing = true;

      if (this.phase === 'greeting') {
        if (this.a.currentTime >= o.greetEnd || this.a.ended) this._afterGreeting();
      }

      else if (this.phase === 'idle') {
        // Seamless forward loop of the alive clip
        if (this.b.currentTime >= o.idleEnd) this.b.currentTime = o.idleStart;
        const zone = this._zone();
        if (zone !== 'C') this._enterTrack(zone);
        else if (performance.now() - this.lastMove > o.idleDelay) this._drift(0);
      }

      else { // 'track' or 'toIdle'
        const zone = this._zone();
        if (zone === 'C') {
          // glide head back to the nearest front-facing frame, then hand over to idle loop
          if (this.phase !== 'toIdle') this._setPhase('toIdle');
          this.targetT = this.T <= o.centerL ? o.centerL
                       : this.T >= o.centerR ? o.centerR
                       : this.T;                                  // already front-facing
        } else {
          if (this.phase !== 'track') this._setPhase('track');
          this.targetT = this._timeForX(this.nx);
        }

        const k = 1 - Math.pow(1 - o.ease, dt * 60);              // ease 0.08 @ 60fps
        this.T += (this.targetT - this.T) * k;
        if (Math.abs(this.targetT - this.T) < 0.004) this.T = this.targetT;
        this._seek(this.T);

        if (this.phase === 'toIdle' && Math.abs(this.T - this.targetT) < 0.03 && !this.a.seeking) {
          this._enterIdle();
        }
      }

      // Sleep when nothing is moving (tracking settled and no idle-delay timer pending)
      if (this.phase === 'track' && this.T === this.targetT && !this.a.seeking) {
        const wait = o.idleDelay - (performance.now() - this.lastMove);
        keepGoing = false;
        clearTimeout(this.sleepTimer);
        if (this.inside && wait > 0) this.sleepTimer = setTimeout(() => this._wake(), wait + 20);
      }

      if (keepGoing && this.visible) this.rafId = requestAnimationFrame(this._tick);
    }

    _seek(t, force) {
      const a = this.a;
      // Never queue seeks: if the decoder is busy, the newest value is applied next frame
      if (!force && (a.seeking || Math.abs(t - this.lastSeek) < this.halfFrame)) return;
      this.lastSeek = t;
      a.currentTime = t;
    }

    /* ================= teardown ================= */

    destroy() {
      this.destroyed = true;
      cancelAnimationFrame(this.rafId);
      this.rafId = 0;
      clearTimeout(this.pauseTimer);
      clearTimeout(this.sleepTimer);
      clearTimeout(this.pillTimer);
      if (this.voice) { this.voice.pause(); this.voice.src = ''; }
      window.removeEventListener('pointermove', this._onMove);
      this.root.removeEventListener('pointerleave', this._onLeave);
      document.documentElement.removeEventListener('mouseleave', this._onLeave);
      window.removeEventListener('pointerout', this._onWinOut);
      window.removeEventListener('blur', this._onLeave);
      this._removeUnlock();
      if (this.soundBtn) this.soundBtn.removeEventListener('click', this._unlockAudio);
      if (this.io) this.io.disconnect();
      this.a.pause();
      if (this.b) { this.b.pause(); this.b.remove(); }
      if (this.wrap) { this.wrap.parentNode.insertBefore(this.a, this.wrap); this.wrap.remove(); }
      if (this.objectUrl) URL.revokeObjectURL(this.objectUrl);
    }
  }

  /* ================= helpers ================= */

  // Events browsers accept as permission to play sound
  const UNLOCK_EVENTS = ['pointerdown', 'pointerup', 'mousedown', 'keydown', 'touchend', 'click'];

  function prepVideo(v) {
    v.playsInline = true;
    v.setAttribute('playsinline', '');
    v.preload = 'auto';
    v.loop = false;
    v.controls = false;
    v.disablePictureInPicture = true;
  }

  // Resolves when the first frame is ready — or after a few seconds anyway. Some phones (iOS in
  // Low Power Mode, data-saver) don't load video data until a tap, and the banner must not get stuck.
  function loaded(v, ms = 3500) {
    if (v.readyState >= 2) return Promise.resolve();
    return new Promise(r => {
      const done = () => { clearTimeout(t); r(); };
      const t = setTimeout(done, ms);
      v.addEventListener('loadeddata', done, { once: true });
      try { if (v.readyState === 0) v.load(); } catch (_) {}
    });
  }

  global.RobotBanner = RobotBanner;

  // Auto-init: <div data-robot-banner data-track="banner|window" data-ease="0.08" data-idle-delay="1600">
  function autoInit() {
    document.querySelectorAll('[data-robot-banner]').forEach(el => {
      if (el._robotBanner) return;
      const d = el.dataset, opts = {};
      if (d.track) opts.track = d.track;
      if (d.ease) opts.ease = parseFloat(d.ease);
      if (d.idleDelay) opts.idleDelay = parseInt(d.idleDelay, 10);
      if (d.zoneL) opts.zoneL = parseFloat(d.zoneL);
      if (d.zoneR) opts.zoneR = parseFloat(d.zoneR);
      if (d.preload) opts.preload = d.preload;
      el._robotBanner = new RobotBanner(el, opts);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', autoInit);
  else autoInit();
})(window);
