<?php
/**
 * What the owner should know about the installation: background work, e-mail, versions and the error log.
 */
class Index_SystemHelper {

    /** Services that can check whether a person is signing up: name in the settings => name for people. */
    const CAPTCHA_SERVICES = array('turnstile' => 'Cloudflare Turnstile', 'hcaptcha' => 'hCaptcha', 'recaptcha' => 'Google reCAPTCHA v2');

    const LOG_LENGTH = 40000;

    // Background work ------------------------------------------------------------------------------

    /** Returns the command for the scheduler ("Cron Jobs") of the hosting account. */
    public static function cronCommand() {
        return 'php -q ' . escapeshellarg(NF_APP_BASE . '/cron.php') . ' >/dev/null 2>&1';
    }

    /** Returns the address that does the same for schedulers that can only open web pages. */
    public static function cronUrl() {
        return Collective_Request::origin() . '/cron.php?key=' . rawurlencode((string) Collective_Config::get('cron_key'));
    }

    /**
     * Returns how background work is started.
     *
     * @return string  cron: by the scheduler; self: by the pages themselves; visitor: after a page has been sent; none: nothing has been done yet
     */
    public static function backgroundWork() {
        if ((int) Collective_Settings::get('jobs.last_cron', 0) > time() - 7200) { return 'cron'; }
        if (Collective_Settings::get('jobs.loopback', '1') !== '0') { return 'self'; }
        return function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request') ? 'visitor' : 'none';
    }

    // E-mail ---------------------------------------------------------------------------------------

    /**
     * Saves how e-mail is sent.
     *
     * @param $post array  transport (mail or smtp), host, port, secure, user, password, from, per_hour, footer; an empty password keeps the saved one
     * @return string|null  what is wrong, or null
     */
    public static function saveMail($post) {
        $text = function ($name) use ($post) { return trim(is_string($post[$name] ?? null) ? $post[$name] : ''); };
        $mail = array('transport' => $text('transport') === 'smtp' ? 'smtp' : 'mail', 'from' => $text('from'), 'per_hour' => max(1, min(100000, (int) $text('per_hour') ?: 200)));
        if ($mail['from'] !== '' && ! filter_var($mail['from'], FILTER_VALIDATE_EMAIL)) { return xg_text('EMAIL_ADDRESS_NOT_VALID'); }
        if ($mail['transport'] === 'smtp') {
            $mail += array('host' => $text('host'), 'port' => (int) $text('port'), 'secure' => in_array($text('secure'), array('ssl', 'tls', 'none'), true) ? $text('secure') : 'tls', 'user' => $text('user'));
            if (! preg_match('/^[a-z0-9.\-:\[\]]+$/i', $mail['host'])) { return xg_text('ENTER_NAME_OF_MAIL_SERVER'); }
            if ($mail['port'] < 1 || $mail['port'] > 65535) { $mail['port'] = $mail['secure'] === 'ssl' ? 465 : 587; }
            // Passwords may begin or end with a space
            if (is_string($post['password'] ?? null) && $post['password'] !== '') { $mail['password'] = $post['password']; }
        }
        // Tests write mail to a file; that is not among the choices here
        if (Collective_Config::get('mail.transport') === 'log' && $mail['transport'] === 'mail') { unset($mail['transport']); }
        Collective_Config::save(array('mail' => $mail));
        Collective_Settings::set('mail.footer', mb_substr(strip_tags($text('footer')), 0, 500));
        Collective_Settings::set('mail.last_error', null);
        return null;
    }

    /**
     * Saves which service checks whether people who sign up are people.
     *
     * @return string|null  what is wrong, or null
     */
    public static function saveCaptcha($post) {
        $service = isset(self::CAPTCHA_SERVICES[$post['service'] ?? '']) ? $post['service'] : '';
        $siteKey = trim((string) ($post['site_key'] ?? ''));
        $secret = trim((string) ($post['secret'] ?? '')) ?: (string) Collective_Config::get('captcha.secret', '');
        if ($service !== '' && ($siteKey === '' || $secret === '')) { return xg_text('ENTER_BOTH_KEYS'); }
        Collective_Config::save(array('captcha' => array('service' => $service, 'site_key' => $siteKey, 'secret' => $service === '' ? '' : $secret)));
        return null;
    }

    // Facts ----------------------------------------------------------------------------------------

    /**
     * Returns facts about the installation that support staff ask for.
     *
     * @return array  title => text
     */
    public static function facts() {
        $yes = function ($condition) { return xg_text($condition ? 'YES' : 'NO'); };
        list($size, $isComplete) = self::sizeOf(Collective_Files::root(), 1.5);
        return array(
            'Collective' => COLLECTIVE_VERSION,
            'PHP' => PHP_VERSION . ' (' . PHP_SAPI . ')',
            xg_text('DATABASE') => self::database(),
            xg_text('WEB_SERVER') => (string) preg_replace('@[ /(].*@', '', $_SERVER['SERVER_SOFTWARE'] ?? ''),
            xg_text('MEMORY_FOR_PROGRAM') => (string) ini_get('memory_limit'),
            xg_text('LARGEST_UPLOAD') => xg_text('N_MB', xg_number(Collective_Uploads::largestFile() / 1048576)) . ', ' . xg_text('IN_PARTS_OF_N_MB', xg_number(round(Collective_Uploads::partSize() / 1048576, 1))),
            xg_text('SPACE_USED_BY_UPLOADS') => ($isComplete ? '' : '> ') . xg_text('N_MB', xg_number(round($size / 1048576, 1))),
            xg_text('PICTURES_ARE_RESIZED') => $yes(Collective_Images::available()) . (Collective_Images::canWrite('webp') ? ', WebP' : ''),
            'HTTPS' => $yes(Collective_Request::isSecure()),
            'OPcache' => $yes(function_exists('opcache_get_status') && ini_get('opcache.enable')));
    }

    private static function database() {
        if (! Collective_Db::isMysql()) { return 'SQLite ' . Collective_Db::value('SELECT sqlite_version()'); }
        $version = (string) Collective_Db::value('SELECT VERSION()');
        return (stripos($version, 'mariadb') === false ? 'MySQL ' : 'MariaDB ') . preg_replace('/-.*/', '', $version);
    }

    /** Adds up the sizes of the files in a directory. @return array  bytes, and whether there was enough time for all of them */
    private static function sizeOf($directory, $seconds) {
        $size = 0;
        if (! is_dir($directory)) { return array(0, true); }
        $end = microtime(true) + $seconds;
        try {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
                $size += $file->getSize();
                if (microtime(true) > $end) { return array($size, false); }
            }
        } catch (Exception $e) { return array($size, false); }
        return array($size, true);
    }

    // Error log ------------------------------------------------------------------------------------

    /** Returns the end of the error log. */
    public static function logTail() {
        $path = Collective_Errors::logPath();
        if (! is_file($path) || ! is_readable($path)) { return ''; }
        clearstatcache();
        $start = max(0, filesize($path) - self::LOG_LENGTH);
        $text = (string) file_get_contents($path, false, null, $start);
        if ($start > 0) { $text = (string) substr($text, (int) strpos($text, "\n") + 1); }
        return Collective_Text::clean(str_replace(NF_APP_BASE . '/', '', trim($text)));
    }

    public static function emptyLog() {
        $path = Collective_Errors::logPath();
        if (is_file($path)) { file_put_contents($path, ''); }
        if (is_file("$path.1")) { unlink("$path.1"); }
    }
}
