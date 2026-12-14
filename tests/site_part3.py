"""Part 3 tests — dynamic multi-page website (run on a fresh DB after admin_checkpoint_a/b or alone)."""
import re, os, json, time
from html.parser import HTMLParser
from urllib.parse import urljoin, urlparse
exec(open(os.path.join(os.path.dirname(__file__), 'helpers.py')).read())
A = '/admin/'
def ok_page(b): return not re.search(r'(Fatal error|Warning:|Notice:|Deprecated:|Uncaught)', b)
def get(u, c=None): return (c or Client()).req('GET', u)
c = Client(); tok = c.csrf()
if db().execute('select count(*) from users').fetchone()[0] == 0:
    c.req('POST', A, {'act': 'setup', 'csrf': tok, 'install_key': 'test-install-key-123', 'name': 'Harsh Panchal', 'username': 'harsh', 'email': 'harsh@test.local', 'password': 'Secret#123', 'password2': 'Secret#123'})
else: c.req('POST', A, {'act': 'login', 'csrf': tok, 'user': 'harsh', 'pass': 'Secret#123'})
tok = c.csrf()
routes = ['/', '/about-us', '/services', '/work', '/why-choose-us', '/our-process', '/blogs', '/faqs', '/contact-us', '/privacy-policy', '/terms-and-conditions']
svcs = [r[0] for r in db().execute("select slug from services where status='published' and deleted_at is null")]
projs = [r[0] for r in db().execute("select slug from projects where status='published' and deleted_at is null")]
cats = [r[0] for r in db().execute("select c.slug from service_categories c where exists (select 1 from services s where s.category_id=c.id and s.status='published' and s.deleted_at is null)")]
allr = routes + ['/services/' + s for s in svcs] + ['/work/' + p for p in projs] + ['/services/category/' + x for x in cats]
bad = []
for u in allr:
    s, b, _ = get(u)
    h1 = len(re.findall(r'<h1[\s>]', b))
    if s != 200 or not ok_page(b) or h1 != 1 or '<title>' not in b or 'rel="canonical"' not in b or 'name="description"' not in b: bad.append((u, s, h1))
check(f'all {len(allr)} public routes render (200, one H1, title, description, canonical)', not bad, bad[:5])
check('services: one page per published service (11 offerings)', len(svcs) >= 11, svcs)
for u, code in [('/nope', 404), ('/services/nope', 404), ('/work/nope', 404), ('/blogs/nope', 404), ('/services/category/nope', 404), ('/a/b/c', 404), ('/home', 301), ('/index.html', 301), ('/work.html', 301)]:
    s, b, h = get(u); check(f'{u} → {code}', s == code, s)
