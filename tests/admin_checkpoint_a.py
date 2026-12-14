"""Part 2 / Checkpoint A tests: admin shell, generic CRUD engine, dashboard."""
import re, io, json, sqlite3, sys
sys.path.insert(0, '/home/claude/tools')
exec(open(__import__('os').path.join(__import__('os').path.dirname(__file__), 'helpers.py')).read().split('# ---------- first-admin setup ----------')[0])
from PIL import Image
A = '/admin/'
def ok_page(b): return 'Fatal error' not in b and 'Warning:' not in b and 'Notice:' not in b and 'Deprecated:' not in b and 'Uncaught' not in b
c = Client(); tok = c.csrf()
s, b, _ = c.req('POST', A, {'act': 'setup', 'csrf': tok, 'install_key': 'test-install-key-123', 'name': 'Harsh Panchal', 'username': 'harsh', 'email': 'harsh@test.local', 'password': 'Secret#123', 'password2': 'Secret#123'})
check('first admin created', s == 302)
tok = c.csrf()
s, b, _ = c.req('GET', A); check('dashboard renders', s == 200 and 'Good ' in b and ok_page(b) and 'SEO completeness' in b, b[-300:] if not ok_page(b) else '')
check('sidebar has all groups', all(g in b for g in ['OVERVIEW', 'WEBSITE CONTENT', 'SERVICES', 'PORTFOLIO', 'BLOG MANAGEMENT', 'COMPANY CONTENT', 'LEADS', 'SEO &amp; AEO', 'ASSETS', 'SYSTEM']))
check('top bar: search, view website, profile', 'data-gsearch' in b and 'View Website' in b and 'Sign out' in b)
check('dashboard shows real counts (services published)', re.search(r'<b>(\d+)</b><small>Services published', b) and int(re.search(r'<b>(\d+)</b><small>Services published', b).group(1)) == db().execute("select count(*) from services where status='published' and deleted_at is null").fetchone()[0])
mods = ['pages', 'services', 'service_categories', 'projects', 'project_categories', 'blog_posts', 'blog_categories', 'tags', 'team_members', 'testimonials', 'clients', 'faqs', 'technologies', 'industries', 'redirects']
bad = []
for m in mods:
    s1, b1, _ = c.req('GET', f'{A}?p={m}'); s2, b2, _ = c.req('GET', f'{A}?p={m}&edit=new')
    if not (s1 == 200 and ok_page(b1) and s2 == 200 and ok_page(b2) and 'crud_save' in b2): bad.append((m, s1, s2, (b1 if not ok_page(b1) else b2)[:400]))
check('every module: list + add form render', not bad, str(bad)[:900])
for m in ['pages', 'services', 'projects']:
    i = db().execute(f'select id from {m} where deleted_at is null limit 1').fetchone()[0]
    s, b, _ = c.req('GET', f'{A}?p={m}&edit={i}'); check(f'edit form renders ({m})', s == 200 and ok_page(b) and 'Google preview' in b, b[:300] if not ok_page(b) else '')
for p in ['enquiries', 'account', 'media', 'settings', 'logs']:
    s, b, _ = c.req('GET', f'{A}?p={p}'); check(f'screen {p} renders', s == 200 and ok_page(b))

