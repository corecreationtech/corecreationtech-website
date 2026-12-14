<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use PDOStatement;
use RuntimeException;

/** One PDO connection, prepared statements only. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo) return self::$pdo;
        $c = (array)Config::get('db', []);
        $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
        if (($c['driver'] ?? 'mysql') === 'sqlite') {                // local automated tests only
            self::$pdo = new PDO('sqlite:' . $c['path'], null, null, $opts);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            return self::$pdo;
        }
        if (empty($c['name'])) throw new RuntimeException('Database is not configured (app/config/config.php → db).');
        $host = trim((string)($c['host'] ?? 'localhost')) ?: 'localhost';
        $port = (int)($c['port'] ?? 3306);
        $user = (string)($c['user'] ?? '');
        $pass = (string)($c['pass'] ?? '');
        $tryHosts = [$host];
        if (strtolower($host) === 'localhost') $tryHosts[] = '127.0.0.1';
        elseif ($host === '127.0.0.1') $tryHosts[] = 'localhost';

        $lastEx = null;
        foreach ($tryHosts as $h) {
            try {
                $dsn = strtolower($h) === 'localhost'
                    ? sprintf('mysql:host=localhost;dbname=%s;charset=utf8mb4', $c['name'])
                    : sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $h, $port, $c['name']);
                self::$pdo = new PDO($dsn, $user, $pass, $opts);
                break;
            } catch (\PDOException $e) {
                $lastEx = $e;
                if (str_contains($e->getMessage(), '[2002]')) continue;
                throw $e;
            }
        }
        if (!self::$pdo) throw $lastEx;
        self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        return self::$pdo;
    }

    public static function configured(): bool
    {
        $c = (array)Config::get('db', []);
        return ($c['driver'] ?? 'mysql') === 'sqlite' ? !empty($c['path']) : !empty($c['name']);
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        foreach (array_values($params) === $params ? $params : [] as $i => $v) $st->bindValue($i + 1, $v, self::type($v));
        if (array_values($params) !== $params) foreach ($params as $k => $v) $st->bindValue(':' . ltrim((string)$k, ':'), $v, self::type($v));
        $st->execute();
        return $st;
    }
    public static function all(string $sql, array $p = []): array { return self::run($sql, $p)->fetchAll(); }
    public static function one(string $sql, array $p = []): ?array { $r = self::run($sql, $p)->fetch(); return $r === false ? null : $r; }
    public static function value(string $sql, array $p = []) { $r = self::run($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

    public static function insert(string $table, array $row): int
    {
        $cols = array_keys($row);
        self::run('INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($row));
        return (int)self::pdo()->lastInsertId();
    }
    public static function update(string $table, array $row, string $where, array $params = []): int
    {
        $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($row)));
        return self::run("UPDATE `$table` SET $set WHERE $where", [...array_values($row), ...$params])->rowCount();
    }

    /** run $fn inside a transaction; rolls back on any exception */
    public static function transaction(callable $fn)
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) return $fn();
        $pdo->beginTransaction();
        try { $r = $fn(); $pdo->commit(); return $r; }
        catch (\Throwable $e) { $pdo->rollBack(); throw $e; }
    }

    private static function type($v): int
    {
        return is_int($v) ? PDO::PARAM_INT : (is_bool($v) ? PDO::PARAM_BOOL : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
    }

    /** for tests only */
    public static function reset(): void { self::$pdo = null; }
}