s, b, _ = get('/nope'); check('custom 404 page uses site layout', 'Page not found' in b and 'site-header' in b and 'noindex' in b)
s, b, _ = get('/'); check('home keeps robot hero, preloader, greeting audio', 'id="robot"' in b and 'id="preloader"' in b and 'robot-greeting.mp3' in b and 'robot-banner.mp4' in b)
check('home sections server-rendered (services, work, process, FAQs, contact form)', all(x in b for x in ['svc-grid', 'work-grid', 'process-sec', 'faq-list', 'id="enquiry"']))
check('home links to detail pages', '/services/website-development' in b and '/work/ekara-biotech' in b)
check('header: admin-controlled menu + mega menu + CTA (Blogs excluded from header)', all(x in b for x in ['>Home<', '>About Us<', '>Services<', '>Our Work<', '>Contact Us<', 'class="mega"', 'Get a Quote']) and '>Blogs<' not in b.split('</header>')[0])
s, b, _ = get('/services/website-development')
import html as _h
txt = _h.unescape(re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', ' ', b)))
check('service page: breadcrumbs, features, benefits, process, related projects, why, related services, form', 'class="crumbs' in b and 'id="enquiry"' in b and all(x in txt for x in ['What is Website Development?', "What's included in Website Development?", 'How does Website Development help your business?', 'How does the Website Development process work?', 'Projects in this area', 'Engineer-direct Website Development', 'You may also need']))
check('service page: service pre-selected in the enquiry form', re.search(r'value="Website Development" checked', b) is not None)
check('service page: Service + Breadcrumb JSON-LD', '"@type":"Service"' in b and '"BreadcrumbList"' in b)
check('active nav state on service pages', re.search(r'href="[^"]*/services"[^>]*aria-current="page"', b) is not None)
s, b, _ = get('/work'); check('portfolio: category filters', 'data-filter="all"' in b and 'Business Software' in b)
s, b, _ = get('/work?category=e-commerce'); check('portfolio: filter works without JS', re.search(r'<article class="proj" data-cat="\d+">', b) is not None and len(re.findall(r'<article class="proj" data-cat="\d+" hidden>', b)) >= 3)
s, b, _ = get('/work/ekara-biotech'); check('project: case-study layout, empty sections hidden', 'case-cover' in b and 'Objectives' not in b and 'Related projects' in b)
s, b, _ = get('/faqs'); check('FAQ page + FAQPage schema', 'Is the first consultation really free?' in b and '"FAQPage"' in b)

# ---- admin → frontend
svc = db().execute("select id from services where slug='lms-development'").fetchone()[0]
c.req('POST', A, {'act': 'crud_toggle', 'csrf': tok, 'm': 'services', 'id': svc, 'field': 'status'})
s, b, _ = get('/services/lms-development'); check('draft service → 404', s == 404)
s, b, _ = get('/services'); check('draft service hidden from listing + mega menu', 'lms-development' not in b)
s, b, _ = get('/sitemap.xml'); check('draft service not in sitemap', 'lms-development' not in b and '/services/website-development' in b)
c.req('POST', A, {'act': 'crud_toggle', 'csrf': tok, 'm': 'services', 'id': svc, 'field': 'status'})
s, b, _ = get('/services/lms-development'); check('re-published service is live again (no files needed)', s == 200)
s, b, h = c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'services', 'id': '0', 'title': 'Cloud Hosting Setup', 'slug': '', 'short_description': 'Hosting setup.', 'description': '<p>We set up hosting.</p>', 'status': 'published', 'icon': 'cloud', 'category_id': '', 'after': 'close'})
s, b, _ = get('/services/cloud-hosting-setup'); check('new service published in admin → URL works immediately', s == 200 and 'Cloud Hosting Setup' in b)
# pages
s, b, h = c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'pages', 'id': '0', 'title': 'Careers <script>x</script>', 'slug': 'careers', 'template': 'default', 'content': '<h2>Open roles</h2><p>None right now.</p><script>alert(1)</script>', 'status': 'published', 'after': 'close'})
s, b, _ = get('/careers'); check('new CMS page live at /careers, title escaped, content sanitized', s == 200 and '<script>x' not in b and 'alert(1)' not in b and 'Open roles' in b)
pid = db().execute("select id from pages where slug='careers'").fetchone()[0]
c.req('POST', A, {'act': 'section_add', 'csrf': tok, 'page_id': pid, 'type': 'features'}); sid = db().execute('select max(id) from page_sections').fetchone()[0]
c.req('POST', A, {'act': 'section_save', 'csrf': tok, 'id': sid, 'title': 'Perks', 's[items][0][title]': 'Remote friendly', 's[items][0][text]': 'Work from anywhere', 'is_active': '1'})
s, b, _ = get('/careers'); check('page builder section renders on the page', 'Remote friendly' in b)
c.req('POST', A, {'act': 'section_toggle', 'csrf': tok, 'id': sid}); s, b, _ = get('/careers'); check('hidden section not rendered', 'Remote friendly' not in b)
s, b, h = c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'pages', 'id': '0', 'title': 'Services Two', 'slug': 'services', 'template': 'default', 'status': 'published', 'after': 'close'})
check('reserved slug refused for new pages', db().execute("select count(*) from pages where title='Services Two'").fetchone()[0] == 0)
s, b, h = c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'pages', 'id': '0', 'title': 'Admin', 'slug': 'admin', 'template': 'default', 'status': 'published', 'after': 'close'})
check('reserved slug "admin" refused', db().execute("select count(*) from pages where slug='admin'").fetchone()[0] == 0)
c.req('POST', A, {'act': 'crud_toggle', 'csrf': tok, 'm': 'pages', 'id': pid, 'field': 'status'}); s, b, _ = get('/careers'); check('unpublished page → 404', s == 404)
c.req('POST', A, {'act': 'crud_delete', 'csrf': tok, 'm': 'projects', 'id': db().execute("select id from projects where slug='shadivyaha'").fetchone()[0]})
s, b, _ = get('/work/shadivyaha'); check('deleted (trashed) project → 404', s == 404)
s, b, _ = get('/work'); check('deleted project gone from listing', 'ShadiVyaha' not in b)
# homepage sections
work = db().execute("select id from page_sections where section_key='work' and page_id=(select id from pages where slug='home')").fetchone()[0]
c.req('POST', A, {'act': 'section_toggle', 'csrf': tok, 'id': work}); s, b, _ = get('/'); check('homepage: hidden section disappears', 'work-grid' not in b)
c.req('POST', A, {'act': 'section_toggle', 'csrf': tok, 'id': work})
ids = [r[0] for r in db().execute("select id from page_sections where page_id=(select id from pages where slug='home') order by sort_order")]
proc = db().execute("select id from page_sections where section_key='process' and page_id=(select id from pages where slug='home')").fetchone()[0]
new = [proc] + [i for i in ids if i != proc]
c.req('POST', A, {'act': 'section_reorder', 'csrf': tok, 'page': db().execute("select id from pages where slug='home'").fetchone()[0], 'ids[]': new}, headers={'X-Requested-With': 'fetch'})
s, b, _ = get('/'); check('homepage: reorder reflected', b.index('process-sec') < b.index('class="hero"'))
c.req('POST', A, {'act': 'section_reorder', 'csrf': tok, 'page': db().execute("select id from pages where slug='home'").fetchone()[0], 'ids[]': ids}, headers={'X-Requested-With': 'fetch'})
# menus / footer / settings
menu = db().execute("select id from menus where location='header'").fetchone()[0]
c.req('POST', A, {'act': 'menu_item_save', 'csrf': tok, 'menu_id': menu, 'id': '0', 'label': 'Why Us', 'link_type': 'page', 'ref_page': db().execute("select id from pages where slug='why-choose-us'").fetchone()[0], 'is_active': '1'})
s, b, _ = get('/'); check('menu change appears in header', '>Why Us<' in b and '/why-choose-us' in b)
c.req('POST', A, {'act': 'settings_save', 'csrf': tok, 'tab': 'contact', 's[contact.email]': 'team@corecreationtech.com', 's[contact.phone]': '+91 93016 01414', 's[contact.whatsapp]': '919301601414', 's[contact.address]': '', 's[contact.city]': 'Bhopal', 's[contact.region]': 'Madhya Pradesh', 's[contact.country]': 'India', 's[contact.hours]': 'Mon–Sat', 's[contact.map_url]': ''})
s, b, _ = get('/contact-us'); check('company info from Settings shows on site', 'team@corecreationtech.com' in b and 'Mon–Sat' in b)
# blog
for i in range(11):
    c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'blog_posts', 'id': '0', 'title': f'Guide number {i}', 'excerpt': 'A short guide.', 'content': '<h2>Part one</h2><p>' + 'word ' * 300 + '</p><h2>Part two</h2><p>end</p>', 'status': 'published', 'after': 'close'})
