"""Part 2 / Checkpoint B tests (run after admin_checkpoint_a.py on the same DB)."""
import re, io, json, os, gzip, subprocess, time
exec(open(os.path.join(os.path.dirname(__file__), 'helpers.py')).read())
from PIL import Image
A = '/admin/'
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
def ok_page(b): return not re.search(r'(Fatal error|Warning:|Notice:|Deprecated:|Uncaught)', b)
def png(w=300, h=200):
    b = io.BytesIO(); Image.new('RGB', (w, h), (20, 120, 200)).save(b, 'PNG'); return b.getvalue()
c = Client(); tok = c.csrf(); c.req('POST', A, {'act': 'login', 'csrf': tok, 'user': 'harsh', 'pass': 'Secret#123'}); tok = c.csrf()
con = db()
home = con.execute("select id from pages where slug='home'").fetchone()[0]
about = con.execute("select id from pages where slug<>'home' and deleted_at is null limit 1").fetchone()
if not about:
    con.execute("insert into pages (title,slug,template,status,sort_order,created_at,updated_at) values ('About Us','about-us','default','published',3,datetime('now'),datetime('now'))"); con.commit()
    about = con.execute("select id from pages where slug='about-us'").fetchone()
about = about[0]
screens = ['homepage', f'page_sections&page={about}', 'media', 'menus', 'footer', 'settings', 'settings&tab=contact', 'settings&tab=social', 'settings&tab=seo', 'settings&tab=advanced', 'email', 'users', 'users&edit=new', 'roles', 'logs', 'backups', 'seo', 'seo_pages', 'schema', 'sitemap', 'ai']
bad = []
for sc in screens:
    s, b, _ = c.req('GET', f'{A}?p={sc}')
    if s != 200 or not ok_page(b) or 'Being built' in b: bad.append((sc, s, b[:300] if not ok_page(b) else ''))
check('all Checkpoint B screens render (no placeholders, no PHP warnings)', not bad, str(bad)[:600])

# ---- settings
s, b, h = c.req('POST', A, {'act': 'settings_save', 'csrf': tok, 'tab': 'contact', 's[contact.email]': 'hello@corecreationtech.com', 's[contact.map_url]': 'javascript:alert(1)'})
check('settings: invalid URL rejected', 'contact' in h.get('Location', '') and db().execute("select value from settings where group_key='contact' and setting_key='map_url'").fetchone()[0] in ('', None))
c.req('POST', A, {'act': 'settings_save', 'csrf': tok, 'tab': 'contact', 's[contact.email]': 'hello@corecreationtech.com', 's[contact.hours]': 'Mon–Sat, 10am–7pm'})
check('settings: saved', db().execute("select value from settings where group_key='contact' and setting_key='hours'").fetchone()[0] == 'Mon–Sat, 10am–7pm')
c.req('POST', A, {'act': 'settings_save', 'csrf': tok, 'tab': 'general', 's[site.name]': 'CoreCreationTech', 's[site.logo]': '../../etc/passwd'})
check('settings: image path must come from library', db().execute("select value from settings where group_key='site' and setting_key='logo'").fetchone()[0] != '../../etc/passwd')

