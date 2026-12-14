# Tests

Run against a **local copy** with a test database — never production.

1. `python3 tests/sqlite_import.py /tmp/cct.sqlite database/schema.sql database/seed.sql` (SQLite stand-in; optional extra args = migration files to apply after the seed)
2. Test config (copy of config.example.php) pointing to that DB, a local SMTP sink and `install_key = test-install-key-123`
3. `PHP_CLI_SERVER_WORKERS=4 CCT_CONFIG=/path/test-config.php php -S 127.0.0.1:8899 index.php`
4. In order: `admin_checkpoint_a.py`, `admin_checkpoint_b.py`, `site_part3.py`, `final_part4.py` (wait ~30 s before site_part3 — contact-form anti-spam window)

The live seed ships without portfolio projects (010_small_fixes). `helpers.py` loads `fixtures/portfolio_fixture.sql` (six illustrative projects) into the SQLite test database once, so the portfolio, filter, redirect and CreativeWork checks keep their coverage. Never import the fixture on a real site.
