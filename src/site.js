/* CoreCreationTech — multi-page behaviour: dropdown / mega menu, mobile sub-menus,
   portfolio filter, blog TOC highlight, copy-link. No dependencies. */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const hoverable = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ---------- desktop dropdowns (hover, click, keyboard) ---------- */
  const dds = $$('[data-dd]');
  const close = (dd, focus) => { dd.classList.remove('open'); const t = $('[data-dd-trigger]', dd); t.setAttribute('aria-expanded', 'false'); if (focus) t.focus(); };
  const open = dd => { dds.forEach(o => o !== dd && close(o)); dd.classList.add('open'); $('[data-dd-trigger]', dd).setAttribute('aria-expanded', 'true'); };
  dds.forEach(dd => {
    const trig = $('[data-dd-trigger]', dd), panel = $('.dd-panel', dd); let t;
    if (hoverable) {
      dd.addEventListener('mouseenter', () => { clearTimeout(t); open(dd); });
      dd.addEventListener('mouseleave', () => { t = setTimeout(() => close(dd), 160); });
    }
    trig.addEventListener('click', e => {               // first tap opens on touch; second follows the link
      if (!dd.classList.contains('open')) { e.preventDefault(); open(dd); }
    });
    trig.addEventListener('keydown', e => {
      if (e.key === 'ArrowDown' || ((e.key === 'Enter' || e.key === ' ') && !dd.classList.contains('open'))) { e.preventDefault(); open(dd); const f = $('a', panel); f && f.focus(); }
    });
    panel.addEventListener('keydown', e => {
      const links = $$('a', panel), i = links.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); (links[i + 1] || links[0]).focus(); }
      if (e.key === 'ArrowUp') { e.preventDefault(); (links[i - 1] || links[links.length - 1]).focus(); }
    });
    dd.addEventListener('focusout', () => setTimeout(() => { if (!dd.contains(document.activeElement)) close(dd); }, 0));
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') dds.forEach(dd => dd.classList.contains('open') && close(dd, dd.contains(document.activeElement))); });
  document.addEventListener('click', e => dds.forEach(dd => !dd.contains(e.target) && close(dd)));

  /* ---------- mobile sub-menus ---------- */
  $$('.mm-toggle').forEach(b => b.addEventListener('click', () => {
    const sub = document.getElementById(b.getAttribute('aria-controls')); const on = b.getAttribute('aria-expanded') !== 'true';
    b.setAttribute('aria-expanded', String(on)); sub.hidden = !on;
  }));

  /* ---------- portfolio filter (works without JS via ?category=) ---------- */
  const filters = $$('.work-list [data-filter]');
  filters.forEach(f => f.addEventListener('click', e => {
    e.preventDefault(); const v = f.dataset.filter;
    filters.forEach(x => { x.classList.toggle('is-on', x === f); x.toggleAttribute('aria-current', x === f); });
    $$('.work-grid-all .proj').forEach(p => { p.hidden = v !== 'all' && p.dataset.cat !== v; });
    history.replaceState(null, '', f.href);
    if (window.ScrollTrigger) window.ScrollTrigger.refresh();
  }));

  /* ---------- blog: highlight current heading in the TOC ---------- */
  const tocLinks = $$('.toc a');
  if (tocLinks.length && 'IntersectionObserver' in window) {
    const map = new Map(tocLinks.map(a => [decodeURIComponent(a.hash.slice(1)), a]));
    const io = new IntersectionObserver(en => en.forEach(x => { if (x.isIntersecting) { tocLinks.forEach(a => a.classList.remove('is-on')); map.get(x.target.id)?.classList.add('is-on'); } }), { rootMargin: '-20% 0px -70% 0px' });
    map.forEach((_, id) => { const h = document.getElementById(id); h && io.observe(h); });
  }

  /* ---------- copy link ---------- */
  $$('[data-copy-link]').forEach(b => b.addEventListener('click', async () => {
    const url = b.dataset.copyLink, old = b.textContent;
    try { await navigator.clipboard.writeText(url); b.textContent = 'Link copied ✓'; } catch { window.prompt('Copy this link:', url); }
    setTimeout(() => { b.textContent = old; }, 2000);
  }));

  /* ---------- "#contact" links on pages that have the enquiry form ---------- */
  if ($('#enquiry') && location.hash === '#enquiry') setTimeout(() => $('#contact')?.scrollIntoView({ block: 'start' }), 300);
})();