# ---- email (SMTP via local sink, password encrypted, never shown)
open('/tmp/sink.log', 'a').close(); before = os.path.getsize('/tmp/sink.log')
c.req('POST', A, {'act': 'email_save', 'csrf': tok, 's[mail.notify_to]': 'owner@test.local', 's[mail.from_name]': 'CCT Website', 's[mail.from_email]': '', 's[mail.smtp_host]': '127.0.0.1', 's[mail.smtp_port]': '2525', 's[mail.smtp_secure]': 'none', 's[mail.smtp_user]': 'bot@test.local', 'smtp_pass': 'Sup3r-Secret-Pass'})
enc = db().execute("select value from settings where group_key='mail' and setting_key='smtp_pass_enc'").fetchone()[0]
check('email: SMTP password stored encrypted', enc.startswith('v1:') and 'Sup3r' not in enc)
s, b, _ = c.req('GET', f'{A}?p=email'); check('email: password never displayed', 'Sup3r-Secret-Pass' not in b and enc not in b and 'saved' in b)
s, b, h = c.req('POST', A, {'act': 'email_test', 'csrf': tok, 'to': 'harsh@test.local'}); time.sleep(0.5)
s2, b2, _ = c.req('GET', h.get('Location', '')); 
check('email: test email sent through DB SMTP settings', 'Test email sent' in b2, re.findall(r'class="flash[^>]*>([^<]*)', b2))
c.req('POST', A, {'act': 'email_save', 'csrf': tok, 's[mail.smtp_host]': '127.0.0.1', 's[mail.smtp_port]': '2525', 's[mail.smtp_secure]': 'none', 's[mail.smtp_user]': 'bot@test.local', 'smtp_pass': ''})
check('email: empty password field keeps saved password', db().execute("select value from settings where group_key='mail' and setting_key='smtp_pass_enc'").fetchone()[0] == enc)

# ---- users + roles
rid = {r[1]: r[0] for r in db().execute('select id, slug from roles')}
c.req('POST', A, {'act': 'user_save', 'csrf': tok, 'id': '0', 'name': 'Seo Person', 'username': 'seo1', 'email': 'seo@test.local', 'role_id': rid['seo-manager'], 'status': 'active', 'password': 'SeoPass#1', 'password2': 'SeoPass#1'})
check('users: create', db().execute("select count(*) from users where username='seo1'").fetchone()[0] == 1)
s, b, h = c.req('POST', A, {'act': 'user_save', 'csrf': tok, 'id': '0', 'name': 'X', 'username': 'seo1', 'role_id': rid['seo-manager'], 'status': 'active', 'password': 'SeoPass#1', 'password2': 'SeoPass#1'})
check('users: duplicate username rejected', db().execute("select count(*) from users where username='seo1'").fetchone()[0] == 1 and 'edit=new' in h.get('Location', ''))
me = db().execute("select id from users where username='harsh'").fetchone()[0]
c.req('POST', A, {'act': 'user_delete', 'csrf': tok, 'id': me}); check('users: cannot delete yourself', db().execute('select deleted_at from users where id=?', (me,)).fetchone()[0] is None)
c.req('POST', A, {'act': 'user_save', 'csrf': tok, 'id': me, 'name': 'Harsh Panchal', 'username': 'harsh', 'role_id': rid['content-manager'], 'status': 'active', 'password': '', 'password2': ''})
check('users: cannot demote yourself', db().execute('select role_id from users where id=?', (me,)).fetchone()[0] == rid['super-admin'])
s, b, _ = c.req('GET', f'{A}?p=users'); check('users: no password hashes in page', '$2y$' not in b and 'password_hash' not in b)
seo = Client(); t2 = seo.csrf(); seo.req('POST', A, {'act': 'login', 'csrf': t2, 'user': 'seo1', 'pass': 'SeoPass#1'}); t2 = seo.csrf()
s, b, _ = seo.req('GET', A + '?p=seo'); check('SEO manager: SEO screens allowed', s == 200 and 'SEO overview' in b)
s, b, h = seo.req('GET', A + '?p=backups'); check('SEO manager: backups blocked', s == 302)
s, b, h = seo.req('GET', A + '?p=users'); check('SEO manager: users blocked', s == 302)
uid = db().execute("select id from users where username='seo1'").fetchone()[0]
c.req('POST', A, {'act': 'user_save', 'csrf': tok, 'id': uid, 'name': 'Seo Person', 'username': 'seo1', 'email': 'seo@test.local', 'role_id': rid['seo-manager'], 'status': 'disabled', 'password': '', 'password2': ''})
s, b, _ = Client().req('GET', A); x = Client(); t3 = x.csrf(); s, b, h = x.req('POST', A, {'act': 'login', 'csrf': t3, 'user': 'seo1', 'pass': 'SeoPass#1'})
check('users: disabled user cannot sign in', s == 200 and 'auth-card' in b)
perm_ids = [r[0] for r in db().execute("select id from permissions where slug in ('seo.view','seo.edit','redirects.view')")]
c.req('POST', A, {'act': 'roles_save', 'csrf': tok, f'perm[{rid["seo-manager"]}][]': [str(p) for p in perm_ids] + ['99999']})
check('roles: permissions saved (invalid ids ignored)', sorted(r[0] for r in db().execute('select permission_id from role_permissions where role_id=?', (rid['seo-manager'],))) == sorted(perm_ids))
c.req('POST', A, {'act': 'role_add', 'csrf': tok, 'name': 'Blog Writer'}); check('roles: add role', db().execute("select count(*) from roles where slug='blog-writer'").fetchone()[0] == 1)
s, b, _ = c.req('GET', f'{A}?p=logs&action=create'); check('logs: filter works', ok_page(b) and '<code>create</code>' in b and '<code>update</code>' not in b)