c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'blog_posts', 'id': '0', 'title': 'Secret draft post', 'content': '<p>x</p>', 'status': 'draft', 'after': 'close'})
s, b, _ = get('/blogs'); check('blog listing paginates (9 per page)', b.count('class="post-card') == 9 and 'aria-label="Pagination"' in b)
s, b, _ = get('/blogs?page=2'); check('blog page 2', b.count('class="post-card') >= 2)
s, b, _ = get('/blogs?q=number+3'); check('blog search', 'Guide number 3' in b and 'Guide number 4' not in b)
s, b, _ = get('/blogs/guide-number-0'); check('blog post: centered layout, no TOC/reading time/share, BlogPosting schema', 'class="toc"' not in b and 'min read' not in b and 'Share on WhatsApp' not in b and 'class="post-back"' in b and '"BlogPosting"' in b and 'id="part-one"' in b)
s, b, _ = get('/blogs/secret-draft-post'); check('draft blog post → 404', s == 404)
s, b, _ = get('/blogs'); check('draft blog post not listed', 'Secret draft' not in b)
# redirects + feeds + maintenance
c.req('POST', A, {'act': 'crud_save', 'csrf': tok, 'm': 'redirects', 'id': '0', 'source_path': '/old-services', 'target_url': '/services', 'status_code': '301', 'is_active': '1', 'after': 'close'})
s, b, h = get('/old-services'); check('admin redirect → 301', s == 301 and h.get('Location', '').endswith('/services'))
s, b, _ = get('/robots.txt'); check('robots.txt generated', 'Sitemap:' in b and 'Disallow: /admin/' in b)
s, b, _ = get('/llms.txt'); check('llms.txt generated from services', 'Website Development' in b)
# forms
s, b, _ = Client().req('POST', '/send.php', {'name': 'Service Lead', 'phone': '9876501234', 'services[]': ['Website Development'], 'budget': '₹30k–₹75k', 'brief': 'Need a new website soon.', 'website': '', 'source_page': '/services/website-development#contact', 'utm_source': 'google'})
r = db().execute("select e.status, e.source_page, e.utm_source, s.service_id from enquiries e join enquiry_services s on s.enquiry_id=e.id where e.name='Service Lead'").fetchone()
check('service enquiry saved with source page, UTM and linked service', r and r[0] == 'new' and r[1] == '/services/website-development#contact' and r[2] == 'google' and r[3], r or b[:200])
s, b, _ = c.req('GET', A + '?p=enquiries'); check('enquiry visible in admin panel', 'Service Lead' in b)
s, b, _ = Client().req('POST', '/send.php', {'name': 'Bot', 'phone': '9876501235', 'services[]': ['Website Development'], 'budget': '₹30k–₹75k', 'brief': 'spam spam spam', 'website': 'http://spam'})
check('honeypot blocks spam', db().execute("select count(*) from enquiries where name='Bot'").fetchone()[0] == 0)
c.req('POST', A, {'act': 'settings_save', 'csrf': tok, 'tab': 'advanced', 's[advanced.maintenance]': '1', 's[advanced.cache_minutes]': '0', 's[advanced.backup_keep]': '10'})
s, b, _ = get('/'); s2, b2, _ = get('/', c)
check('maintenance: visitors get 503, signed-in admin sees site', s == 503 and s2 == 200)
c.req('POST', A, {'act': 'settings_save', 'csrf': tok, 'tab': 'advanced', 's[advanced.maintenance]': '0', 's[advanced.cache_minutes]': '0', 's[advanced.backup_keep]': '10'})

