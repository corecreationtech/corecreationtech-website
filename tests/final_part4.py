"""Part 4 tests — SEO, schema, redirects, cache, WebP, security. Run after the other suites (same DB is fine)."""
import re, os, io, json, time
exec(open(os.path.join(os.path.dirname(__file__), 'helpers.py')).read())
from PIL import Image
A = '/admin/'
def get(u, c=None): return (c or Client()).req('GET', u)
def ld(b):
    m = re.findall(r'<script type="application/ld\+json">(.*?)</script>', b, re.S); return [json.loads(x) for x in m]
c = Client(); tok = c.csrf()
if db().execute('select count(*) from users').fetchone()[0] == 0:
    c.req('POST', A, {'act': 'setup', 'csrf': tok, 'install_key': 'test-install-key-123', 'name': 'Harsh Panchal', 'username': 'harsh', 'email': 'harsh@test.local', 'password': 'Secret#123', 'password2': 'Secret#123'})
else: c.req('POST', A, {'act': 'login', 'csrf': tok, 'user': 'harsh', 'pass': 'Secret#123'})
tok = c.csrf()
c.req('POST', A, {'act': 'settings_save', 'csrf': tok, 'tab': 'advanced', 's[advanced.maintenance]': '0', 's[advanced.cache_minutes]': '0', 's[advanced.backup_keep]': '10'})

# ---- metadata on every sitemap URL
s, sm, _ = get('/sitemap.xml'); locs = re.findall(r'<loc>(.*?)</loc>', sm)
paths = [re.sub(r'^https?://[^/]+', '', l) or '/' for l in locs]
titles, descs, bad, ldbad, types = {}, {}, [], [], set()
for p in paths:
    s, b, _ = get(p)
    t = re.search(r'<title>(.*?)</title>', b); d = re.search(r'<meta name="description" content="([^"]*)"', b); can = re.search(r'<link rel="canonical" href="([^"]+)"', b)
    if s != 200 or not t or not d or not can or not can.group(1).rstrip('/').endswith(p.rstrip('/')) or 'og:title' not in b or 'twitter:card' not in b: bad.append((p, s))
    if t: titles.setdefault(t.group(1), []).append(p)
    if d: descs.setdefault(d.group(1), []).append(p)
    try:
        L = ld(b); assert len(L) == 1 and '@graph' in L[0]
        ids = [n.get('@id') for n in L[0]['@graph'] if n.get('@id')]; assert len(ids) == len(set(ids))
        for n in L[0]['@graph']: types.update([n['@type']] if isinstance(n['@type'], str) else n['@type'])
        assert 'AggregateRating' not in json.dumps(L) and 'openingHours' not in json.dumps(L)
    except Exception as e: ldbad.append((p, str(e)[:80]))