# ---- sections
c.req('POST', A, {'act': 'section_add', 'csrf': tok, 'page_id': about, 'type': 'hero'}); check('sections: home-only type refused on other pages', db().execute("select count(*) from page_sections where page_id=? and type='hero'", (about,)).fetchone()[0] == 0)
s, b, h = c.req('POST', A, {'act': 'section_add', 'csrf': tok, 'page_id': about, 'type': 'features'}); sid = int(re.search(r'id=(\d+)', h['Location']).group(1))
check('sections: add (hidden by default)', db().execute('select is_active, type from page_sections where id=?', (sid,)).fetchone() == (0, 'features'))
s, b, h = c.req('POST', A, {'act': 'section_save', 'csrf': tok, 'id': sid, 'eyebrow': 'Why', 'title': 'What you get', 'subtitle': 'Intro', 's[items][0][title]': 'Fast', 's[items][0][text]': 'Very fast <script>x</script>', 's[items][1][title]': '', 's[items][1][text]': '', 'is_active': '1', 'after': 'close'})
r = db().execute('select title, settings, is_active from page_sections where id=?', (sid,)).fetchone(); st = json.loads(r[1])
check('sections: save items (empty rows dropped, text cleaned)', r[0] == 'What you get' and r[2] == 1 and len(st['items']) == 1 and '<script>' not in json.dumps(st), r)
s2 = c.req('POST', A, {'act': 'section_add', 'csrf': tok, 'page_id': about, 'type': 'cta'})[2]; sid2 = int(re.search(r'id=(\d+)', s2['Location']).group(1))
c.req('POST', A, {'act': 'section_save', 'csrf': tok, 'id': sid2, 'title': 'Talk to us', 's[buttons][0][label]': 'Go', 's[buttons][0][url]': 'javascript:alert(1)', 'is_active': '1'})
check('sections: javascript: button link rejected', 'javascript' not in (db().execute('select settings from page_sections where id=?', (sid2,)).fetchone()[0] or ''))
c.req('POST', A, {'act': 'section_save', 'csrf': tok, 'id': sid2, 'title': 'Talk to us', 's[buttons][0][label]': 'Contact', 's[buttons][0][url]': '/contact-us', 'is_active': '1'})
s, b, _ = c.req('POST', A, {'act': 'section_reorder', 'csrf': tok, 'page': about, 'ids[]': [sid2, sid]}, headers={'X-Requested-With': 'fetch'})
check('sections: drag reorder', s == 200 and [x[0] for x in db().execute('select id from page_sections where page_id=? order by sort_order', (about,))][:2] == [sid2, sid])
c.req('POST', A, {'act': 'section_toggle', 'csrf': tok, 'id': sid}); check('sections: toggle visibility', db().execute('select is_active from page_sections where id=?', (sid,)).fetchone()[0] == 0)
s, b, h = c.req('POST', A, {'act': 'section_duplicate', 'csrf': tok, 'id': sid}); check('sections: duplicate', db().execute('select count(*) from page_sections where page_id=? and type=?', (about, 'features')).fetchone()[0] == 2)
hero = db().execute("select id from page_sections where page_id=? and type='hero'", (home,)).fetchone()[0]
c.req('POST', A, {'act': 'section_delete', 'csrf': tok, 'id': hero}); check('homepage: core section cannot be deleted', db().execute('select count(*) from page_sections where id=?', (hero,)).fetchone()[0] == 1)
c.req('POST', A, {'act': 'section_save', 'csrf': tok, 'id': hero, 'title': 'Smart Tech. Bold Growth.', 's[robot_video]': 'assets/robot-banner.mp4', 's[greeting_audio]': 'https://evil.example/x.mp3', 's[buttons][0][label]': 'Start Your Project', 's[buttons][0][url]': '#contact', 'is_active': '1'})
st = json.loads(db().execute('select settings from page_sections where id=?', (hero,)).fetchone()[0])
check('homepage: hero media must be site files (external URL refused, nothing saved)', st.get('robot_video') == 'assets/robot-banner.mp4' and 'evil' not in json.dumps(st))
s, b, _ = c.req('GET', f'{A}?p=section&id={hero}'); check('homepage: hero editor shows robot video/audio pickers', 'Robot video' in b and 'Greeting audio' in b and ok_page(b))

