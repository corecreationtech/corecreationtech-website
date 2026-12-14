<?php
declare(strict_types=1);
namespace App\Core;

/** Encrypts secrets stored in the database (e.g. SMTP password). Key = install_key from config.php (never in the DB). */
final class Crypto
{
    private static function key(?string $k = null): string
    {
        $k ??= (string)Config::get('app.install_key', '');
        if ($k === '') throw new \RuntimeException('install_key missing in config.php');
        return hash('sha256', 'cct-secret|' . $k, true);
    }
    private static function open(string $enc, string $key): ?string
    {
        if (str_starts_with($enc, 'v1:')) {
            if (!function_exists('sodium_crypto_secretbox_open')) return null;
            $raw = base64_decode(substr($enc, 3), true);
            if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) return null;
            $p = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
            return $p === false ? null : $p;
        }
        if (str_starts_with($enc, 'v2:')) {
            $raw = base64_decode(substr($enc, 3), true);
            if ($raw === false || strlen($raw) <= 28) return null;
            $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
            return $p === false ? null : $p;
        }
        return null;
    }
    public static function encrypt(string $plain): string
    {
        if (function_exists('sodium_crypto_secretbox')) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
        }
        $iv = random_bytes(12); $tag = '';
        $ct = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ct === false) throw new \RuntimeException('Encryption failed');
        return 'v2:' . base64_encode($iv . $tag . $ct);
    }
    /** current key first; after a key change, the previous key (app.install_key_previous) still opens old values */
    public static function decrypt(?string $enc): ?string
    {
        if (!$enc) return null;
        $p = self::open($enc, self::key());
        if ($p === null && ($old = (string)Config::get('app.install_key_previous', '')) !== '') $p = self::open($enc, self::key($old));
        return $p;
    }
    /** a value that only opens with the previous key → the same secret encrypted with the current key (else null) */
    public static function rekey(?string $enc): ?string
    {
        if (!$enc || self::open($enc, self::key()) !== null) return null;
        $old = (string)Config::get('app.install_key_previous', '');
        if ($old === '' || ($p = self::open($enc, self::key($old))) === null) return null;
        return self::encrypt($p);
    }
}