check(f'{len(paths)} sitemap URLs: 200, title, description, self canonical, OG + X tags', not bad, bad[:5])
check('meta titles unique', all(len(v) == 1 for v in titles.values()), [v for v in titles.values() if len(v) > 1][:3])
dupd = [v for v in descs.values() if len(v) > 1 and not all(x.startswith('/blogs/guide-number') for x in v)]   # earlier suite creates 11 posts with one excerpt on purpose
check('meta descriptions unique (generated defaults)', not dupd, dupd[:3])
check('one valid JSON-LD @graph per page, unique @ids, no ratings/hours invented', not ldbad, ldbad[:3])
need = {'ProfessionalService', 'WebSite', 'WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'Service', 'BreadcrumbList', 'FAQPage', 'CreativeWork', 'ItemList'}
check('schema types present across the site', need <= types, sorted(need - types))
s, b, _ = get('/services/website-development'); check('local SEO title on service page', '<title>Website Development Company in Bhopal' in b)
s, b, _ = get('/'); g = ld(b)[0]['@graph']; org = [n for n in g if n.get('@id', '').endswith('#organization')][0]
check('organization schema uses only Settings facts', org['name'] == 'CoreCreationTech' and 'streetAddress' not in json.dumps(org) and org.get('telephone'))
website = [n for n in g if n.get('@id', '').endswith('#website')][0]
check('website schema exposes the existing blog search', website.get('potentialAction', {}).get('target', {}).get('urlTemplate') == 'http://127.0.0.1:8899/blogs?q={search_term_string}')
s, b, h = get('/robots.txt'); check('robots.txt is not marked noindex', h.get('X-Robots-Tag') is None)
s, b, h = get('/sitemap.xml'); check('sitemap.xml is not marked noindex', h.get('X-Robots-Tag') is None)
s, b, _ = get('/nope'); check('404 page is noindex', s == 404 and 'noindex' in b)
for u, code in [('/services/', 301), ('/About-Us', 301)]:
    s, b, h = get(u); check(f'duplicate URL {u} → 301 to canonical', s == code and not h.get('Location', '').endswith('/'))

# ---- SEO tab: robots + custom schema
svc = db().execute("select id from services where slug='crm-development'").fetchone()[0]
base = {'act': 'crud_save', 'csrf': tok, 'm': 'services', 'id': str(svc), 'title': 'CRM Development', 'slug': 'crm-development', 'status': 'published', 'after': 'stay'}
c.req('POST', A, dict(base, **{'seo[schema_json]': '{"@context":"https://schema.org","@type":"AggregateRating","ratingValue":5}'}))
check('custom schema with fake rating refused', db().execute("select count(*) from seo_meta where entity_type='service' and entity_id=? and schema_json like '%AggregateRating%'", (svc,)).fetchone()[0] == 0)
c.req('POST', A, dict(base, **{'seo[schema_json]': '{"@context":"https://schema.org","@type":"HowTo","@id":"https://corecreationtech.com/services/crm-development#howto","name":"Plan a CRM"}', 'seo[robots]': 'noindex, follow'}))
s, b, _ = get('/services/crm-development')
check('custom JSON-LD merged into the page graph', any(n.get('@type') == 'HowTo' for n in ld(b)[0]['@graph']))
check('noindex from SEO tab reaches the page', 'content="noindex, follow"' in b)
s, b, _ = get('/sitemap.xml'); check('noindex page left out of sitemap', '/services/crm-development<' not in b)
c.req('POST', A, dict(base, **{'seo[schema_json]': '', 'seo[robots]': ''}))

# ---- automatic redirects on slug change (no chains, no loops)
pid = db().execute("select id from projects where slug='sr-longitude'").fetchone()[0]
pb = {'act': 'crud_save', 'csrf': tok, 'm': 'projects', 'id': str(pid), 'title': 'SR LONGITUDE', 'status': 'published', 'after': 'stay'}
c.req('POST', A, dict(pb, slug='sr-longitude-store'))
s, b, h = get('/work/sr-longitude'); check('slug change → 301 from old URL', s == 301 and h['Location'].endswith('/work/sr-longitude-store'))
c.req('POST', A, dict(pb, slug='sr-longitude-shop'))
s, b, h = get('/work/sr-longitude'); check('second change collapses the chain (old → newest directly)', s == 301 and h['Location'].endswith('/work/sr-longitude-shop'))
c.req('POST', A, dict(pb, slug='sr-longitude'))
s, b, h = get('/work/sr-longitude'); check('changing back removes the loop (original URL live again)', s == 200)
s, b, h = get('/work/sr-longitude-shop'); check('…and the in-between URL redirects to it', s == 301 and h['Location'].endswith('/work/sr-longitude'))
s, b, _ = get('/sitemap.xml'); check('redirected URLs not in sitemap', '/work/sr-longitude-shop<' not in b and '/work/sr-longitude<' in b)
n0 = db().execute('select count(*) from redirects').fetchone()[0]
c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'redirects', 'id': '0', 'source_path': '/work/sr-longitude', 'target_url': '/work/sr-longitude-shop', 'status_code': '301', 'is_active': '1', 'after': 'close'})
check('manual redirect that would loop is refused', db().execute('select count(*) from redirects').fetchone()[0] == n0)
c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'redirects', 'id': '0', 'source_path': '/x-self', 'target_url': '/x-self', 'status_code': '301', 'is_active': '1', 'after': 'close'})
check('self-redirect refused', db().execute("select count(*) from redirects where source_path='/x-self'").fetchone()[0] == 0)

# ---- llms / robots
s, b, _ = get('/llms.txt'); check('llms.txt: services, FAQs, no admin/api/drafts', 'Website Development' in b and '## FAQs' in b and '/admin' not in b and '/api' not in b)
c.req('POST', A, {'act': 'seo_settings', 'csrf': tok, 'screen': 'ai', 's[ai.important_urls]': '/services | All services\n/admin | Secret', 's[ai.service_areas]': 'Bhopal and across India', 's[ai.llms_enabled]': '1'})
s, b, _ = get('/llms.txt'); check('llms.txt: important URLs (admin ignored) + service areas', 'All services' in b and 'Secret' not in b and 'Bhopal and across India' in b)

# ---- page cache
c.req('POST', A, {'act': 'settings_save', 'csrf': tok, 'tab': 'advanced', 's[advanced.maintenance]': '0', 's[advanced.cache_minutes]': '10', 's[advanced.backup_keep]': '10'})
s1, b1, h1 = get('/services'); s2, b2, h2 = get('/services')
check('page cache: second visitor request is served from cache', h1.get('X-Cache') == 'MISS' and h2.get('X-Cache') == 'HIT' and b1 == b2)
sv = db().execute("select id from services where slug='erp-development'").fetchone()[0]
c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'services', 'id': str(sv), 'title': 'ERP Software Development', 'slug': 'erp-development', 'status': 'published', 'after': 'stay'})
s3, b3, h3 = get('/services'); check('page cache cleared by any admin change', h3.get('X-Cache') == 'MISS' and 'ERP Software Development' in b3)
s, b, h = get('/services', c); check('signed-in admins are never served cached pages', h.get('X-Cache') is None)
c.req('POST', A, {'act': 'settings_save', 'csrf': tok, 'tab': 'advanced', 's[advanced.maintenance]': '0', 's[advanced.cache_minutes]': '0', 's[advanced.backup_keep]': '10'})

