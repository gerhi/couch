<?php
declare(strict_types=1);

/** Admin authentication with simple DB-based login throttling. */
final class Auth
{
    private const FREE_ATTEMPTS = 5;

    public static function admin(): ?array
    {
        $id = $_SESSION['admin_id'] ?? null;
        if (!$id) {
            return null;
        }
        return Db::one('SELECT id, email FROM {t:admins} WHERE id = ?', [$id]);
    }

    public static function require(): array
    {
        $a = self::admin();
        if ($a === null) {
            redirect(base_path() . 'admin/index.php?p=login');
        }
        return $a;
    }

    /** Seconds until the next login attempt is allowed (0 = now). */
    public static function waitSeconds(): int
    {
        Db::run('DELETE FROM {t:login_attempts} WHERE attempted_at < ?', [gmdate('Y-m-d H:i:s', time() - 86400)]);
        $rows = Db::all(
            'SELECT attempted_at FROM {t:login_attempts} WHERE ip_hash = ? AND attempted_at > ? ORDER BY attempted_at DESC',
            [ip_hash(), gmdate('Y-m-d H:i:s', time() - 3600)]
        );
        $n = count($rows);
        if ($n < self::FREE_ATTEMPTS) {
            return 0;
        }
        $wait = min(15, 2 ** ($n - self::FREE_ATTEMPTS)) * 60; // 1, 2, 4, 8, 15 minutes
        $last = strtotime($rows[0]['attempted_at'] . ' UTC');
        return max(0, $last + $wait - time());
    }

    public static function login(string $email, string $password): bool
    {
        $row = Db::one('SELECT * FROM {t:admins} WHERE email = ?', [mb_strtolower(trim($email))]);
        if ($row === null || !password_verify($password, $row['password_hash'])) {
            Db::insert('login_attempts', ['ip_hash' => ip_hash(), 'attempted_at' => now_utc()]);
            return false;
        }
        Db::run('DELETE FROM {t:login_attempts} WHERE ip_hash = ?', [ip_hash()]);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$row['id'];
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            Db::run('UPDATE {t:admins} SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
        }
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_id']);
        session_regenerate_id(true);
    }
}