# ---- media library
s, b, h = c.req('POST', A, {'act': 'media_upload_form', 'csrf': tok}, files={'files[]': ('team.png', png(), 'image/png')})
mid = db().execute('select max(id) from media').fetchone()[0]
check('media: upload from library screen', 'uploaded' in c.req('GET', h['Location'])[1])
c.req('POST', A, {'act': 'media_save', 'csrf': tok, 'id': mid, 'alt_text': 'Our team at work', 'title': 'Team', 'caption': 'Bhopal office'})
check('media: alt/title/caption saved', db().execute('select alt_text, caption from media where id=?', (mid,)).fetchone() == ('Our team at work', 'Bhopal office'))
fn1 = db().execute('select file_name from media where id=?', (mid,)).fetchone()[0]
c.req('POST', A, {'act': 'media_replace', 'csrf': tok, 'id': mid}, files={'file': ('team2.png', png(400, 300), 'image/png')})
r = db().execute('select file_name, width from media where id=?', (mid,)).fetchone()
check('media: replace keeps same id, new file', r[0] != fn1 and r[1] == 400)
svc = db().execute('select id from services where deleted_at is null limit 1').fetchone()[0]
con = db(); con.execute('update services set image_id=? where id=?', (mid, svc)); con.commit()
c.req('POST', A, {'act': 'media_delete', 'csrf': tok, 'id': mid}); check('media: in-use file cannot be deleted', db().execute('select count(*) from media where id=?', (mid,)).fetchone()[0] == 1)
s, b, _ = c.req('GET', f'{A}?p=media&id={mid}'); check('media: detail shows where it is used', 'Service:' in b and ok_page(b))
before = db().execute('select count(*) from media').fetchone()[0]
c.req('POST', A, {'act': 'media_purge_unused', 'csrf': tok}); after = db().execute('select count(*) from media').fetchone()[0]
check('media: delete unused keeps used files', db().execute('select count(*) from media where id=?', (mid,)).fetchone()[0] == 1 and after <= before)