# ---- WebP + dimensions
im = io.BytesIO(); Image.new('RGB', (800, 500), (30, 140, 200)).save(im, 'JPEG')
s, b, _ = c.req('POST', A, {'act': 'media_upload', 'csrf': tok}, files={'files[]': ('cover.jpg', im.getvalue(), 'image/jpeg')}, headers={'X-Requested-With': 'fetch'})
mid = json.loads(b)['items'][0]['id']; f = db().execute('select folder, file_name from media where id=?', (mid,)).fetchone()
root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
check('upload creates a WebP copy', os.path.isfile(os.path.join(root, 'uploads', f[0], f[1] + '.webp')))
c.req('POST', A, {'act': 'media_save', 'csrf': tok, 'id': mid, 'alt_text': 'Blue test cover', 'title': '', 'caption': ''})
c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'projects', 'id': str(pid), 'title': 'SR LONGITUDE', 'slug': 'sr-longitude', 'status': 'published', 'cover_media_id': str(mid), 'after': 'stay'})
s, b, _ = get('/work')
check('<picture> with WebP source, width/height and alt on images', 'type="image/webp"' in b and re.search(r'<img[^>]+alt="Blue test cover"[^>]+width="800" height="500"', b) is not None)
s, b, _ = get('/'); check('header logo: small WebP + explicit size (no layout shift)', 'logo-dark-sm.webp' in b and 'width="600" height="188"' in b)

# ---- security
s, b, h = get('/'); check('security headers on public pages (CSP, nosniff, frame, permissions)', all(k in h for k in ['Content-Security-Policy', 'X-Content-Type-Options', 'X-Frame-Options', 'Permissions-Policy']))
check('CSP allows the one inline script by hash only', "'unsafe-inline'" not in h['Content-Security-Policy'].split('script-src')[1].split(';')[0])
anon = Client()
for u in ['/admin/?p=enquiries', '/admin/?p=settings', '/admin/?p=backups', '/admin/?p=export']:
    s, b, h = anon.req('GET', u); check(f'{u} needs login', 'Admin sign in' in b or s in (302, 401))
s, b, _ = anon.req('GET', '/api/v1/index.php?route=admin/enquiries'); check('admin API needs login', s == 401)
s, b, _ = c.req('POST', A, {'act': 'crud_delete', 'm': 'services', 'id': str(sv)}); check('admin action without CSRF token refused', db().execute('select deleted_at from services where id=?', (sv,)).fetchone()[0] is None)
s, b, _ = get("/blogs?q=%27%20OR%20%271%27%3D%271"); check('SQL-injection probe in search is harmless', s == 200 and 'SQLSTATE' not in b and 'No articles match' in b)
s, b, _ = get('/blogs?q=%3Cscript%3Ealert(1)%3C%2Fscript%3E'); check('search term is escaped (no reflected XSS)', '<script>alert(1)' not in b and '&lt;script&gt;' in b)
for u in ['/app/config/config.php', '/storage/logs/php-error.log', '/database/schema.sql', '/tests/helpers.py', '/admin/lib/crud.php', '/data/']:
    s, b, _ = get(u); check(f'{u} not public', s in (403, 404))
bad = Client(); t = bad.csrf()
for i in range(6): s, b, _ = bad.req('POST', A, {'act': 'login', 'csrf': t, 'user': 'harsh', 'pass': f'wrong{i}'})
check('login rate limit locks after repeated failures', re.search(r'(too many|try again in|locked)', b, re.I) is not None)
con = db(); con.execute('delete from login_attempts'); con.commit()
hashes = [r[0] for r in db().execute('select password_hash from users')]; check('passwords stored as bcrypt/argon hashes', all(h.startswith(('$2y$', '$argon2')) for h in hashes))
enc = db().execute("select value from settings where group_key='mail' and setting_key='smtp_pass_enc'").fetchone()
check('SMTP password not stored in plain text', not enc or not enc[0] or enc[0].startswith('v1:'))
log = open('/tmp/php3.log').read(); check('no PHP warnings in server log', not re.search(r'PHP (Warning|Fatal|Notice|Deprecated)', log), re.findall(r'.*PHP (?:Warning|Fatal|Notice|Deprecated).*', log)[:3])
print(f"\n{sum(r for _, r in results)}/{len(results)} passed")
