<?php
declare(strict_types=1);

final class Settings
{
    private static ?array $cache = null;

    private static function load(): array
    {
        if (self::$cache === null) {
            $stored = [];
            foreach (Db::all('SELECT k, v FROM {t:settings}') as $r) {
                $stored[$r['k']] = $r['v'];
            }
            self::$cache = $stored + Defaults::values();
        }
        return self::$cache;
    }

    public static function get(string $key): string
    {
        return (string)(self::load()[$key] ?? '');
    }

    public static function bool(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function int(string $key): int
    {
        return (int)self::get($key);
    }

    public static function set(string $key, string $value): void
    {
        $n = Db::run('UPDATE {t:settings} SET v = ? WHERE k = ?', [$value, $key])->rowCount();
        if ($n === 0 && Db::value('SELECT COUNT(*) FROM {t:settings} WHERE k = ?', [$key]) == 0) {
            Db::insert('settings', ['k' => $key, 'v' => $value]);
        }
        if (self::$cache !== null) {
            self::$cache[$key] = $value;
        }
    }

    /** Increment a numeric setting and return the new value. */
    public static function increment(string $key): int
    {
        if (Db::value('SELECT COUNT(*) FROM {t:settings} WHERE k = ?', [$key]) == 0) {
            Db::insert('settings', ['k' => $key, 'v' => '0']);
        }
        // Text column: read and write inside a transaction.
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $v = (int)Db::value('SELECT v FROM {t:settings} WHERE k = ?', [$key]) + 1;
            Db::run('UPDATE {t:settings} SET v = ? WHERE k = ?', [(string)$v, $key]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        if (self::$cache !== null) {
            self::$cache[$key] = (string)$v;
        }
        return $v;
    }

    public static function apiKey(): string
    {
        $enc = self::get('llm_api_key');
        return $enc === '' ? '' : Crypto::decrypt($enc);
    }
}
