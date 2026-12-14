<?php
declare(strict_types=1);
namespace App\Core;

use InvalidArgumentException;

/**
 * Generic CRUD for every content type in app/config/resources.php.
 *   $svc = Repository::for('services');
 *   $svc->paginate(['q' => 'web', 'filter' => ['status' => 'published'], 'sort' => 'title', 'page' => 2]);
 *   [$id, $errors] = $svc->create($_POST);
 */
final class Repository
{
    private static ?array $defs = null;
    public readonly string $name;
    public readonly array $def;
    private string $table;

    private function __construct(string $name, array $def) { $this->name = $name; $this->def = $def; $this->table = $def['table']; }

    public static function for(string $name): self
    {
        self::$defs ??= require CCT_APP . '/config/resources.php';
        if (!isset(self::$defs[$name])) throw new InvalidArgumentException("Unknown resource: $name");
        return new self($name, self::$defs[$name]);
    }
    public static function names(): array { self::$defs ??= require CCT_APP . '/config/resources.php'; return array_keys(self::$defs); }

    private function idCol(): string { return $this->def['id_col'] ?? 'id'; }
    private function soft(): bool { return !empty($this->def['soft']); }
    private function alive(): string { return $this->soft() ? '`deleted_at` IS NULL' : '1=1'; }

    public function find($id, bool $withTrashed = false): ?array
    {
        $w = $withTrashed ? '1=1' : $this->alive();
        return Database::one("SELECT * FROM `{$this->table}` WHERE `{$this->idCol()}` = ? AND $w LIMIT 1", [$id]);
    }
    public function findBy(string $col, $value): ?array
    {
        $this->assertCol($col, array_merge(array_keys($this->def['rules']), ['slug', 'id']));
        return Database::one("SELECT * FROM `{$this->table}` WHERE `$col` = ? AND {$this->alive()} LIMIT 1", [$value]);
    }

    /**
     * List with search, filters, sort and pagination.
     * opts: q, filter[col]=val, sort, dir (asc|desc), page, per_page (max 100), trashed (bool)
     */
    public function paginate(array $o = []): array
    {
        $where = [$o['trashed'] ?? false ? ($this->soft() ? '`deleted_at` IS NOT NULL' : '1=0') : $this->alive()];
        $p = [];
        $q = clean_line($o['q'] ?? '', 100);
        if ($q !== '' && !empty($this->def['search'])) {
            $where[] = '(' . implode(' OR ', array_map(fn($c) => "`$c` LIKE ?", $this->def['search'])) . ')';
            foreach ($this->def['search'] as $_) $p[] = '%' . addcslashes($q, '%_\\') . '%';
        }
        foreach ((array)($o['filter'] ?? []) as $col => $val) {
            if (!in_array($col, $this->def['filters'] ?? [], true) || $val === '' || $val === null) continue;
            $where[] = "`$col` = ?"; $p[] = is_numeric($val) && !is_string($val) ? (int)$val : $val;
        }
        $sort = in_array($o['sort'] ?? '', $this->def['sort'] ?? [], true) ? $o['sort'] : ($this->def['default'] ?? 'id');
        $dir = strtoupper((string)($o['dir'] ?? ($this->def['default_dir'] ?? 'ASC'))) === 'DESC' ? 'DESC' : 'ASC';
        $per = max(1, min(100, (int)($o['per_page'] ?? 20)));
        $page = max(1, (int)($o['page'] ?? 1));
        $w = implode(' AND ', $where);
        $total = (int)Database::value("SELECT COUNT(*) FROM `{$this->table}` WHERE $w", $p);
        $rows = Database::all("SELECT * FROM `{$this->table}` WHERE $w ORDER BY `$sort` $dir, `id` $dir LIMIT $per OFFSET " . (($page - 1) * $per), $p);
        return ['data' => $rows, 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $per, 'pages' => (int)ceil($total / $per)]];
    }

    /** returns [id, errors] */
    public function create(array $input): array
    {
        $rules = $this->def['rules'];
        [$row, $err] = Validator::run($input, $rules);
        if ($err) return [null, $err];
        if (isset($this->def['slug'])) $row['slug'] = $this->uniqueSlug($row['slug'] ?? '' ?: (string)($row[$this->def['slug']] ?? ''));
        if (array_key_exists('sort_order', $rules) && !isset($input['sort_order'])) $row['sort_order'] = $this->nextOrder($row);
        $row['created_at'] = $row['updated_at'] = now();
        if (!$this->hasCol('updated_at')) unset($row['updated_at']);
        if (!$this->hasCol('created_at')) unset($row['created_at']);
        $id = Database::insert($this->table, $row);
        return [$id, []];
    }

    /** partial update: only fields present in $input are validated and written */
    public function update($id, array $input): array
    {
        $current = $this->find($id); if (!$current) return [false, ['_' => 'Not found.']];
        $rules = array_intersect_key($this->def['rules'], $input);
        [$row, $err] = Validator::run($input, $rules);
        if ($err) return [false, $err];
        if (isset($this->def['slug']) && array_key_exists('slug', $row)) $row['slug'] = $this->uniqueSlug($row['slug'] ?: (string)($input[$this->def['slug']] ?? $current[$this->def['slug']]), (int)$current['id']);
        if (!$row) return [true, []];
        if ($this->hasCol('updated_at')) $row['updated_at'] = now();
        Database::update($this->table, $row, '`id` = ?', [(int)$current['id']]);
        return [true, []];
    }

    public function delete($id): bool
    {
        $current = $this->find($id); if (!$current) return false;
        if ($this->soft()) Database::update($this->table, ['deleted_at' => now()], '`id` = ?', [(int)$current['id']]);
        else Database::run("DELETE FROM `{$this->table}` WHERE `id` = ?", [(int)$current['id']]);
        return true;
    }
    public function restore($id): bool
    {
        if (!$this->soft()) return false;
        return Database::update($this->table, ['deleted_at' => null], "`{$this->idCol()}` = ?", [$id]) > 0;
    }

    /** save a new order: $ids in display order */
    public function reorder(array $ids): void
    {
        if (!array_key_exists('sort_order', $this->def['rules'])) return;
        Database::transaction(function () use ($ids) {
            foreach (array_values($ids) as $i => $id) Database::update($this->table, ['sort_order' => $i], '`id` = ?', [(int)$id]);
        });
    }

    /** "my-title", "my-title-2" … never clashes, including soft-deleted rows (unique key covers them) */
    public function uniqueSlug(string $text, int $ignoreId = 0): string
    {
        $base = slugify($text); $slug = $base; $n = 2;
        while ((int)Database::value("SELECT COUNT(*) FROM `{$this->table}` WHERE `slug` = ? AND `id` <> ?", [$slug, $ignoreId]) > 0) {
            $slug = substr($base, 0, 140) . '-' . $n++;
        }
        return $slug;
    }

    private function nextOrder(array $row): int
    {
        return (int)Database::value("SELECT COALESCE(MAX(`sort_order`), -1) + 1 FROM `{$this->table}`");
    }
    private function hasCol(string $c): bool
    {
        static $cache = [];
        $k = $this->table . '.' . $c;
        if (!isset($cache[$k])) {
            try { Database::run("SELECT `$c` FROM `{$this->table}` LIMIT 0"); $cache[$k] = true; } catch (\Throwable $e) { $cache[$k] = false; }
        }
        return $cache[$k];
    }
    private function assertCol(string $c, array $allowed): void
    {
        if (!in_array($c, $allowed, true)) throw new InvalidArgumentException("Column not allowed: $c");
    }
}
