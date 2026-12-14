# Migrations

- **Fresh install:** import `../schema.sql` then `../seed.sql` (schema.sql already records `001_initial_schema`).
- **Later changes:** add `00N_short_name.sql` files here (plain SQL, no `USE`/`CREATE DATABASE`).
  Apply them with phpMyAdmin (Import) in number order, or run `php database/migrate.php` over SSH —
  it applies every `.sql` file here that is not yet listed in the `schema_migrations` table.
- **`002_import_legacy_json.php`** copies the old JSON data (`data/*.json`: admin login, enquiries,
  services, projects) into MySQL. Safe to run more than once — existing rows are skipped.