# ---- menus + footer
menu = db().execute("select id from menus where location='header'").fetchone()[0]
c.req('POST', A, {'act': 'menu_item_save', 'csrf': tok, 'menu_id': menu, 'id': '0', 'label': 'Bad', 'link_type': 'url', 'url': 'javascript:alert(1)', 'is_active': '1'})
check('menus: javascript: link refused', db().execute("select count(*) from menu_items where label='Bad'").fetchone()[0] == 0)
c.req('POST', A, {'act': 'menu_item_save', 'csrf': tok, 'menu_id': menu, 'id': '0', 'label': 'About Test', 'link_type': 'page', 'ref_page': about, 'is_active': '1', 'target': '_self'})
r = db().execute("select link_type, ref_id, page_id, url from menu_items where label='About Test' and menu_id=?", (menu,)).fetchone()
check('menus: internal page link saved by reference', r == ('page', about, about, None), r)
top = db().execute("select id from menu_items where label='About Test' and menu_id=?", (menu,)).fetchone()[0]
c.req('POST', A, {'act': 'menu_item_save', 'csrf': tok, 'menu_id': menu, 'id': '0', 'label': 'Web Dev', 'parent_id': top, 'link_type': 'service', 'ref_service': svc, 'is_active': '1'})
check('menus: dropdown child', db().execute("select parent_id from menu_items where label='Web Dev'").fetchone()[0] == top)
ids = [x[0] for x in db().execute('select id from menu_items where menu_id=? order by sort_order', (menu,))]
s, b, _ = c.req('POST', A, {'act': 'menu_reorder', 'csrf': tok, 'ids[]': list(reversed(ids))}, headers={'X-Requested-With': 'fetch'})
check('menus: reorder', s == 200 and [x[0] for x in db().execute('select id from menu_items where menu_id=? order by sort_order', (menu,))] == list(reversed(ids)))
c.req('POST', A, {'act': 'menu_item_delete', 'csrf': tok, 'id': top, 'menu': menu}); check('menus: deleting parent removes children', db().execute("select count(*) from menu_items where label in ('About Test','Web Dev') and menu_id=?", (menu,)).fetchone()[0] == 0)
c.req('POST', A, {'act': 'footer_section_save', 'csrf': tok, 'id': '0', 'title': 'Services', 'type': 'links', 'is_active': '1'}); fs = db().execute("select id from footer_sections where title='Services'").fetchone()[0]
c.req('POST', A, {'act': 'footer_link_save', 'csrf': tok, 'id': '0', 'section_id': fs, 'label': 'Web Development', 'link_type': 'service', 'ref_service': svc, 'is_active': '1'})
check('footer: column + internal link', db().execute('select link_type, ref_id from footer_links where section_id=?', (fs,)).fetchone() == ('service', svc))
s, b, _ = c.req('GET', f'{A}?p=footer'); check('footer: screen lists it', 'Web Development' in b and ok_page(b))

# ---- SEO screens
c.req('POST', A, {'act': 'seo_settings', 'csrf': tok, 'screen': 'schema', 's[schema.org_type]': 'Hacker', 's[schema.area_served]': 'India', 's[schema.enabled]': '1'})
check('schema: invalid type falls back', db().execute("select value from settings where group_key='schema' and setting_key='org_type'").fetchone()[0] == 'ProfessionalService')
s, b, _ = c.req('GET', f'{A}?p=schema'); check('schema: JSON-LD preview built from settings only', '&quot;areaServed&quot;: &quot;India&quot;' in b and 'aggregateRating' not in b)
c.req('POST', A, {'act': 'seo_settings', 'csrf': tok, 'screen': 'ai', 's[ai.allow_gptbot]': '0', 's[ai.summary]': 'Bhopal IT agency.'})
s, b, _ = c.req('GET', f'{A}?p=sitemap'); check('robots preview blocks GPTBot when switched off', 'User-agent: GPTBot' in b)
s, b, _ = c.req('GET', f'{A}?p=seo_pages&issue=No+meta+description'); check('page SEO: issue filter', ok_page(b) and 'No meta description' in b)