# --- create a service with relations, repeaters, faqs, seo
_c = db(); _c.execute("insert into industries (name, slug, status, sort_order, created_at, updated_at) values ('Retail','retail','published',0,datetime('now'),datetime('now'))"); _c.commit()
tech = [r[0] for r in db().execute('select id from technologies limit 2')]; ind = [r[0] for r in db().execute('select id from industries limit 1')]
fq = db().execute("insert into faqs (question, answer, status, sort_order, created_at, updated_at) values ('How long does a website take?', 'Depends on scope.', 'published', 0, datetime('now'), datetime('now'))").lastrowid if False else None
con = db(); con.execute("insert into faqs (question, answer, status, sort_order, created_at, updated_at) values ('How long does a website take?','Depends on scope.','published',0,datetime('now'),datetime('now'))"); con.commit(); fq = con.execute('select max(id) from faqs').fetchone()[0]
data = {'act': 'crud_save', 'csrf': tok, 'm': 'services', 'id': '0', 'title': 'Test Automation Service', 'slug': '', 'short_description': 'We automate things for testing.', 'description': '<p>Hello <script>alert(1)</script><b>world</b></p><p onclick="x()">ok</p>',
        'icon': 'web', 'status': 'draft', 'is_featured': '1', 'sort_order': '', 'category_id': '', 'image_id': '', 'banner_media_id': '',
        '_feature[0][title]': 'Fast', '_feature[0][description]': 'Very fast', '_feature[1][title]': '', '_tag[0][title]': 'Bots', '_tech[]': [str(t) for t in tech] + [''], '_ind[]': [str(ind[0]), '99999', ''], '_faqs[]': [str(fq), ''],
        'cta[heading]': 'Ready?', 'cta[label]': 'Talk to us', 'cta[url]': '/#contact', 'seo[meta_title]': 'Automation | CCT', 'seo[meta_description]': 'Test description', 'seo[robots]': 'index, follow', 'seo[schema_json]': '', 'after': 'stay'}
s, b, h = c.req('POST', A, data); loc = h.get('Location', '')
sid = int(re.search(r'edit=(\d+)', loc).group(1)) if re.search(r'edit=(\d+)', loc) else 0
check('create service redirects to edit', s == 302 and sid > 0, loc)
r = con.execute('select slug, description, cta, is_featured, status from services where id=?', (sid,)).fetchone()
check('auto slug', r and r[0] == 'test-automation-service', r)
check('rich text sanitized (no script/onclick)', r and '<script' not in r[1] and 'onclick' not in r[1] and '<b>world</b>' in r[1], r and r[1])
check('CTA saved as JSON', r and json.loads(r[2])['label'] == 'Talk to us')
check('repeater saved (empty rows skipped)', con.execute("select type,title from service_items where service_id=? order by type,sort_order", (sid,)).fetchall() == [('feature', 'Fast'), ('tag', 'Bots')])
check('multi relations saved; invalid ids ignored', sorted(x[0] for x in con.execute('select technology_id from service_technologies where service_id=?', (sid,))) == sorted(tech) and [x[0] for x in con.execute('select industry_id from service_industries where service_id=?', (sid,))] == ind)
check('FAQ assigned', con.execute("select count(*) from faq_assignments where entity_type='service' and entity_id=? and faq_id=?", (sid, fq)).fetchone()[0] == 1)
check('SEO meta saved', con.execute("select meta_title from seo_meta where entity_type='service' and entity_id=?", (sid,)).fetchone() == ('Automation | CCT',))
s, b, _ = c.req('GET', f'{A}?p=services&edit={sid}'); check('edit form shows saved values', 'Test Automation Service' in b and 'Automation | CCT' in b and 'value="Fast"' in b and ok_page(b))

# validation error keeps input
d2 = dict(data); d2.update({'id': str(sid), 'title': '', 'seo[schema_json]': '{bad json'})
s, b, h = c.req('POST', A, d2); s, b, _ = c.req('GET', h.get('Location', ''))
check('validation errors shown + input kept', 'Please fix the highlighted fields' in b and 'has-err' in b and '{bad json' in b, h.get('Location'))
check('nothing saved on error', con.execute('select title from services where id=?', (sid,)).fetchone()[0] == 'Test Automation Service')
d3 = dict(data); d3.update({'id': str(sid), 'cta[url]': 'javascript:alert(1)'}); s, b, h = c.req('POST', A, d3); con = db()
check('javascript: CTA link rejected', 'javascript' not in (con.execute('select cta from services where id=?', (sid,)).fetchone()[0] or ''))

