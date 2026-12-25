<?php
/**
 * Secret links that are sent by e-mail, e.g., for choosing a new password.
 *
 * The database holds only a hash of each, so whoever reads it cannot use them.
 */
final class Collective_Tokens {

    /** Returns a new token. Earlier ones with the same purpose and subject stop working. */
    public static function create(string $purpose, string $subject, int $seconds, string $data = ''): string {
        self::deleteFor($purpose, $subject);
        $token = Collective_Crypto::token(24);
        Collective_Db::insert('token', array('id' => hash('sha256', $token), 'purpose' => $purpose, 'subject' => $subject, 'data' => $data, 'expires' => time() + $seconds));
        return $token;
    }

    /** Returns subject and data of a token, or null if it is unknown or has expired. */
    public static function find(string $purpose, ?string $token): ?array {
        if (strlen((string) $token) < 20) { return null; }
        return Collective_Db::row('SELECT subject, data FROM {token} WHERE id = ? AND purpose = ? AND expires > ?', array(hash('sha256', $token), $purpose, time()));
    }

    public static function delete(string $token): void {
        Collective_Db::exec('DELETE FROM {token} WHERE id = ?', array(hash('sha256', $token)));
    }

    public static function deleteFor(string $purpose, string $subject): void {
        Collective_Db::exec('DELETE FROM {token} WHERE purpose = ? AND subject = ?', array($purpose, $subject));
    }

    public static function deleteExpired(): void {
        Collective_Db::exec('DELETE FROM {token} WHERE expires < ?', array(time()));
    }
}