# ---- UTM tracking on the public form (wait out the 30 s anti-spam window from suite A)
time.sleep(31)
s, b, _ = Client().req('POST', '/send.php', {'name': 'Utm Tester', 'phone': '9812345678', 'business': 'Shop', 'services[]': ['Websites'], 'budget': 'Under ₹50k', 'brief': 'Need a new shop website soon.', 'website': '', 'source_page': '/services/web#contact', 'referrer': 'https://google.com/', 'utm_source': 'instagram', 'utm_campaign': 'diwali'})
r = db().execute("select source_page, referrer, utm_source, utm_campaign from enquiries where name='Utm Tester'").fetchone()
check('enquiry stores source page, referrer and UTM', r == ('/services/web#contact', 'https://google.com/', 'instagram', 'diwali'), (r, b[:200]))

# ---- backups (last: restore replaces data)
s, b, h = c.req('POST', A, {'act': 'backup_create', 'csrf': tok}); s, b, _ = c.req('GET', h['Location'])
f = re.search(r'cct-backup-\d{8}-\d{6}-[a-f0-9]{6}\.json\.gz', b); check('backup: created + listed', bool(f), re.findall(r'class="flash[^>]*>([^<]*)', b)); f = f.group(0)
check('backup: stored outside web root folder (storage/backups)', os.path.isfile(os.path.join(ROOT, 'storage/backups', f)))
s, b, _ = Client().req('GET', f'/storage/backups/{f}'); check('backup: not downloadable without login (no web path / admin only)', s in (403, 404) or b[:2] != '\x1f\x8b')
con = db(); con.execute("update services set title='CHANGED' where id=?", (svc,)); con.commit()
s, b, h = c.req('POST', A, {'act': 'backup_restore', 'csrf': tok, 'f': f, 'password': 'wrong', 'confirm': 'RESTORE'})
check('restore: wrong password refused', db().execute('select title from services where id=?', (svc,)).fetchone()[0] == 'CHANGED')
raw = gzip.decompress(open(os.path.join(ROOT, 'storage/backups', f), 'rb').read()).decode().replace('Website Development', 'Hacked Development')
s, b, h = c.req('POST', A, {'act': 'backup_restore', 'csrf': tok, 'f': '', 'password': 'Secret#123', 'confirm': 'RESTORE'}, files={'upload': ('x.json.gz', gzip.compress(raw.encode()), 'application/gzip')})
s, b2, _ = c.req('GET', h['Location']); check('restore: tampered file rejected (checksum)', 'damaged' in b2 and db().execute('select title from services where id=?', (svc,)).fetchone()[0] == 'CHANGED')
s, b, h = c.req('POST', A, {'act': 'backup_restore', 'csrf': tok, 'f': f, 'password': 'Secret#123', 'confirm': 'RESTORE'}); s, b2, _ = c.req('GET', h['Location'] or A)
check('restore: data restored from backup', db().execute('select title from services where id=?', (svc,)).fetchone()[0] != 'CHANGED', re.findall(r'class="flash[^>]*>([^<]*)', b2))
check('restore: safety backup made first', len([x for x in os.listdir(os.path.join(ROOT, 'storage/backups')) if x.endswith('.json.gz')]) >= 2)
check('restore: FK integrity', db().execute('PRAGMA foreign_key_check').fetchall() == [])
s, b, _ = c.req('GET', f'{A}?p=backup_download&f={f}'); check('backup: download for admins', s == 200)
s, b, _ = c.req('GET', f'{A}?p=backup_download&f=../../app/config/config.php'); check('backup: download path traversal blocked', s == 302)
log = open('/tmp/php2.log').read(); check('no PHP warnings in server log', not re.search(r'(Warning|Fatal|Notice|Deprecated)', log), re.findall(r'.*(?:Warning|Fatal|Notice|Deprecated).*', log)[:3])
print(f"\n{sum(r for _, r in results)}/{len(results)} passed")