# toggle, duplicate, reorder, bulk, delete, restore, purge
s, b, h = c.req('POST', A, {'act': 'crud_toggle', 'csrf': tok, 'm': 'services', 'id': sid, 'field': 'status'}); check('toggle publish', db().execute('select status from services where id=?', (sid,)).fetchone()[0] == 'published')
s, b, h = c.req('POST', A, {'act': 'crud_toggle', 'csrf': tok, 'm': 'services', 'id': sid, 'field': 'password_hash'}); check('toggle rejects other fields', 'Location' in h and db().execute('select status from services where id=?', (sid,)).fetchone()[0] == 'published')
s, b, h = c.req('POST', A, {'act': 'crud_duplicate', 'csrf': tok, 'm': 'services', 'id': sid}); dup = int(re.search(r'edit=(\d+)', h.get('Location', '')).group(1))
r = db().execute('select title, slug, status from services where id=?', (dup,)).fetchone()
check('duplicate = draft copy with new slug', r == ('Test Automation Service (copy)', 'test-automation-service-copy', 'draft'), r)
check('duplicate copies repeaters + relations + faqs', db().execute('select count(*) from service_items where service_id=?', (dup,)).fetchone()[0] == 2 and db().execute('select count(*) from service_technologies where service_id=?', (dup,)).fetchone()[0] == len(tech) and db().execute("select count(*) from faq_assignments where entity_type='service' and entity_id=?", (dup,)).fetchone()[0] == 1)
ids = [r[0] for r in db().execute('select id from services where deleted_at is null order by sort_order, id')]; rev = list(reversed(ids))
s, b, _ = c.req('POST', A, {'act': 'crud_reorder', 'csrf': tok, 'm': 'services', 'ids[]': rev}, headers={'X-Requested-With': 'fetch'})
check('ajax reorder', s == 200 and [r[0] for r in db().execute('select id from services where deleted_at is null order by sort_order, id')] == rev, b[:200])
s, b, _ = c.req('POST', A, {'act': 'crud_reorder', 'csrf': 'nope', 'm': 'services', 'ids[]': ids}, headers={'X-Requested-With': 'fetch'}); check('ajax without CSRF refused', s == 419)
s, b, h = c.req('POST', A, {'act': 'crud_bulk', 'csrf': tok, 'm': 'services', 'do': 'publish', 'ids[]': [dup]}); check('bulk publish', db().execute('select status from services where id=?', (dup,)).fetchone()[0] == 'published')
s, b, h = c.req('POST', A, {'act': 'crud_bulk', 'csrf': tok, 'm': 'services', 'do': 'delete', 'ids[]': [dup]}); check('bulk delete -> trash', db().execute('select deleted_at is not null from services where id=?', (dup,)).fetchone()[0] == 1)
s, b, _ = c.req('GET', f'{A}?p=services&trash=1'); check('trash list shows item', 'Test Automation Service (copy)' in b and ok_page(b))
s, b, h = c.req('POST', A, {'act': 'crud_restore', 'csrf': tok, 'm': 'services', 'id': dup}); check('restore', db().execute('select deleted_at from services where id=?', (dup,)).fetchone()[0] is None)
c.req('POST', A, {'act': 'crud_delete', 'csrf': tok, 'm': 'services', 'id': dup})
s, b, h = c.req('POST', A, {'act': 'crud_bulk', 'csrf': tok, 'm': 'services', 'do': 'purge', 'ids[]': [dup]}); check('delete permanently from trash', db().execute('select count(*) from services where id=?', (dup,)).fetchone()[0] == 0)
# category in use cannot be deleted
cat = db().execute('select category_id from services where category_id is not null and deleted_at is null limit 1').fetchone()
if cat:
    s, b, h = c.req('POST', A, {'act': 'crud_delete', 'csrf': tok, 'm': 'service_categories', 'id': cat[0]}); check('category in use is protected', db().execute('select deleted_at from service_categories where id=?', (cat[0],)).fetchone()[0] is None)
