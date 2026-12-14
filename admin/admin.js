/* CoreCreationTech — Admin CMS UI (no libraries) */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const body = document.body;
  const csrf = () => ($('input[name=csrf]') || {}).value || '';
  const store = { get(k) { try { return localStorage.getItem(k); } catch { return null; } }, set(k, v) { try { localStorage.setItem(k, v); } catch {} } };
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- toasts ---------- */
  const toast = (msg, type = 'ok') => {
    const box = $('#toasts'); if (!box) return;
    const t = document.createElement('div'); t.className = 'toast ' + type; t.textContent = msg; box.append(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; setTimeout(() => t.remove(), 300); }, 3500);
  };
  window.cctToast = toast;
  $$('[data-flash]').forEach(f => { if (f.classList.contains('ok')) setTimeout(() => { f.style.transition = 'opacity .4s'; f.style.opacity = '0'; setTimeout(() => f.remove(), 400); }, 4000); });

  const post = async (data, url = location.pathname) => {
    const fd = data instanceof FormData ? data : Object.entries(data).reduce((f, [k, v]) => { [].concat(v).forEach(x => f.append(k, x)); return f; }, new FormData());
    if (!fd.has('csrf')) fd.append('csrf', csrf());
    const r = await fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf() }, credentials: 'same-origin' });
    let j = {}; try { j = await r.json(); } catch {}
    if (!r.ok || j.ok === false) throw new Error(j.error || (j.errors || []).join(' ') || 'Something went wrong. Please try again.');
    return j;
  };

  /* ---------- confirm dialog ---------- */
  const dlg = $('#confirm');
  const ask = (msg, title = 'Are you sure?') => new Promise(res => {
    if (!dlg || !dlg.showModal) return res(window.confirm(msg));
    $('[data-title]', dlg).textContent = title; $('[data-msg]', dlg).textContent = msg;
    dlg.returnValue = ''; dlg.showModal();
    dlg.addEventListener('close', () => res(dlg.returnValue === 'yes'), { once: true });
  });
  document.addEventListener('submit', async e => {
    const f = e.target, btn = e.submitter;
    const msg = (btn && btn.dataset.confirm) || f.dataset.confirm;
    if (msg && !f.dataset.ok) {
      e.preventDefault();
      if (await ask(msg)) { f.dataset.ok = '1'; btn && btn.name ? (f.append(Object.assign(document.createElement('input'), { type: 'hidden', name: btn.name, value: btn.value })), f.submit()) : f.requestSubmit ? f.requestSubmit(btn) : f.submit(); }
      return;
    }
    if (btn) btn.classList.add('busy');
  }, true);

  /* ---------- sidebar ---------- */
  if (store.get('cct.side') === 'c') body.classList.add('collapsed');
  $$('[data-collapse]').forEach(b => b.addEventListener('click', () => { body.classList.toggle('collapsed'); store.set('cct.side', body.classList.contains('collapsed') ? 'c' : 'o'); }));
  $$('[data-open-side]').forEach(b => b.addEventListener('click', () => body.classList.add('side-open')));
  $$('[data-close-side]').forEach(b => b.addEventListener('click', () => body.classList.remove('side-open')));
  const openGroups = new Set(JSON.parse(store.get('cct.grp') || '[]'));
  $$('.grp').forEach(g => {
    if (openGroups.has(g.dataset.grp)) g.classList.add('open');
    $('[data-grp-toggle]', g).addEventListener('click', () => {
      g.classList.toggle('open'); g.classList.contains('open') ? openGroups.add(g.dataset.grp) : openGroups.delete(g.dataset.grp);
      store.set('cct.grp', JSON.stringify([...openGroups]));
    });
  });
  if (!store.get('cct.grp')) $$('.grp').forEach(g => g.classList.add('open'));

  /* ---------- dropdown ---------- */
  $$('[data-dd]').forEach(dd => {
    const menu = $('.dd-menu', dd);
    $('[data-dd-btn]', dd).addEventListener('click', e => { e.stopPropagation(); menu.hidden = !menu.hidden; });
    document.addEventListener('click', e => { if (!dd.contains(e.target)) menu.hidden = true; });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') menu.hidden = true; });
  });

  /* ---------- global search ---------- */
  const gs = $('[data-gsearch]');
  if (gs) {
    const input = $('input', gs), res = $('[data-gs-res]', gs); let timer, ctl, idx = -1;
    const show = items => {
      idx = -1;
      res.innerHTML = items.length ? items.map(i => `<a href="${esc(i.url)}">${esc(i.label)}<small>${esc(i.type)}</small></a>`).join('') : '<p>No results.</p>';
      res.hidden = false;
    };
    input.addEventListener('input', () => {
      clearTimeout(timer); const q = input.value.trim();
      if (q.length < 2) { res.hidden = true; return; }
      timer = setTimeout(async () => {
        ctl && ctl.abort(); ctl = new AbortController();
        res.innerHTML = '<p><span class="spin"></span></p>'; res.hidden = false;
        try { const r = await fetch('?p=api&do=search&q=' + encodeURIComponent(q), { signal: ctl.signal, headers: { 'X-Requested-With': 'fetch' } }); const j = await r.json(); show(j.results || []); }
        catch (err) { if (err.name !== 'AbortError') res.innerHTML = '<p>Search failed.</p>'; }
      }, 220);
    });
    input.addEventListener('keydown', e => {
      const links = $$('a', res); if (!links.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); idx = (idx + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length; links.forEach((l, i) => l.classList.toggle('act', i === idx)); }
      if (e.key === 'Enter') { e.preventDefault(); location.href = (links[idx] || links[0]).href; }
      if (e.key === 'Escape') res.hidden = true;
    });
    gs.addEventListener('submit', e => e.preventDefault());
    document.addEventListener('click', e => { if (!gs.contains(e.target)) res.hidden = true; });
    document.addEventListener('keydown', e => { if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName) && !document.activeElement.isContentEditable) { e.preventDefault(); input.focus(); } });
  }

  /* ---------- list toolbar, per page, bulk ---------- */
  $$('[data-autosubmit] select, [data-autosubmit-check]').forEach(s => s.addEventListener('change', () => s.form.submit()));
  $$('[data-per]').forEach(s => s.addEventListener('change', () => { location.href = s.value; }));
  $$('[data-bulk]').forEach(f => {
    const bar = $('[data-bulkbar]', f), n = $('[data-bulk-n]', f), all = $('[data-check-all]', f);
    const boxes = () => $$('input[name="ids[]"]', f);
    const upd = () => { const c = boxes().filter(b => b.checked).length; bar.hidden = !c; n.textContent = c; all.checked = c && c === boxes().length; all.indeterminate = c && c < boxes().length; };
    all && all.addEventListener('change', () => { boxes().forEach(b => (b.checked = all.checked)); upd(); });
    f.addEventListener('change', e => { if (e.target.name === 'ids[]') upd(); });
  });

  /* ---------- drag to reorder ---------- */
  const dragSort = (list, itemSel, onEnd, handleSel) => {
    let dragged = null;
    list.addEventListener('pointerdown', e => {
      const it = e.target.closest(itemSel); if (!it || it.parentNode !== list) return;
      const h = handleSel ? e.target.closest(handleSel) : null;
      if ((handleSel && (!h || h.closest(itemSel) !== it)) || e.target.closest('input,textarea,button,select,a')) return;
      it.draggable = true;
    });
    list.addEventListener('dragstart', e => { const it = e.target.closest(itemSel); if (!it || it !== e.target || it.parentNode !== list) return; e.stopPropagation(); dragged = it; dragged.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch {} });
    list.addEventListener('dragover', e => {
      if (!dragged) return; e.preventDefault();
      const over = e.target.closest(itemSel); if (!over || over === dragged || over.parentNode !== dragged.parentNode) return;
      const r = over.getBoundingClientRect(); const horiz = getComputedStyle(list).flexDirection === 'row';
      const after = horiz ? e.clientX > r.left + r.width / 2 : e.clientY > r.top + r.height / 2;
      over.parentNode.insertBefore(dragged, after ? over.nextSibling : over);
    });
    list.addEventListener('dragend', e => { if (!dragged) return; e.stopPropagation(); dragged.classList.remove('dragging'); dragged.draggable = false; dragged = null; onEnd && onEnd(); });
  };
  $$('tbody[data-sortable]').forEach(tb => dragSort(tb, 'tr', async () => {
    try { await post({ act: 'crud_reorder', m: tb.dataset.m, 'ids[]': $$('tr', tb).map(r => r.dataset.id) }); toast('Order saved.'); }
    catch (err) { toast(err.message, 'err'); }
  }, '.drag'));

  /* ---------- edit form: tabs, errors, dirty guard ---------- */
  $$('[data-eform]').forEach(form => {
    const tabs = $$('[data-ftab]', form), panels = $$('[data-fpanel]', form);
    const open = k => { tabs.forEach(t => t.classList.toggle('on', t.dataset.ftab === k)); panels.forEach(p => (p.hidden = p.dataset.fpanel !== k)); store.set('cct.tab.' + location.search.replace(/&?edit=[^&]*/, ''), k); };
    tabs.forEach(t => t.addEventListener('click', () => open(t.dataset.ftab)));
    panels.forEach(p => { if ($('.has-err', p)) $(`[data-ftab="${p.dataset.fpanel}"]`, form)?.classList.add('err'); });
    const firstErr = panels.find(p => $('.has-err', p)); if (firstErr) open(firstErr.dataset.fpanel);
    form.addEventListener('invalid', e => { const p = e.target.closest('[data-fpanel]'); if (p && p.hidden) open(p.dataset.fpanel); }, true);
    let dirty = false;
    form.addEventListener('input', () => (dirty = true)); form.addEventListener('change', () => (dirty = true));
    form.addEventListener('submit', () => { dirty = false; $$('[data-rte]', form).forEach(r => r._sync && r._sync()); });
    window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });

  /* ---------- counters ---------- */
  $$('[data-count]').forEach(el => {
    const max = +el.dataset.count, c = document.createElement('span'); c.className = 'cnt';
    const upd = () => { const n = el.value.length; c.textContent = n + ' / ' + max; c.classList.toggle('over', n > max); };
    el.after(c); el.addEventListener('input', upd); upd();
  });

  /* ---------- slug from title ---------- */
  const slugify = s => s.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 150);
  $$('[data-slug-from]').forEach(sl => {
    const src = sl.form && sl.form.elements[sl.dataset.slugFrom]; if (!src) return;
    let touched = sl.hasAttribute('data-locked') || sl.value !== '';
    sl.addEventListener('input', () => { touched = sl.value !== ''; sl.value = sl.value.toLowerCase().replace(/[^a-z0-9-]/g, '-'); });
    src.addEventListener('input', () => { if (!touched) sl.value = slugify(src.value); });
  });

  /* ---------- multi-select filter ---------- */
  $$('[data-multi-q]').forEach(q => q.addEventListener('input', () => {
    const v = q.value.toLowerCase(); $$('label', q.closest('[data-multi]')).forEach(l => (l.hidden = v && !l.textContent.toLowerCase().includes(v)));
  }));

  /* ---------- repeaters ---------- */
  const renumber = list => $$('[data-rep-row]', list).forEach((row, i) => $$('[name]', row).forEach(el => { el.name = el.name.replace(/\[(\d+|__i__)\]/, '[' + i + ']'); }));
  $$('[data-rep]').forEach(rep => {
    const list = $('[data-rep-list]', rep), tpl = $('template', rep);
    $('[data-rep-add]', rep).addEventListener('click', () => {
      list.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__i__', list.children.length)); renumber(list);
      list.lastElementChild.querySelector('input')?.focus();
    });
    dragSort(list, '[data-rep-row]', () => renumber(list), '.drag');
  });
  document.addEventListener('click', e => {
    const del = e.target.closest('[data-rep-del]'); if (!del) return;
    const row = del.closest('[data-rep-row]'), list = row.parentNode; row.remove(); renumber(list);
    list.closest('form')?.dispatchEvent(new Event('change', { bubbles: true }));
  });

  /* ---------- media picker ---------- */
  let lib = null;
  const picker = ({ kind = 'image', multiple = false } = {}) => new Promise(resolve => {
    if (!lib) {
      lib = document.createElement('dialog'); lib.className = 'modal mlib';
      lib.innerHTML = `<div><div class="mlib-top"><h3>Media library</h3><span class="grow"></span><input type="search" placeholder="Search files…" data-q>
        <select data-k><option value="">All files</option><option value="image">Images</option><option value="video">Video</option><option value="audio">Audio</option><option value="document">Documents</option></select>
        <button type="button" class="icon-btn" data-x aria-label="Close">✕</button></div>
        <label class="drop-zone" data-drop>Drop files here or <b>click to upload</b> (images, video, audio, PDF/Office docs)<input type="file" multiple hidden data-file></label>
        <div class="mlib-grid" data-grid></div>
        <div class="mlib-foot"><span class="muted" data-info></span><span class="grow"></span><button type="button" class="btn-ghost" data-more hidden>Load more</button><button type="button" class="btn" data-use disabled>Use selected</button></div></div>`;
      document.body.append(lib);
    }
    const grid = $('[data-grid]', lib), q = $('[data-q]', lib), k = $('[data-k]', lib), use = $('[data-use]', lib), more = $('[data-more]', lib), info = $('[data-info]', lib), drop = $('[data-drop]', lib), file = $('[data-file]', lib);
    let page = 1, sel = new Map(), timer;
    k.value = kind || ''; k.disabled = kind === 'image';
    const card = it => {
      const b = document.createElement('button'); b.type = 'button'; b.dataset.id = it.id;
      b.innerHTML = (it.kind === 'image' ? `<img src="${esc(it.url)}" alt="" loading="lazy">` : `<span class="ficon">${esc((it.name.split('.').pop() || it.kind))}</span>`) + `<small title="${esc(it.name)}">${esc(it.name)}</small>`;
      b._it = it; return b;
    };
    const load = async (reset = true) => {
      if (reset) { page = 1; grid.innerHTML = '<p class="muted"><span class="spin"></span> Loading…</p>'; }
      try {
        const r = await fetch(`?p=api&do=media&kind=${encodeURIComponent(k.value)}&q=${encodeURIComponent(q.value)}&page=${page}`, { headers: { 'X-Requested-With': 'fetch' } }); const j = await r.json();
        if (!j.ok) throw new Error(j.error);
        if (reset) grid.innerHTML = '';
        j.items.forEach(it => grid.append(card(it)));
        if (!grid.children.length) grid.innerHTML = '<p class="muted">No files yet — upload one above.</p>';
        more.hidden = j.meta.page >= j.meta.pages; info.textContent = j.meta.total + ' file(s)';
      } catch (err) { grid.innerHTML = '<p class="muted">Could not load the library.</p>'; }
    };
    const upload = async files => {
      if (!files.length) return; const fd = new FormData(); [...files].forEach(f => fd.append('files[]', f)); fd.append('act', 'media_upload');
      drop.classList.add('loading'); drop.firstChild.textContent = 'Uploading… ';
      try { const j = await post(fd); toast(j.items.length + ' file(s) uploaded.'); (j.errors || []).forEach(m => toast(m, 'err')); await load(); j.items.forEach(it => grid.querySelector(`[data-id="${it.id}"]`)?.click()); }
      catch (err) { toast(err.message, 'err'); }
      drop.classList.remove('loading'); drop.firstChild.textContent = 'Drop files here or ';
    };
    grid.onclick = e => {
      const b = e.target.closest('button[data-id]'); if (!b) return;
      if (kind === 'image' && b._it.kind !== 'image') { toast('Please choose an image.', 'err'); return; }
      if (!multiple) { $$('.sel', grid).forEach(x => x.classList.remove('sel')); sel.clear(); }
      b.classList.toggle('sel'); b.classList.contains('sel') ? sel.set(b.dataset.id, b._it) : sel.delete(b.dataset.id);
      use.disabled = !sel.size; use.textContent = sel.size > 1 ? `Use ${sel.size} files` : 'Use selected';
    };
    grid.ondblclick = e => { if (!multiple && e.target.closest('button[data-id]')) use.click(); };
    q.oninput = () => { clearTimeout(timer); timer = setTimeout(load, 250); };
    k.onchange = () => load();
    more.onclick = () => { page++; load(false); };
    file.onchange = () => { upload(file.files); file.value = ''; };
    drop.ondragover = e => { e.preventDefault(); drop.classList.add('over'); };
    drop.ondragleave = () => drop.classList.remove('over');
    drop.ondrop = e => { e.preventDefault(); drop.classList.remove('over'); upload(e.dataTransfer.files); };
    $('[data-x]', lib).onclick = () => lib.close();
    use.onclick = () => { lib.close(); resolve([...sel.values()]); };
    lib.onclose = () => resolve([]);
    use.disabled = true; use.textContent = 'Use selected'; q.value = '';
    lib.showModal(); load();
  });
  window.cctPicker = picker;

  document.addEventListener('click', async e => {
    const open = e.target.closest('[data-mpick-open]'), clear = e.target.closest('[data-mpick-clear]');
    const box = (open || clear)?.closest('[data-mpick]'); if (!box) return;
    const input = $('input[type=hidden]', box), prev = $('.mpick-prev', box), rm = $('[data-mpick-clear]', box);
    const kind = box.dataset.kind || 'image', byUrl = box.dataset.store === 'url';
    if (clear) { input.value = ''; prev.innerHTML = '<span class="muted">No file chosen</span>'; rm.hidden = true; }
    else { const [it] = await picker({ kind }); if (!it) return; input.value = byUrl ? it.url.replace(/^\.\.\//, '') : it.id;
      if (it.kind !== 'image') { prev.innerHTML = `<span class="ficon">${esc(it.name)}</span>`; rm.hidden = false; box.closest('form')?.dispatchEvent(new Event('change', { bubbles: true })); return; } prev.innerHTML = `<img src="${esc(it.url)}" alt="">`; rm.hidden = false; if (input.name === 'seo[og_image_id]') { const sp = $('[data-sp-img]'); if (sp) sp.innerHTML = `<img src="${esc(it.url)}" alt="">`; } }
    box.closest('form')?.dispatchEvent(new Event('change', { bubbles: true }));
  });

  /* ---------- gallery ---------- */
  $$('[data-gallery]').forEach(g => {
    const list = $('[data-rep-list]', g), nm = g.dataset.name || '_gallery';
    $('[data-gal-add]', g).addEventListener('click', async () => {
      const items = await picker({ kind: 'image', multiple: true });
      items.forEach(it => list.insertAdjacentHTML('beforeend', `<div class="gal-item" data-rep-row><img src="${esc(it.url)}" alt=""><input type="hidden" name="${nm}[__i__][id]" value="${+it.id}"><input type="text" name="${nm}[__i__][caption]" placeholder="Caption" maxlength="255"><button type="button" class="icon-btn red" data-rep-del title="Remove">✕</button></div>`));
      renumber(list); g.closest('form')?.dispatchEvent(new Event('change', { bubbles: true }));
    });
    dragSort(list, '[data-rep-row]', () => renumber(list));
  });

  /* ---------- rich text editor ---------- */
  $$('[data-rte]').forEach(rte => {
    const area = $('.rte-area', rte), src = $('.rte-src', rte);
    area.innerHTML = src.value;
    rte._sync = () => { if (!rte.classList.contains('code')) src.value = area.innerHTML.replace(/<p><br><\/p>/g, '').trim(); };
    area.addEventListener('input', rte._sync);
    area.addEventListener('paste', e => { // paste as clean text to avoid Word/website junk
      const t = e.clipboardData && e.clipboardData.getData('text/plain'); if (t == null) return;
      e.preventDefault(); document.execCommand('insertText', false, t);
    });
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch {}
    $$('.rte-bar button', rte).forEach(b => b.addEventListener('click', async () => {
      const cmd = b.dataset.cmd;
      if (cmd === 'html') { if (rte.classList.toggle('code')) { src.value = area.innerHTML; src.focus(); } else area.innerHTML = src.value; b.classList.toggle('on'); return; }
      if (rte.classList.contains('code')) return;
      area.focus();
      if (cmd === 'link') { const u = prompt('Link address (https://…, /page, mailto:, tel:)'); if (!u) return; if (!/^(https?:\/\/|\/|#|mailto:|tel:)/i.test(u)) { toast('Use a link that starts with https://, /, #, mailto: or tel:', 'err'); return; } document.execCommand('createLink', false, u); }
      else if (cmd === 'image') { const sel = window.getSelection(), range = sel.rangeCount ? sel.getRangeAt(0) : null; const [it] = await picker({ kind: 'image' }); if (!it) return; area.focus(); if (range) { sel.removeAllRanges(); sel.addRange(range); } document.execCommand('insertHTML', false, `<img src="${esc(it.url.replace(/^\.\.\//, ''))}" alt="${esc(it.alt || '')}">`); }
      else document.execCommand(cmd, false, b.dataset.val ? `<${b.dataset.val}>` : null);
      rte._sync(); rte.closest('form')?.dispatchEvent(new Event('change', { bubbles: true }));
    }));
  });

  /* ---------- section / menu / footer lists: drag to reorder ---------- */
  $$('[data-sec-sort]').forEach(list => {
    const sel = list.dataset.items || 'li';
    dragSort(list, sel, async () => {
      try { await post({ act: list.dataset.act || 'section_reorder', page: list.dataset.page || '', 'ids[]': $$(':scope > ' + sel, list).map(x => x.dataset.id) }); toast('Order saved.'); }
      catch (err) { toast(err.message, 'err'); }
    }, sel === 'li' ? ':scope > .drag, .drag' : '.card-h > .drag');
  });

  /* ---------- link type switcher (menus / footer) ---------- */
  $$('[data-lt-select]').forEach(s => {
    const f = s.form, upd = () => $$('[data-lt]', f).forEach(el => { el.hidden = el.dataset.lt !== s.value; });
    s.addEventListener('change', upd); upd();
  });

  /* ---------- media library upload form ---------- */
  $$('[data-upl]').forEach(f => {
    const input = $('[data-upl-input]', f), drop = $('[data-drop]', f);
    input.addEventListener('change', () => { if (input.files.length) { drop.classList.add('loading'); f.submit(); } });
    drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('over'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('over'));
    drop.addEventListener('drop', e => { e.preventDefault(); input.files = e.dataTransfer.files; drop.classList.add('loading'); f.submit(); });
  });

  /* ---------- backups: restore button fills the restore form ---------- */
  $$('[data-restore]').forEach(b => b.addEventListener('click', () => {
    const f = $('#restore-form'); if (!f) return; f.elements.f.value = b.dataset.restore;
    $('[data-restore-name]', f).textContent = 'Selected: ' + b.dataset.restore; f.scrollIntoView({ behavior: 'smooth' }); f.elements.password.focus();
  }));

  /* ---------- copy to clipboard ---------- */
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-copy]'); if (!b) return;
    const url = new URL(b.dataset.copy, location.href).href;
    (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(() => toast('Link copied.'), () => prompt('Copy this link:', url));
  });

  /* ---------- SEO live preview ---------- */
  const gp = { t: $('[data-gp-title]'), d: $('[data-gp-desc]') }, sp = { t: $('[data-sp-title]'), d: $('[data-sp-desc]') };
  if (gp.t) {
    const v = k => ($(`[data-seo="${k}"]`) || {}).value || '';
    const upd = () => {
      gp.t.textContent = v('meta_title') || gp.t.dataset.fallback; gp.d.textContent = v('meta_description') || gp.d.dataset.fallback;
      sp.t.textContent = v('og_title') || v('meta_title') || gp.t.dataset.fallback; sp.d.textContent = (v('og_description') || v('meta_description')).slice(0, 120);
    };
    $$('[data-seo]').forEach(i => i.addEventListener('input', upd));
  }
})();
