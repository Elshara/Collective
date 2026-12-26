<?php
/**
 * Remembers who is signed in.
 *
 * The browser holds a random token; the database holds only its hash, so a leaked database does not let
 * anyone sign in. Changing a password ends the member's other sessions.
 */
final class Collective_Session {

    const LIFETIME = 5184000; // 60 days since the last visit

    /** @var string|null|false  screen name of the signed-in member, null if signed out, false if not yet determined */
    private static $screenName = false;

    public static function cookieName(): string {
        return Collective_Request::isSecure() ? '__Host-session' : 'session';
    }

    /** Returns the screen name of the signed-in member, or null. */
    public static function screenName(): ?string {
        if (self::$screenName !== false) { return self::$screenName; }
        self::$screenName = null;
        $token = $_COOKIE[self::cookieName()] ?? '';
        if (! is_string($token) || strlen($token) < 40) { return null; }
        $now = time();
        $session = Collective_Db::row('SELECT s.*, a.screen_name AS found FROM {account_session} s JOIN {account} a ON a.screen_name = s.screen_name WHERE s.id = ? AND s.expires > ?',
                array(self::id($token), $now));
        if (! $session) {
            self::sendCookie('', 1);
            return null;
        }
        if ($session['last_seen'] < $now - 3600) {
            Collective_Db::update('account_session', array('last_seen' => $now, 'expires' => $now + self::LIFETIME), array('id' => $session['id']));
            Collective_Db::update('account', array('last_seen' => $now), array('screen_name' => $session['found']));
            self::sendCookie($token, $now + self::LIFETIME);
        }
        return self::$screenName = $session['found'];
    }

    /** Returns the ID under which the database knows this sign-in, or '' if nobody is signed in. */
    public static function current(): string {
        $token = $_COOKIE[self::cookieName()] ?? '';
        return self::screenName() !== null && is_string($token) && $token !== '' ? self::id($token) : '';
    }

    /** Signs in the given member and remembers it in this browser. */
    public static function start(string $screenName): void {
        self::end();
        $token = Collective_Crypto::token(32);
        $now = time();
        Collective_Db::insert('account_session', array(
                'id' => self::id($token), 'screen_name' => $screenName, 'created' => $now, 'last_seen' => $now, 'expires' => $now + self::LIFETIME,
                'address' => substr(Collective_Request::address(), 0, 64), 'browser' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300)));
        if (random_int(1, 50) === 1) { Collective_Db::exec('DELETE FROM {account_session} WHERE expires < ?', array($now)); }
        self::sendCookie($token, $now + self::LIFETIME);
        $_COOKIE[self::cookieName()] = $token;
        self::$screenName = $screenName;
    }

    /** Signs out this browser. */
    public static function end(): void {
        $token = $_COOKIE[self::cookieName()] ?? '';
        if (is_string($token) && $token !== '') {
            Collective_Db::exec('DELETE FROM {account_session} WHERE id = ?', array(self::id($token)));
            self::sendCookie('', 1);
            unset($_COOKIE[self::cookieName()]);
        }
        self::$screenName = null;
    }

    /** Signs out the member everywhere except in this browser. */
    public static function endOthers(string $screenName): void {
        Collective_Db::exec('DELETE FROM {account_session} WHERE screen_name = ? AND id <> ?', array($screenName, self::id((string) ($_COOKIE[self::cookieName()] ?? ''))));
    }

    /** Acts as the given member for this request only. Used by jobs and tests. */
    public static function impersonate(?string $screenName): void {
        self::$screenName = $screenName;
    }

    private static function id(string $token): string {
        return hash('sha256', $token);
    }

    private static function sendCookie(string $token, int $expires): void {
        if (headers_sent() || PHP_SAPI === 'cli') { return; }
        setcookie(self::cookieName(), $token, array('expires' => $expires, 'path' => '/', 'secure' => Collective_Request::isSecure(), 'httponly' => true, 'samesite' => 'Lax'));
    }

    // Limiting attempts ----------------------------------------------------------------------------

    /**
     * Whether something has been attempted too often, e.g., signing in with a wrong password.
     *
     * @param string $action  what is being attempted
     * @param string $subject  who or what it is counted for, e.g., an address or an account
     */
    public static function tooMany(string $action, string $subject, int $limit, int $seconds): bool {
        return Collective_Db::value('SELECT COUNT(*) FROM {attempt} WHERE action = ? AND subject = ? AND happened > ?', array($action, self::subject($subject), time() - $seconds)) >= $limit;
    }

    public static function recordAttempt(string $action, string $subject, int $times = 1): void {
        for ($i = 0; $i < $times; $i++) { Collective_Db::insert('attempt', array('action' => $action, 'subject' => self::subject($subject), 'happened' => time())); }
        if (random_int(1, 100) === 1) { Collective_Db::exec('DELETE FROM {attempt} WHERE happened < ?', array(time() - 86400)); }
    }

    public static function clearAttempts(string $action, string $subject): void {
        Collective_Db::exec('DELETE FROM {attempt} WHERE action = ? AND subject = ?', array($action, self::subject($subject)));
    }

    private static function subject(string $subject): string {
        return hash('sha256', mb_strtolower($subject));
    }
}