home = db().execute("select id from pages where slug='home'").fetchone()[0]
c.req('POST', A, {'act': 'crud_delete', 'csrf': tok, 'm': 'pages', 'id': home}); check('system page "home" cannot be deleted', db().execute('select deleted_at from pages where id=?', (home,)).fetchone()[0] is None)
# list search/filter/sort/pagination
s, b, _ = c.req('GET', f'{A}?p=services&q=Test+Automation'); check('list search', 'Test Automation Service' in b and b.count('data-id=') == 1)
s, b, _ = c.req('GET', f'{A}?p=services&f[status]=draft'); check('list filter (no published items shown)', 'Test Automation Service<' not in b)
s, b, _ = c.req('GET', f'{A}?p=services&sort=title&dir=desc&per=10'); check('sort + per page', s == 200 and 'on desc' in b)
s, b, _ = c.req('GET', f'{A}?p=services&sort=password_hash'); check('unknown sort column ignored safely', s == 200 and ok_page(b))

# blog: toc + reading time + published_at
words = ' '.join(['word'] * 450)
s, b, h = c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'blog_posts', 'id': '0', 'title': 'Our First Post', 'excerpt': 'x', 'content': f'<h2>Intro part</h2><p>{words}</p><h3>Detail</h3><p>more</p><iframe src="https://evil"></iframe>', 'status': 'published', 'is_featured': '0', 'category_id': '', 'author_id': '', 'cover_media_id': '', 'published_at': '', 'after': 'close'})
r = db().execute("select toc, reading_minutes, published_at, content from blog_posts where slug='our-first-post'").fetchone()
check('blog: TOC generated', r and json.loads(r[0])[0]['id'] == 'intro-part' and len(json.loads(r[0])) == 2, r and r[0])
check('blog: reading time auto', r and r[1] == 3, r and r[1])
check('blog: published date set automatically', r and r[2])
check('blog: iframe stripped, heading ids added', r and '<iframe' not in r[3] and 'id="intro-part"' in r[3])
bid = db().execute("select id from blog_posts where slug='our-first-post'").fetchone()[0]
s, b, _ = c.req('GET', f'{A}?p=preview&m=blog_posts&id={bid}'); check('preview renders (draft-safe, admin only)', s == 200 and 'Our First Post' in b and ok_page(b))

# faqs: assign to many
s, b, h = c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'faqs', 'id': str(fq), 'question': 'How long does a website take?', 'answer': 'Usually 2-6 weeks, depending on scope.', 'status': 'published', 'sort_order': '0', '_assign[service][]': [str(sid), ''], '_assign[page][]': [str(home), ''], '_assign[post][]': [str(bid)], 'after': 'close'})
check('FAQ assigned to many items', db().execute('select count(*) from faq_assignments where faq_id=?', (fq,)).fetchone()[0] == 3)

# APIs
s, b, _ = c.req('GET', f'{A}?p=api&do=search&q=Automation', headers={'X-Requested-With': 'fetch'}); j = json.loads(b)
check('global search API', any(x['type'] == 'Service' and 'Automation' in x['label'] for x in j['results']))
img = io.BytesIO(); Image.new('RGB', (320, 200), (22, 184, 192)).save(img, 'PNG')
s, b, _ = c.req('POST', A, {'act': 'media_upload', 'csrf': tok}, files={'files[]': ('banner.png', img.getvalue(), 'image/png')}, headers={'X-Requested-With': 'fetch', 'X-CSRF-Token': tok})
j = json.loads(b) if b.startswith('{') else {}
check('media upload API (image)', s == 200 and j.get('items') and j['items'][0]['kind'] == 'image', b[:200])
s, b, _ = c.req('POST', A, {'act': 'media_upload', 'csrf': tok}, files={'files[]': ('shell.php', b'<?php echo 1;', 'image/png')}, headers={'X-Requested-With': 'fetch'})
check('media upload rejects .php', s == 422 and 'not allowed' in b)
s, b, _ = c.req('POST', A, {'act': 'media_upload', 'csrf': tok}, files={'files[]': ('doc.pdf', b'%PDF-1.4\n%test\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF', 'application/pdf')}, headers={'X-Requested-With': 'fetch'})
check('media upload accepts PDF (kind=document)', s == 200 and '"document"' in b, b[:200])
s, b, _ = c.req('GET', f'{A}?p=api&do=media&kind=image', headers={'X-Requested-With': 'fetch'}); j = json.loads(b); check('media picker list API', j['ok'] and j['meta']['total'] >= 1 and all(i['kind'] == 'image' for i in j['items']))
mid = j['items'][0]['id']
d4 = dict(data); d4.update({'id': str(sid), 'image_id': str(mid), 'banner_media_id': '99999'}); c.req('POST', A, d4)
check('media picker value saved; unknown media id ignored', db().execute('select image_id, banner_media_id from services where id=?', (sid,)).fetchone() == (mid, None))
s, b, _ = c.req('GET', f'{A}?p=services'); check('list shows status toggle + featured toggle', 'badge-btn' in b and 'tog-btn' in b)

