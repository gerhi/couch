<?php
declare(strict_types=1);

/**
 * Pseudonymous participants. The browser keeps a random token in a cookie;
 * the database only stores its SHA-256 hash.
 */
final class Participant
{
    private const COOKIE = 'couch_p';

    public static function current(): ?array
    {
        $token = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($token) || !preg_match('~^[a-f0-9]{48}$~', $token)) {
            return null;
        }
        $p = Db::one('SELECT * FROM {t:participants} WHERE token_hash = ?', [hash('sha256', $token)]);
        if ($p !== null && (time() - strtotime($p['last_seen_at'] . ' UTC')) > 300) {
            Db::run('UPDATE {t:participants} SET last_seen_at = ? WHERE id = ?', [now_utc(), $p['id']]);
        }
        return $p;
    }

    public static function create(?string $externalId): array
    {
        $token = bin2hex(random_bytes(24));
        $now = now_utc();
        $id = Db::insert('participants', [
            'token_hash' => hash('sha256', $token),
            'external_id' => $externalId,
            'mapping' => json_encode(self::newMapping()),
            'created_at' => $now,
            'last_seen_at' => $now,
        ]);
        setcookie(self::COOKIE, $token, [
            'expires' => time() + 60 * 60 * 24 * 30,
            'path' => base_path(),
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE] = $token;
        return Db::one('SELECT * FROM {t:participants} WHERE id = ?', [$id]);
    }

    /** Random assignment of the systems to the letters A, B, C (for blinded mode). */
    private static function newMapping(): array
    {
        $systems = Systems::ALL;
        shuffle($systems);
        $map = [];
        foreach ($systems as $i => $s) {
            $map[$s] = chr(65 + $i);
        }
        return $map;
    }

    public static function letter(array $participant, string $system): string
    {
        $map = json_decode((string)$participant['mapping'], true) ?: [];
        return $map[$system] ?? '?';
    }

    /** Enabled systems, ordered by letter in blinded mode. */
    public static function orderedSystems(array $participant): array
    {
        $systems = Systems::enabled();
        if (Settings::get('selection_mode') === 'blinded') {
            usort($systems, fn($a, $b) => strcmp(self::letter($participant, $a), self::letter($participant, $b)));
        }
        return $systems;
    }

    /** A conversation of this participant, or null. */
    public static function conversation(array $participant, int $id): ?array
    {
        return Db::one('SELECT * FROM {t:conversations} WHERE id = ? AND participant_id = ?', [$id, $participant['id']]);
    }
}
