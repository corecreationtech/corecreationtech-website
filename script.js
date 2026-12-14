/* first-touch source tracking (UTM + external referrer) for the enquiry form */
(() => { try {
  if (sessionStorage.getItem('cct_src')) return;
  const q = new URLSearchParams(location.search), t = {};
  ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(k => { const v = q.get(k); if (v) t[k] = v.slice(0, 120); });
  if (document.referrer && new URL(document.referrer).host !== location.host) t.referrer = document.referrer.slice(0, 300);
  sessionStorage.setItem('cct_src', JSON.stringify(t));
} catch (e) {} })();
/* ==========================================================
   CoreCreationTech — site script
   Works without GSAP (CSS + IntersectionObserver fallback);
   when GSAP + ScrollTrigger load from the CDN they add
   parallax, scrubbed process line and magnetic buttons.
   ========================================================== */
const __cctMain = () => {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const hasGSAP = () => !!(window.gsap && window.ScrollTrigger);
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;


  /* ======================================================
     1. PRELOADER  →  hero entrance  →  robot greeting
     ====================================================== */
  const pre = $('#preloader');
  const countEl = $('#plCount');
  const hero = $('.hero');
  const robotEl = $('#robot');
  const robotVideo = robotEl ? $('video', robotEl) : null;
  if (!location.hash && 'scrollRestoration' in history) history.scrollRestoration = 'manual';
  if (!location.hash && window.scrollY) window.scrollTo({ top: 0, behavior: 'instant' });
  if (pre) document.body.classList.add('is-loading');

  let shown = 0, target = 0;
  const tickCount = () => {
    shown += (target - shown) * 0.12;
    if (target - shown < 0.5) shown = target;
    if (countEl) countEl.textContent = Math.round(shown);
    if (shown < 100) requestAnimationFrame(tickCount);
  };
  requestAnimationFrame(tickCount);

  // Download the robot video once (with progress) and hand it to the banner as a blob,
  // so scrubbing never buffers. Falls back to the plain file path (e.g. file://).
  async function loadRobotVideo() {
    const src = robotVideo && robotVideo.dataset.src;
    if (!src) return;
    try {
      const res = await fetch(src);
      if (!res.ok || !res.body) throw new Error('fetch failed');
      const total = +res.headers.get('Content-Length') || 0;
      const reader = res.body.getReader();
      const chunks = []; let got = 0;
      for (;;) {
        const { done, value } = await reader.read();
        if (done) break;
        chunks.push(value); got += value.length;
        if (total && target < 100) target = Math.max(target, Math.min(95, (got / total) * 95));
      }
      robotVideo.dataset.src = URL.createObjectURL(new Blob(chunks, { type: 'video/mp4' }));
    } catch (_) { /* keep original path */ }
  }

  // The page no longer waits for the robot video: it is revealed as soon as the fonts are
  // ready or after 500 ms (whichever comes first, hard cap 1200 ms). The video keeps loading
  // in the background and the poster image shows until it is ready.
  // Data-saver and small screens skip the in-memory download and let the video stream.
  const liteVideo = !!(navigator.connection && navigator.connection.saveData) || window.innerWidth < 768;
  const videoReady = pre && robotVideo && !liteVideo ? loadRobotVideo() : Promise.resolve();
  if (pre) target = 90;
  const fontsReady = document.fonts ? document.fonts.ready.catch(() => {}) : Promise.resolve();
  const quickTime = new Promise(r => setTimeout(r, reduced ? 0 : 500));
  const maxTime = new Promise(r => setTimeout(r, 1200));   // hard cap
  let revealed = false;

  Promise.race([fontsReady, quickTime, maxTime]).then(() => {
    if (revealed) return; revealed = true;
    target = 100;
    setTimeout(revealPage, reduced ? 0 : 350);
  });

  function revealPage() {
    if (!pre) return;
    let userScrolled = false;
    const lockTop = () => { if (!location.hash && !userScrolled && window.scrollY) window.scrollTo({ top: 0, behavior: 'instant' }); };
    const markUser = () => { userScrolled = true; };
    window.addEventListener('wheel', markUser, { passive: true, once: true });
    window.addEventListener('touchstart', markUser, { passive: true, once: true });
    pre.classList.add('leave');
    document.body.classList.remove('is-loading');
    lockTop();
    requestAnimationFrame(lockTop);
    setTimeout(() => { hero && hero.classList.add('in'); lockTop(); }, reduced ? 0 : 380);
    // Start the robot as the curtain lifts (or as soon as its video is ready), so the "Hello" wave is seen
    setTimeout(() => videoReady.then(startRobot), reduced ? 0 : 520);
    setTimeout(() => pre.classList.add('gone'), 1500);
  }

  function startRobot() {
    if (!robotEl || robotEl._robotBanner) return;
    if (!window.RobotBanner) {            // robot-banner.js is deferred; wait for it once
      if (document.readyState !== 'complete') window.addEventListener('load', startRobot, { once: true });
      return;
    }
    robotEl._robotBanner = new window.RobotBanner(robotEl, liteVideo ? { track: 'window', preload: 'stream' } : { track: 'window' });
  }

  /* ======================================================
     2. NAVBAR — scrolled state, mobile menu, active link
     ====================================================== */
  const nav = $('#nav');
  const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 40);
  const setHdr = () => document.documentElement.style.setProperty('--hdr', nav.offsetHeight + 'px');
  window.addEventListener('resize', setHdr); setHdr();
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  const burger = $('#burger'), menu = $('#mobileMenu');
  const setMenu = open => {
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    if (open) { setHdr(); menu.hidden = false; requestAnimationFrame(() => menu.classList.add('open')); }
    else { menu.classList.remove('open'); setTimeout(() => { if (!menu.classList.contains('open')) menu.hidden = true; }, 1000); }
    document.body.style.overflow = open ? 'hidden' : '';
    nav.classList.toggle('menu-open', open);
  };
  burger.addEventListener('click', () => setMenu(burger.getAttribute('aria-expanded') !== 'true'));
  $$('a', menu).forEach(a => a.addEventListener('click', () => setMenu(false)));
  window.addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) setMenu(false); });

  const navLinks = $$('.nav-links a');
  const sectionIO = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      navLinks.forEach(a => a.classList.toggle('active', a.getAttribute('href') === '#' + en.target.id));
    });
  }, { rootMargin: '-45% 0px -50% 0px' });
  $$('main section[id]').forEach(s => sectionIO.observe(s));

  /* ======================================================
     3. SCROLL REVEALS (masked headings, fade-ups, cards)
     ====================================================== */
  /* About heading: always 2 lines — shrink the font until the longest line fits its column,
     whatever font the visitor's device ends up using */
  const fitHead = () => {
    const h2 = $('.about .h-lg'); if (!h2) return;
    h2.style.fontSize = '';
    const max = parseFloat(getComputedStyle(h2).fontSize), box = h2.parentElement.clientWidth;
    const widest = Math.max(...$$('.mask > span', h2).map(s => s.scrollWidth));
    if (widest > box) h2.style.fontSize = Math.max(26, Math.floor(max * box / widest) - 1) + 'px';
  };
  fitHead();
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitHead);
  window.addEventListener('resize', fitHead);
  window.addEventListener('load', fitHead);

  const revealEls = $$('.section .h-lg, .section .h-xl, .reveal-up, .reveal-card, .proj, .steps, .about-facts');
  const reveal = el => el.classList.add('in');

  function setupReveals() {
    // Immediately reveal elements already in or above the viewport on load
    const vh = window.innerHeight || 900;
    revealEls.forEach(el => {
      const r = el.getBoundingClientRect();
      if (r.top < vh * 0.96) reveal(el);
    });
    const pending = revealEls.filter(el => !el.classList.contains('in'));
    if (!pending.length) return;
    if (hasGSAP()) {
      ScrollTrigger.batch(pending, {
        start: 'top 95%', once: true,
        onEnter: batch => batch.forEach((el, i) => setTimeout(() => reveal(el), Math.min(i, 4) * 55)),
      });
    } else {
      document.documentElement.classList.add('no-gsap');
      const io = new IntersectionObserver((entries) => {
        let i = 0;
        entries.forEach(en => {
          if (!en.isIntersecting) return;
          const el = en.target; setTimeout(() => reveal(el), Math.min(i++, 4) * 55); io.unobserve(el);
        });
      }, { rootMargin: '0px 0px -4% 0px' });
      pending.forEach(el => io.observe(el));
    }
  }

  /* ======================================================
     4. CARD HOVER — circle grows from where the cursor entered
     ====================================================== */
  $$('.card-hover').forEach(card => {
    card.addEventListener('pointerenter', e => {
      const r = card.getBoundingClientRect();
      const x = e.clientX - r.left, y = e.clientY - r.top;
      const far = Math.max(Math.hypot(x, y), Math.hypot(r.width - x, y), Math.hypot(x, r.height - y), Math.hypot(r.width - x, r.height - y));
      card.style.setProperty('--cx', x + 'px');
      card.style.setProperty('--cy', y + 'px');
      card.style.setProperty('--cs', (far * 2 / 10 + 2).toFixed(1));
    });
  });

  /* ======================================================
     5. COUNT-UP (20–40%)
     ====================================================== */
  const counters = $$('.count');
  const countIO = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      const el = en.target, to = +el.dataset.to, t0 = performance.now(), dur = 1400;
      const step = now => {
        const k = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - k, 3);
        el.textContent = Math.round(to * e);
        if (k < 1) requestAnimationFrame(step);
      };
      if (!reduced) { el.textContent = '0'; requestAnimationFrame(step); }
      countIO.unobserve(el);
    });
  }, { threshold: .6 });
  counters.forEach(c => countIO.observe(c));

  /* ======================================================
     6. GSAP EXTRAS (only if the CDN loaded)
     ====================================================== */
  function setupGSAP() {
    if (!hasGSAP()) return;
    gsap.registerPlugin(ScrollTrigger);

    if (!reduced) {
      // Parallax inside project cards
      $$('.parallax').forEach(el => {
        gsap.fromTo(el, { yPercent: -5 }, {
          yPercent: 5, ease: 'none',
          scrollTrigger: { trigger: el.closest('.proj'), start: 'top bottom', end: 'bottom top', scrub: true },
        });
      });



      // Hero text eases apart slightly as you scroll away
      gsap.to('.ht-l', { x: -40, ease: 'none', scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true } });
      gsap.to('.ht-r', { x: 40, ease: 'none', scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true } });
    }

    // Magnetic buttons (mouse only)
    if (finePointer && !reduced) {
      $$('.magnetic').forEach(btn => {
        const xTo = gsap.quickTo(btn, 'x', { duration: .5, ease: 'power3' });
        const yTo = gsap.quickTo(btn, 'y', { duration: .5, ease: 'power3' });
        btn.addEventListener('pointermove', e => {
          const r = btn.getBoundingClientRect();
          xTo((e.clientX - (r.left + r.width / 2)) * .28);
          yTo((e.clientY - (r.top + r.height / 2)) * .35);
        });
        btn.addEventListener('pointerleave', () => { xTo(0); yTo(0); });
      });
    }
  }

  // GSAP scripts are deferred and run before this one; still guard for slow/blocked CDN
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
  function init() { setupGSAP(); setupReveals(); }

  /* ======================================================
     7. ENQUIRY FORM — validation → WhatsApp
     ====================================================== */
  if (document.getElementById('enquiry')) {
  const form = $('#enquiry'), done = $('#formDone'), sendBtn = $('#sendBtn');
  const F = form.elements;

  // text clean-up: no tags/control characters, single spaces
  const clean = s => String(s || '').replace(/[<>]/g, '').replace(/[\u0000-\u001F\u007F]/g, ' ').replace(/\s+/g, ' ').trim();
  const cleanMulti = s => String(s || '').replace(/[<>]/g, '').replace(/\r/g, '').replace(/[ \t]+/g, ' ').replace(/\n{3,}/g, '\n\n').trim();
  const digits = s => String(s || '').replace(/\D/g, '');
  const normalisePhone = raw => {
    let d = digits(raw);
    if (d.length === 12 && d.startsWith('91')) d = d.slice(2);
    if (d.length === 11 && d.startsWith('0')) d = d.slice(1);
    return d;
  };
  const isChecked = (name, value) => $$(`[name="${name}"]`, form).some(i => i.checked && (!value || i.value === value));

  // One rule per field: returns an error message, or '' when valid
  const rules = {
    name() {
      const v = clean(F.name.value);
      if (!v) return 'Please enter your full name.';
      if (v.length < 2) return 'Name looks too short.';
      if (!/^[\p{L}\p{M} .'-]+$/u.test(v)) return 'Use letters only (no numbers or symbols).';
      if (!/\p{L}.*\p{L}/u.test(v)) return 'Please enter a real name.';
      return '';
    },
    business() {
      const v = clean(F.business.value);
      if (!v) return '';                                         // optional
      if (v.length < 2) return 'Brand name looks too short.';
      if (!/[\p{L}\p{N}]/u.test(v)) return 'Please enter a valid brand name.';
      return '';
    },
    phone() {
      const d = normalisePhone(F.phone.value);
      if (!d) return 'Please enter your WhatsApp number.';
      if (d.length !== 10) return 'Mobile number must be 10 digits.';
      if (!/^[6-9]/.test(d)) return 'Indian mobile numbers start with 6, 7, 8 or 9.';
      if (/^(\d)\1{9}$/.test(d)) return 'Please enter a real mobile number.';
      return '';
    },
    email() {
      const v = clean(F.email.value);
      if (!v) return 'Please enter your email address for confirmation.';
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'Please enter a valid email address.';
      return '';
    },
    services() { return isChecked('services') ? '' : 'Pick at least one service.'; },
    serviceCustom() {
      if (!isChecked('services', 'Custom')) return '';
      const v = clean(F.serviceCustom.value);
      if (!v) return 'Tell us what you need.';
      if (v.length < 3) return 'Please add a little more detail.';
      return '';
    },
    budget() { return isChecked('budget') ? '' : 'Choose a budget range.'; },
    budgetCustom() {
      if (!isChecked('budget', 'Custom')) return '';
      const v = clean(F.budgetCustom.value);
      if (!v) return 'Enter your budget.';
      if (!/\d/.test(v)) return 'Include an amount, e.g. ₹1.5 lakh.';
      return '';
    },
    brief() {
      const v = cleanMulti(F.brief.value);
      if (!v) return '';                                         // optional
      if (v.length < 10) return 'Add a little more detail (10+ characters) or leave it empty.';
      if (v.length > 1000) return 'Please keep it under 1000 characters.';
      return '';
    },
  };

  const fieldBox = name => $(`[data-field="${name}"]`, form);
  const inputOf = name => ({ services: $('[name="services"]', form), budget: $('[name="budget"]', form) }[name] || F[name]);
  const touched = new Set();

  function check(name, show = true) {
    const box = fieldBox(name); if (!box) return true;
    const msg = rules[name]();
    if (show) {
      box.classList.toggle('invalid', !!msg);
      const hasValue = !['services', 'budget'].includes(name) && F[name] && typeof F[name].value === 'string' && F[name].value.trim();
      box.classList.toggle('valid', !msg && !!hasValue);
      const err = $(':scope > .err, :scope > .field-meta > .err', box); if (err) err.textContent = msg;
      const inp = inputOf(name); if (inp && inp.setAttribute) inp.setAttribute('aria-invalid', msg ? 'true' : 'false');
    }
    return !msg;
  }
  const nameFromTarget = t => t.closest('[data-field]') ? t.closest('[data-field]').dataset.field : null;

  // Phone: digits only, formatted "98765 43210", paste of +91… handled
  F.phone.addEventListener('input', () => {
    let d = normalisePhone(F.phone.value).slice(0, 10);
    if (digits(F.phone.value).length > 10 && d.length < 10) d = digits(F.phone.value).slice(-10);
    F.phone.value = d.length > 5 ? d.slice(0, 5) + ' ' + d.slice(5) : d;
  });
  // Name: block digits as you type
  F.name.addEventListener('input', () => { const v = F.name.value.replace(/[0-9<>@#$%^&*_=+{}\[\]|\\/:;"`~!?()]/g, ''); if (v !== F.name.value) F.name.value = v; });

  // Show/hide "Custom" follow-up fields
  $$('[data-reveal]', form).forEach(inp => {
    const group = $$(`[name="${inp.name}"]`, form);
    const sync = () => {
      const box = document.getElementById(inp.dataset.reveal);
      const on = inp.checked; box.hidden = !on;
      if (on && document.activeElement === inp) setTimeout(() => $('input', box).focus(), 30);
      if (!on) { const f = $('[data-field]', box); f.classList.remove('invalid', 'valid'); $('.err', f).textContent = ''; }
    };
    group.forEach(g => g.addEventListener('change', sync));
  });

  // Brief counter
  const counter = $('#briefCount');
  const updateCount = () => { const n = F.brief.value.length; counter.textContent = `${n} / 1000`; counter.classList.toggle('near', n > 900); };
  F.brief.addEventListener('input', updateCount);

  // Validate on leave; re-validate live once a field has been touched
  form.addEventListener('focusout', e => {
    const n = nameFromTarget(e.target); if (!n || n === 'services' || n === 'budget') return;
    if (e.target.value && e.target.value.trim()) { touched.add(n); check(n); }
  });
  form.addEventListener('input', e => { const n = nameFromTarget(e.target); if (n && touched.has(n)) check(n); });
  form.addEventListener('change', e => {
    const n = nameFromTarget(e.target); if (!n) return;
    touched.add(n); check(n);
    if (n === 'services') check('serviceCustom', touched.has('serviceCustom'));
    if (n === 'budget') check('budgetCustom', touched.has('budgetCustom'));
  });

  /* ---- 3-step flow ---- */
  const STEP_FIELDS = { 1: ['name', 'business', 'email', 'phone'], 2: ['services', 'serviceCustom'], 3: ['budget', 'budgetCustom', 'brief'] };
  const STEP_NAMES = ['About you', 'Project', 'Budget'];
  const panels = $$('.fstep', form), dots = $$('.fsteps li'), fbar = $('#fbar');
  let current = 1;
  const stepOf = name => +Object.keys(STEP_FIELDS).find(k => STEP_FIELDS[k].includes(name));

  function showStep(n, focus = true) {
    if (n === current) return;
    const dir = n > current ? 'enter-fwd' : 'enter-back';
    panels.forEach(p => { const on = +p.dataset.step === n; p.hidden = !on; p.classList.remove('enter-fwd', 'enter-back', 'is-active'); if (on) { void p.offsetWidth; p.classList.add(dir, 'is-active'); } });
    current = n;
    dots.forEach((d, i) => { d.classList.toggle('is-current', i + 1 === n); d.classList.toggle('is-done', i + 1 < n); });
    fbar.style.width = (n / 3 * 100) + '%';
    const card = $('.form-card');
    if (card.getBoundingClientRect().top < 70) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    if (focus) setTimeout(() => { const f = $('input:not([type=hidden]):not([tabindex="-1"]), textarea', panels[n - 1]); if (f) f.focus({ preventScroll: true }); }, 350);
  }
  function validateStep(n) {
    let bad = null;
    STEP_FIELDS[n].forEach(f => { touched.add(f); if (!check(f) && !bad) bad = f; });
    if (bad) {
      const box = fieldBox(bad); box.classList.remove('shake'); void box.offsetWidth; box.classList.add('shake');
      const fe = $('input:not([type=hidden]), textarea', box); if (fe) fe.focus({ preventScroll: true });
      box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    return !bad;
  }
  $$('.fnext', form).forEach(b => b.addEventListener('click', () => { if (validateStep(current)) showStep(current + 1); }));
  $$('.fback', form).forEach(b => b.addEventListener('click', () => showStep(current - 1)));
  form.addEventListener('keydown', e => {
    if (e.key !== 'Enter' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'BUTTON' || current === 3) return;
    e.preventDefault(); if (validateStep(current)) showStep(current + 1);
  });
  dots.forEach((d, i) => d.addEventListener('click', () => { if (i + 1 < current) showStep(i + 1); }));

  form.addEventListener('submit', e => {
    e.preventDefault();
    if (current < 3) { if (validateStep(current)) showStep(current + 1); return; }   // Enter key on steps 1–2 = Next
    if (F.website.value) { playThanks(); return; }               // bot filled the trap → pretend success

    const order = ['name', 'business', 'email', 'phone', 'services', 'serviceCustom', 'budget', 'budgetCustom', 'brief'];
    let firstBad = null;
    order.forEach(n => { touched.add(n); if (!check(n) && !firstBad) firstBad = n; });
    if (firstBad) {
      if (stepOf(firstBad) !== current) showStep(stepOf(firstBad), false);
      const box = fieldBox(firstBad);
      box.scrollIntoView({ behavior: 'smooth', block: 'center' });
      const focusEl = $('input:not([type=hidden]), textarea', box); if (focusEl) focusEl.focus({ preventScroll: true });
      return;
    }

    // Send to our mailbox through send.php (no WhatsApp redirect)
    const fd = new FormData();
    fd.append('name', clean(F.name.value));
    fd.append('business', clean(F.business.value));
    fd.append('email', clean(F.email.value));
    fd.append('phone', normalisePhone(F.phone.value));
    $$('[name="services"]:checked', form).forEach(i => fd.append('services[]', i.value));
    fd.append('serviceCustom', clean(F.serviceCustom.value));
    fd.append('budget', ($('[name="budget"]:checked', form) || {}).value || '');
    fd.append('budgetCustom', clean(F.budgetCustom.value));
    fd.append('brief', cleanMulti(F.brief.value));
    fd.append('website', F.website.value);
    // where the visitor came from (first-touch UTM kept for the visit)
    try {
      const t = JSON.parse(sessionStorage.getItem('cct_src') || '{}');
      fd.append('source_page', location.pathname + location.hash);
      ['referrer', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(k => { if (t[k]) fd.append(k, t[k]); });
    } catch (e) { fd.append('source_page', location.pathname); }

    setSending(true); sendErr.hidden = true;
    // send.php emails the enquiry and saves it for the admin panel
    fetch(form.getAttribute('action') || 'send.php', { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
      .then(r => ((r.headers.get('content-type') || '').includes('json') ? r.json() : null)).catch(() => null)
      .then(d => {
        setSending(false);
        if (d && d.ok) { playThanks(); return; }
        if (d && d.field && fieldBox(d.field)) {           // server spotted a bad field
          const box = fieldBox(d.field); showStep(stepOf(d.field), false);
          box.classList.add('invalid'); const er = $('.err', box); if (er) er.textContent = d.error;
          box.scrollIntoView({ behavior: 'smooth', block: 'center' }); return;
        }
        showSendError((d && d.error) || "Sorry, we couldn't send your enquiry. Please try again, or message us on WhatsApp.");
      });
  });

  const sendErr = $('#sendErr'), sendLabel = $('span', sendBtn);
  function setSending(on) {
    sendBtn.disabled = on; sendBtn.classList.toggle('is-sending', on);
    sendLabel.textContent = on ? 'Sending…' : 'Send Enquiry';
  }
  function showSendError(msg) { sendErr.textContent = msg; sendErr.hidden = false; }

  /* Thank-you video: plays over the form after a successful submit,
     then the form comes back empty at step 1. */
  const thanks = $('#formThanks'), tv = $('#thanksVideo'), tbar = $('#thanksBar');
  let thanksOn = false, pausedByHide = false;
  const loadThanks = () => { if (tv && !tv.getAttribute('src')) { tv.src = tv.dataset.src; tv.preload = 'auto'; tv.load(); } };
  form.addEventListener('focusin', loadThanks, { once: true });

  function resetForm() {
    form.reset(); touched.clear();
    $$('[data-field]', form).forEach(b => { b.classList.remove('invalid', 'valid', 'shake'); const er = $('.err', b); if (er) er.textContent = ''; });
    $$('[aria-invalid]', form).forEach(i => i.removeAttribute('aria-invalid'));
    $$('[data-reveal]', form).forEach(i => { const box = document.getElementById(i.dataset.reveal); if (box) box.hidden = true; });
    updateCount();
    done.hidden = true; form.hidden = false; $('.fsteps').hidden = false; $('.fbar').hidden = false;
    showStep(1, false);
  }
  function finishThanks() {
    if (!thanksOn) return;
    thanksOn = false; pausedByHide = false;
    try { tv.pause(); } catch (_) {}
    resetForm();
    thanks.classList.remove('is-on');
    setTimeout(() => { if (!thanksOn) thanks.hidden = true; }, 600);
  }
  function playThanks() {
    if (sendErr) sendErr.hidden = true;
    if (!tv) { showDone(); return; }
    loadThanks();
    thanksOn = true; thanks.hidden = false; void thanks.offsetWidth; thanks.classList.add('is-on');
    $('.form-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
    tbar.style.width = '0%';
    try { tv.currentTime = 0; } catch (_) {}
    tv.muted = false;
    const p = tv.play();
    if (p && p.catch) p.catch(() => { tv.muted = true; tv.play().catch(() => { finishThanks(); showDone(); }); });
    // WhatsApp opens in another tab/app: hold the video until the visitor is back
    if (document.hidden) { tv.pause(); pausedByHide = true; }
  }
  if (tv) {
    tv.addEventListener('ended', finishThanks);
    tv.addEventListener('error', () => { if (thanksOn) { finishThanks(); } });
    tv.addEventListener('timeupdate', () => { if (tv.duration) tbar.style.width = (tv.currentTime / tv.duration * 100) + '%'; });
    $('#thanksSkip').addEventListener('click', finishThanks);
    document.addEventListener('visibilitychange', () => {
      if (!thanksOn) return;
      if (document.hidden) { if (!tv.paused) { tv.pause(); pausedByHide = true; } }
      else if (pausedByHide) { pausedByHide = false; tv.play().catch(() => { tv.muted = true; tv.play().catch(finishThanks); }); }
    });
  }

  function showDone() {
    form.hidden = true; done.hidden = false; $('.fsteps').hidden = true; $('.fbar').hidden = true;
    done.focus({ preventScroll: true });
    done.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  $('#editForm').addEventListener('click', resetForm);

  }

  /* ======================================================
     8. FOOTER WORD — letters rise with the scroll, fill on hover
     Scrubbed (not a one-time trigger), so the motion happens while
     the word is actually on screen and finishes when it is fully visible.
     ====================================================== */
  const big = $('.foot-big');
  if (big) {
    const txt = big.textContent.trim();
    big.setAttribute('aria-label', txt);
    big.innerHTML = '<span class="fb-in">' + [...txt].map(ch => `<span class="fl" aria-hidden="true">${ch}</span>`).join('') + '</span>';
    const inner = $('.fb-in', big), letters = $$('.fl', big), n = letters.length, stagger = 0.06;
    let bigTick = false;
    const drawBig = () => {
      bigTick = false;
      const vh = window.innerHeight, r = big.getBoundingClientRect();
      // 0 when the word's top touches the bottom of the screen → 1 when the whole word is visible
      const p = reduced ? 1 : Math.max(0, Math.min(1, (vh - r.top) / (r.height + 40)));
      const ep = 1 - Math.pow(1 - p, 2);
      inner.style.transform = `translateX(${((1 - ep) * 14).toFixed(2)}%)`;   // drifts left as you scroll down
      letters.forEach((el, i) => {
        const lp = Math.max(0, Math.min(1, p * (1 + n * stagger) - i * stagger));
        const e = 1 - Math.pow(1 - lp, 3);
        el.style.transform = `translateY(${((1 - e) * 105).toFixed(2)}%) rotate(${((1 - e) * 8).toFixed(2)}deg)`;
        el.style.opacity = (0.15 + 0.85 * e).toFixed(3);
      });
    };
    const onBig = () => { if (!bigTick) { bigTick = true; requestAnimationFrame(drawBig); } };
    window.addEventListener('scroll', onBig, { passive: true });
    window.addEventListener('resize', onBig);
    drawBig();
  }

  /* ======================================================
     9. PROCESS — rail fills with scroll, active step, live counter
     ====================================================== */
  if (document.querySelector('.steps')) {
  const steps = $$('.step'), rail = $('.steps-rail'), railFill = $('#processFill');
  const pcRoll = $('#pcRoll'), pcName = $('#pcName'), pcBar = $('#pcBar');
  const stepNames = steps.map(s => $('h3', s).textContent);
  let activeStep = -1, procTick = false;
  function updateProcess() {
    procTick = false;
    if (!rail) return;
    const mid = window.innerHeight * 0.55;
    const r = rail.getBoundingClientRect();
    const p = Math.max(0, Math.min(1, (mid - r.top) / r.height));
    railFill.style.transform = `scaleY(${p.toFixed(4)})`;
    let idx = 0;
    steps.forEach((s, i) => { if ($('.step-dot', s).getBoundingClientRect().top < mid) idx = i; });
    if (idx !== activeStep) {
      activeStep = idx;
      steps.forEach((s, i) => s.classList.toggle('is-active', i === idx));
      document.dispatchEvent(new CustomEvent('procstep', { detail: idx }));
      if (pcRoll) pcRoll.style.transform = `translateY(${-idx * 100 / steps.length}%)`;
      if (pcBar) pcBar.style.width = ((idx + 1) / steps.length * 100) + '%';
      if (pcName) { pcName.style.opacity = 0; setTimeout(() => { pcName.textContent = stepNames[idx]; pcName.style.opacity = 1; }, 200); }
    }
  }
  const onProcScroll = () => { if (!procTick) { procTick = true; requestAnimationFrame(updateProcess); } };
  window.addEventListener('scroll', onProcScroll, { passive: true });
  window.addEventListener('resize', onProcScroll);
  updateProcess();

  }

  /* ======================================================
     10. PROCESS ROBOT — idle ↔ points left at the steps (no jump cuts)
     Own playhead on a keyframe-every-frame video; loops play back-and-forth
     and every change of mind simply reverses:
       idle A 0.08–2.4 · raise 2.45→4.4 · hold 4.4–6.05 · lower →7.5 · idle B 7.55–8.25
     Desktop: robot travels in the right column beside the steps.
     Tablet/mobile: robot sits bottom-right inside the active card.
     ====================================================== */
  if (document.getElementById('procRobot')) {
  const pr = $('#procRobot');
  if (pr) {
    const v = $('video', pr), glide = $('.pr-glide', pr), side = $('.process-side'), stepsEl = $('.steps');
    const allSteps = $$('.step');
    v.muted = true; v.playsInline = true; v.preload = 'auto';
    // load robot-process.mp4 only when its section is within 600 px of the viewport
    let prLoaded = false;
    const loadPr = () => {
      if (prLoaded || v.getAttribute('src')) return; prLoaded = true;
      fetch(v.dataset.src).then(r => { if (!r.ok) throw 0; return r.blob(); })
        .then(bl => { v.src = URL.createObjectURL(bl); })
        .catch(() => { v.src = v.dataset.src; });
    };
    if ('IntersectionObserver' in window) {
      const prIO = new IntersectionObserver(ens => { if (ens.some(en => en.isIntersecting)) { prIO.disconnect(); loadPr(); } }, { rootMargin: '600px 0px' });
      prIO.observe(pr.closest('.process-sec') || pr);
    } else loadPr();

    const IDLE_A = [0.08, 2.4], RAISE = 2.45, HOLD = [4.4, 6.05], LOW_END = 7.5, IDLE_B = [7.55, 8.25];
    let t = 0.08, dir = 1, mode = 'idle', last = 0, raf = 0, visible = false, lastSeek = -1, ready = false;
    let reraise = false, pendingJump = false, lastTarget = null;
    const pingpong = ([a, b]) => { if (t >= b) dir = -1; else if (t <= a) dir = 1; };
    function step(dt) {
      if (mode === 'show' && reraise) {                  // new card: arm drops quickly, then rises again
        if (t > RAISE + 0.03) dir = -1; else { reraise = false; dir = 1; }
      } else if (mode === 'show') {
        if (t < HOLD[0]) dir = 1; else if (t <= HOLD[1]) pingpong(HOLD); else dir = -1;
      } else {
        if (t <= RAISE) pingpong(IDLE_A); else if (t < HOLD[0]) dir = -1; else if (t < LOW_END) dir = 1; else pingpong(IDLE_B);
      }
      const speed = (mode === 'show' && reraise) ? 3.2 : (mode === 'show' && t < RAISE) ? 1.6 : 1;
      t = Math.max(0, Math.min(9.9, t + dir * dt * speed));
      if (!v.seeking && Math.abs(t - lastSeek) >= 1 / 48) { lastSeek = t; v.currentTime = t; }
    }
    function loop(ts) {
      raf = 0;
      const dt = last ? Math.min(0.05, (ts - last) / 1000) : 0; last = ts;
      if (ready) step(dt);
      if (visible) raf = requestAnimationFrame(loop); else last = 0;
    }
    v.addEventListener('loadeddata', () => { ready = true; v.pause(); v.currentTime = t; }, { once: true });
    new IntersectionObserver(([en]) => {
      visible = en.isIntersecting;
      if (visible) { pr.classList.add('in'); if (!raf) raf = requestAnimationFrame(loop); }
    }, { rootMargin: '100px' }).observe(pr.closest('.process-sec') || $('#process') || stepsEl);

    const cardMode = () => true;                          // robot always lives in the active card
    let activeIdx = 0, hovered = null, host = null;

    // move the single robot element between the side column and card slots (quick fade)
    function moveTo(parent) {
      if (host === parent) return;
      host = parent;
      if (!pr.parentNode) { parent.appendChild(pr); return; }
      pr.classList.add('swap');
      setTimeout(() => {
        parent.appendChild(pr);
        if (pendingJump) { pendingJump = false; reraise = false; t = RAISE; lastSeek = -1; }   // hidden by the fade: arm down, then raise
        requestAnimationFrame(() => pr.classList.remove('swap'));
      }, 250);
    }
    function place() {
      const target = hovered || allSteps[activeIdx];
      if (target !== lastTarget) {
        if (lastTarget && mode === 'show' && t > RAISE) { if (cardMode()) pendingJump = true; else reraise = true; }
        lastTarget = target;
      }
      if (cardMode()) {
        glide.style.transform = '';
        moveTo($('.card-slot', target));
      } else {
        moveTo(side);
        const sr = side.getBoundingClientRect(), cr = target.getBoundingClientRect(), rh = pr.offsetHeight;
        const y = (cr.top + cr.height / 2) - sr.top - rh * 0.40;   // raised hand ≈ 40% down the robot
        glide.style.transform = `translateY(${Math.max(0, Math.min(sr.height - rh, y)).toFixed(0)}px)`;
      }
    }
    const show = card => { mode = 'show'; if (card) hovered = card; place(); };
    const idle = () => { mode = cardMode() && stepsVisible ? 'show' : 'idle'; hovered = null; place(); };

    document.addEventListener('procstep', e => { activeIdx = e.detail; if (!hovered) place(); });
    window.addEventListener('resize', () => place());

    // hover (mouse) — any layout
    if (window.matchMedia('(hover: hover)').matches) {
      allSteps.forEach(st => st.addEventListener('pointerenter', () => show(st)));
      stepsEl.addEventListener('pointerleave', idle);
    }
    // tap — any layout
    const canHover = window.matchMedia('(hover: hover)').matches;
    let tapTimer = 0;
    allSteps.forEach(st => st.addEventListener('click', () => {
      show(st);
      if (!canHover) { clearTimeout(tapTimer); tapTimer = setTimeout(() => { hovered = null; place(); }, 4000); }
    }));
    // card layout: point at the active card while the steps are on screen
    let stepsVisible = false;
    new IntersectionObserver(([en]) => {
      stepsVisible = en.isIntersecting;
      if (cardMode()) { mode = stepsVisible ? 'show' : 'idle'; }
    }, { threshold: .15 }).observe(stepsEl);

    place();
    window.__procRobot = { get t() { return t; }, get mode() { return mode; }, get host() { return host && (host.className || host.tagName); } };
  }
  }
};
// all content is server-rendered, so the script can start right away (it is loaded with defer)
__cctMain();
