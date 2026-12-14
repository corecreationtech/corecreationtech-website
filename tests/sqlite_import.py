import re, sqlite3, sys
db_path, schema, seed = sys.argv[1:4]
extra = sys.argv[4:]   # optional migration files applied after the seed
def tr_schema(t):
    t = re.sub(r'(?m)^--.*$', '', t)
    t = re.sub(r'(?m)^SET [^;]*;', '', t)
    t = re.sub(r"\s+COMMENT\s+'(?:[^']|'')*'", '', t)
    t = t.replace(' ON UPDATE CURRENT_TIMESTAMP', '')
    t = re.sub(r"ENUM\((?:'[^']*',?)+\)", 'TEXT', t)
    t = re.sub(r'\) ENGINE=[^;]*;', ');', t)
    t = re.sub(r'`(\w+)`\s+(?:BIG)?INT UNSIGNED NOT NULL AUTO_INCREMENT', r'`\1` INTEGER PRIMARY KEY AUTOINCREMENT', t)
    # drop the separate PRIMARY KEY (`id`) line where id became INTEGER PRIMARY KEY
    out = []
    for stmt in t.split(';'):
        if 'AUTOINCREMENT' in stmt: stmt = re.sub(r',\s*PRIMARY KEY \(`id`\)', '', stmt)
        stmt = re.sub(r',\s*KEY `\w+` \([^)]*\)', '', stmt)
        stmt = re.sub(r'UNIQUE KEY `\w+` \(', 'UNIQUE (', stmt)
        stmt = re.sub(r'`source_path`\(191\)', '`source_path`', stmt)
        out.append(stmt)
    return ';'.join(out)
def tr_seed(t):
    t = re.sub(r'(?m)^--.*$', '', t)
    t = re.sub(r'(?m)^SET [^;]*;', '', t)
    t = t.replace('START TRANSACTION;', 'BEGIN;').replace('INSERT IGNORE', 'INSERT OR IGNORE')
    # MySQL escapes inside strings -> SQLite
    t = t.replace('\\\\', '\x00').replace('\\n', '\n').replace('\x00', '\\')
    return t
db = sqlite3.connect(db_path)
db.execute('PRAGMA foreign_keys = ON')
db.executescript(tr_schema(open(schema).read()))
db.executescript(tr_seed(open(seed).read()))
for f in extra: db.executescript(tr_seed(open(f).read()))
db.commit()
tabs = [r[0] for r in db.execute("select name from sqlite_master where type='table' and name not like 'sqlite_%' order by name")]
print('tables', len(tabs))
for t in ['roles','permissions','role_permissions','settings','pages','page_sections','services','service_items','projects','menus','menu_items','footer_links','schema_settings','seo_meta']:
    print(f'  {t}: {db.execute(f"select count(*) from {t}").fetchone()[0]}')
print('fk violations:', db.execute('PRAGMA foreign_key_check').fetchall())