# ---- crawl: every internal link + asset on every page resolves
class P(HTMLParser):
    def __init__(s): super().__init__(); s.l = []
    def handle_starttag(s, t, a):
        a = dict(a)
        for k in ('href', 'src', 'poster', 'data-src', 'data-voice'):
            if a.get(k) and (t != 'link' or a.get('rel') in ('stylesheet', 'icon', 'apple-touch-icon')) and not (t == 'a' and k != 'href'): s.l.append(a[k])
        if t == 'img' and 'alt' not in a: s.l.append('!!noalt')
seen, broken, noalt, queue = set(), [], 0, ['/']
while queue and len(seen) < 160:
    u = queue.pop(0)
    if u in seen: continue
    seen.add(u); s, b, _ = get(u)
    if s >= 400: broken.append((u, s)); continue
    if not u.startswith('/') or re.search(r'\.(css|js|png|jpe?g|webp|mp4|mp3|svg|ico|xml|txt)(\?|$)', u): continue
    p = P(); p.feed(b)
    for l in p.l:
        if l == '!!noalt': noalt += 1; continue
        full = urljoin('http://127.0.0.1:8899' + u, l); pu = urlparse(full)
        if pu.netloc != '127.0.0.1:8899' or pu.path.startswith('/admin') or pu.path == '/send.php': continue
        q = pu.path + (('?' + pu.query) if pu.query and '/work' in pu.path or 'page=' in pu.query else '')
        if q not in seen: queue.append(q)
check(f'crawl: no broken internal links or missing assets ({len(seen)} URLs)', not broken, broken[:8])
check('every <img> has an alt attribute', noalt == 0, noalt)
log = open('/tmp/php3.log').read(); check('no PHP warnings in server log', not re.search(r'PHP (Warning|Fatal|Notice|Deprecated)', log), re.findall(r'.*PHP (?:Warning|Fatal|Notice|Deprecated).*', log)[:3])
print(f"\n{sum(r for _, r in results)}/{len(results)} passed")
