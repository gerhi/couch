<?php
declare(strict_types=1);

/**
 * Thin PDO wrapper. All queries use prepared statements.
 * Table names are written as {t:name} and get the configured prefix.
 */
final class Db
{
    private static ?PDO $pdo = null;

    /** Open a connection from a db config array (used by the installer and at runtime). */
    public static function connect(array $db): PDO
    {
        $opts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (($db['driver'] ?? 'mysql') === 'sqlite') {
            $path = self::sqlitePath($db['path'] ?? 'data/couch.sqlite');
            $pdo = new PDO('sqlite:' . $path, null, null, $opts);
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');
            return $pdo;
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $db['host'] ?? 'localhost',
            (int)($db['port'] ?? 3306),
            $db['name'] ?? ''
        );
        $pdo = new PDO($dsn, $db['user'] ?? '', $db['pass'] ?? '', $opts);
        $pdo->exec("SET time_zone = '+00:00'");
        return $pdo;
    }

    public static function sqlitePath(string $path): string
    {
        if ($path === '' || ($path[0] !== '/' && !preg_match('~^[A-Za-z]:[\\\\/]~', $path))) {
            $path = COUCH_ROOT . '/' . ltrim($path, '/');
        }
        return $path;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::connect(config('db', []));
        }
        return self::$pdo;
    }

    public static function driver(): string
    {
        return config('db', [])['driver'] ?? 'mysql';
    }

    public static function prefix(): string
    {
        return (string)config('prefix', 'couch_');
    }

    public static function sql(string $sql): string
    {
        $p = self::prefix();
        return preg_replace_callback('/\{t:([a-z_]+)\}/', fn($m) => $p . $m[1], $sql);
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare(self::sql($sql));
        $st->execute($params);
        return $st;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO {t:' . $table . '} (' . implode(',', $cols) . ') VALUES ('
            . implode(',', array_map(fn($c) => ':' . $c, $cols)) . ')';
        self::run($sql, $data);
        return (int)self::pdo()->lastInsertId();
    }

    /** Run a schema/migration file; statements are separated by semicolons at line ends. */
    public static function runFile(PDO $pdo, string $file, string $prefix): void
    {
        $sql = (string)file_get_contents($file);
        $sql = str_replace('{{prefix}}', $prefix, $sql);
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (preg_split('/;\s*$/m', $sql) as $stmt) {
            if (trim($stmt) !== '') {
                $pdo->exec($stmt);
            }
        }
    }

    public static function schemaVersion(): int
    {
        return (int)(self::value("SELECT v FROM {t:meta} WHERE k = 'schema_version'") ?? 0);
    }

    /** Migration files newer than the current schema version. */
    public static function pendingMigrations(): array
    {
        $current = self::schemaVersion();
        $out = [];
        foreach (glob(COUCH_ROOT . '/sql/migrations/*.' . self::driver() . '.sql') ?: [] as $f) {
            $v = (int)basename($f);
            if ($v > $current) {
                $out[$v] = $f;
            }
        }
        ksort($out);
        return $out;
    }

    public static function migrate(): int
    {
        $n = 0;
        foreach (self::pendingMigrations() as $v => $f) {
            self::runFile(self::pdo(), $f, self::prefix());
            self::run("UPDATE {t:meta} SET v = ? WHERE k = 'schema_version'", [(string)$v]);
            $n++;
        }
        return $n;
    }
}
