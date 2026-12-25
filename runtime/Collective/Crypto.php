<?php
/**
 * Encrypts and signs small pieces of data that travel through e-mails, links and cookies.
 */
final class Collective_Crypto {

    /**
     * Encrypts data so that it can only be read, and not altered, with the same key.
     *
     * @return string  letters, digits, - and _ only, so it can go straight into a URL
     */
    public static function seal(string $data, string $key): string {
        $key = hash('sha256', $key, true);
        if (function_exists('openssl_encrypt')) {
            $nonce = random_bytes(12);
            $encrypted = openssl_encrypt($data, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);
            if ($encrypted !== false) { return self::encode("\1" . $nonce . $tag . $encrypted); }
        }
        if (function_exists('sodium_crypto_secretbox')) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return self::encode("\2" . $nonce . sodium_crypto_secretbox($data, $nonce, $key));
        }
        throw new Exception('The PHP extension openssl or sodium is needed');
    }

    /**
     * Decrypts the result of seal().
     *
     * @return string|false  the data, or false if it was made with another key or has been altered
     */
    public static function open(?string $sealed, string $key) {
        $raw = self::decode((string) $sealed);
        if ($raw === '') { return false; }
        $key = hash('sha256', $key, true);
        if ($raw[0] === "\1" && strlen($raw) >= 29 && function_exists('openssl_decrypt')) {
            return openssl_decrypt(substr($raw, 29), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 1, 12), substr($raw, 13, 16));
        }
        if ($raw[0] === "\2" && function_exists('sodium_crypto_secretbox_open') && strlen($raw) > 1 + SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return sodium_crypto_secretbox_open(substr($raw, 1 + SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 1, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
        }
        return false;
    }

    /** Returns a random token of letters, digits, - and _ carrying the given number of random bytes. */
    public static function token(int $bytes = 24): string {
        return self::encode(random_bytes($bytes));
    }

    /** Returns a short signature that proves this installation produced the data. */
    public static function sign(string $data, string $purpose): string {
        return self::encode(substr(hash_hmac('sha256', $data, Collective_Config::key('sign:' . $purpose), true), 0, 18));
    }

    public static function verify(string $data, string $purpose, ?string $signature): bool {
        return hash_equals(self::sign($data, $purpose), (string) $signature);
    }

    public static function encode(string $raw): string {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    public static function decode(string $text): string {
        $raw = base64_decode(strtr($text, '-_', '+/'), true);
        return $raw === false ? '' : $raw;
    }
}
