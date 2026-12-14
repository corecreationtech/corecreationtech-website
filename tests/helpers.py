"""Test helpers: PHP built-in server on 127.0.0.1:8899 with the SQLite stand-in DB (see tests/README.md)."""
"""Part 1 backend tests against the PHP built-in server + SQLite stand-in."""
import json, re, sqlite3, subprocess, urllib.request, urllib.parse, http.cookiejar, os
B = 'http://127.0.0.1:8899'
DB = '/tmp/cct.sqlite'
results = []
def check(name, cond, extra=''):
    results.append((name, bool(cond))); print(('PASS ' if cond else 'FAIL ') + name + (f'  [{extra}]' if extra else ''))

class Client:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), NoRedirect)
    def req(self, method, path, data=None, json_body=None, headers=None, files=None):
        h = dict(headers or {}); body = None
        if json_body is not None: body = json.dumps(json_body).encode(); h['Content-Type'] = 'application/json'
        elif files:
            bnd = 'BOUNDARYxyz'; parts = []
            for k, v in (data or {}).items(): parts.append(f'--{bnd}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode())
            for k, (fn, content, ct) in files.items(): parts.append(f'--{bnd}\r\nContent-Disposition: form-data; name="{k}"; filename="{fn}"\r\nContent-Type: {ct}\r\n\r\n'.encode() + content + b'\r\n')
            body = b''.join(parts) + f'--{bnd}--\r\n'.encode(); h['Content-Type'] = f'multipart/form-data; boundary={bnd}'
        elif data is not None:
            body = urllib.parse.urlencode(data, doseq=True).encode(); h['Content-Type'] = 'application/x-www-form-urlencoded'
        r = urllib.request.Request(B + path, data=body, method=method, headers=h)
        try:
            resp = self.op.open(r); return resp.status, resp.read().decode('utf-8', 'replace'), resp.headers
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode('utf-8', 'replace'), e.headers
    def csrf(self, path='/admin/'):
        s, html, _ = self.req('GET', path); m = re.search(r'name="csrf" value="([0-9a-f]+)"', html); return m.group(1) if m else ''
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
def api(c, method, route, **kw):
    s, b, _ = c.req(method, '/api/v1/index.php?route=' + route.replace('?', '&', 1), **kw)
    try: return s, json.loads(b)
    except Exception: return s, {'raw': b[:200]}
def db():
    c = sqlite3.connect(DB); c.execute('PRAGMA foreign_keys = ON'); return c

# ---------- test fixture: the live seed ships without portfolio projects (010_small_fixes), so the
# suites load six illustrative projects once into the test DB (tests/fixtures/portfolio_fixture.sql)
def _load_portfolio_fixture():
    c = db()
    c.execute('CREATE TABLE IF NOT EXISTS `_test_fixtures` (`name` TEXT PRIMARY KEY)')
    if not c.execute("SELECT 1 FROM `_test_fixtures` WHERE `name` = 'portfolio'").fetchone():
        sql = open(os.path.join(os.path.dirname(os.path.abspath(__file__)) if '__file__' in globals() else 'tests', 'fixtures', 'portfolio_fixture.sql')).read()
        sql = re.sub(r'(?m)^--.*$', '', sql).replace('INSERT IGNORE', 'INSERT OR IGNORE').replace('\\\\', '\x00').replace('\\n', '\n').replace('\x00', '\\')
        c.executescript(sql); c.execute("INSERT INTO `_test_fixtures` VALUES ('portfolio')"); c.commit()
        # the page cache must not keep pages rendered before the fixture existed
        import glob
        for f in glob.glob(os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))) if '__file__' in globals() else '.', 'storage', 'cache', '*.html')): os.remove(f)
    c.close()
_load_portfolio_fixture()