# enquiries new statuses
s, b, _ = c.req('POST', '/api/v1/index.php?route=enquiries', {'name': 'Ravi Kumar', 'phone': '9876543210', 'business': 'Ravi Store', 'services[]': ['Websites'], 'budget': 'Under ₹50k', 'brief': 'Need a site', 'website': ''})
pid = db().execute("select public_id from enquiries where name='Ravi Kumar'").fetchone()
check('enquiry submitted', pid is not None, b[:200])
if pid:
    uid = db().execute("select id from users where username='harsh'").fetchone()[0]
    c.req('POST', A, {'act': 'enq_update', 'csrf': tok, 'id': pid[0], 'status': 'follow_up', 'assigned_to': uid, 'follow_up_at': '2026-12-20', 'note': 'Call back'})
    r = db().execute('select status, assigned_to, substr(follow_up_at,1,10) from enquiries where public_id=?', pid).fetchone()
    check('enquiry: follow-up status, assignee, date', r == ('follow_up', uid, '2026-12-20'), r)
    s, b, _ = c.req('GET', f'{A}?p=enquiry&id={pid[0]}'); check('enquiry detail renders', ok_page(b) and 'Follow-up' in b)
s, b, _ = c.req('GET', A); check('dashboard after data', ok_page(b) and 'Recent enquiries' in b and 'Ravi Kumar' in b)

# permissions: a Content Manager cannot see enquiries/users and gets no enquiry nav
con = db(); rid = con.execute("select id from roles where slug='content-manager'").fetchone()
if rid:
    import subprocess
    h_ = subprocess.run(['php', '-r', 'echo password_hash("Writer#123", PASSWORD_DEFAULT);'], capture_output=True, text=True).stdout
    con.execute("insert into users (role_id,name,username,email,password_hash,status,created_at,updated_at) values (?,?,?,?,?,'active',datetime('now'),datetime('now'))", (rid[0], 'Writer', 'writer', 'w@test.local', h_)); con.commit()
    w = Client(); t2 = w.csrf(); w.req('POST', A, {'act': 'login', 'csrf': t2, 'user': 'writer', 'pass': 'Writer#123'}); t2 = w.csrf()
    s, b, _ = w.req('GET', A); check('content manager: no Enquiries in menu', '?p=enquiries' not in b and '?p=services' in b)
    s, b, h = w.req('GET', f'{A}?p=enquiries'); check('content manager: enquiries blocked', s == 302)
    s, b, h = w.req('POST', A, {'act': 'enq_delete', 'csrf': t2, 'id': pid[0] if pid else 'x'}); check('content manager: cannot delete enquiry', db().execute('select deleted_at from enquiries where name=?', ('Ravi Kumar',)).fetchone()[0] is None)
    s, b, _ = w.req('GET', f'{A}?p=api&do=search&q=Ravi', headers={'X-Requested-With': 'fetch'}); check('content manager: search hides enquiries', 'Enquiry' not in b)
s, b, _ = Client().req('GET', f'{A}?p=api&do=search&q=a', headers={'X-Requested-With': 'fetch'}); check('signed-out JSON gets 401', s == 401)
log = open('/tmp/php2.log').read(); check('no PHP warnings in server log', not re.search(r'(Warning|Fatal|Notice|Deprecated)', log), re.findall(r'.*(?:Warning|Fatal|Notice|Deprecated).*', log)[:3])
print(f"\n{sum(r for _, r in results)}/{len(results)} passed")
