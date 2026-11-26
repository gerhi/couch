<?php
declare(strict_types=1);

/** AES-256-GCM encryption for the API key, keyed with the secret from config.php. */
final class Crypto
{
    private static function key(): string
    {
        return hash('sha256', 'couch-enc|' . (string)config('secret', ''), true);
    }

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Encryption failed.');
        }
        return 'v1:' . base64_encode($iv . $tag . $cipher);
    }

    /** Returns '' if the value cannot be decrypted (e.g. secret changed). */
    public static function decrypt(string $stored): string
    {
        if (strncmp($stored, 'v1:', 3) !== 0) {
            return '';
        }
        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $plain === false ? '' : $plain;
    }
}
