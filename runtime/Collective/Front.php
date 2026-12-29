<?php
/**
 * Receives each request and passes it to the part of the program that answers it.
 */
final class Collective_Front {

    /** Answers a request for index.php, which is every request that is not for a file. */
    public static function run(): void {
        if (strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?') === '/collective-rewrite-test') {
            // The installer asks for this address to see whether the rules in .htaccess work
            header('Content-Type: text/plain');
            header('Cache-Control: no-store');
            header('X-Robots-Tag: noindex');
            echo 'rewriting works';
            return;
        }
        Collective_Request::prepare();
        $path = $_SERVER['PATH_INFO'];
        if (PHP_SAPI === 'cli-server' && self::sendOlder($path)) { return; }
        if (PHP_SAPI === 'cli-server' && ($path === '/install.php' || $path === '/cron.php')) {
            // PHP's own web server knows no rules, so it hands everything to this one: php -S localhost:8000 index.php
            if ($path === '/cron.php') { self::cron(); return; }
            if ($missing = Collective_Package::missing()) { Collective_Errors::updating($missing); return; }
            require_once NF_APP_BASE . '/collective/start.php';
            Collective\Install::page();
            return;
        }
        if (strncmp($path, '/.well-known/', 13) === 0 && strpos($path, '/..') === false && is_file(NF_APP_BASE . $path)) {
            // The host proves with such a file that the address belongs to it, to get a certificate. Not every web server finds it
            header('Content-Type: text/plain');
            readfile(NF_APP_BASE . $path);
            return;
        }
        if (! Collective_Config::installed()) { self::notInstalled($path); return; }
        if (strncmp($path, '/files/', 7) === 0) { Collective_Files::serve($path); return; }
        Collective_Request::redirectToCanonicalHost();
        Collective_Request::rejectForeignForms();
        self::sendSecurityHeaders();
        self::upgrade();
        $isNew = ! Collective_Settings::isClassic();
        Collective_Output::start($isNew);
        register_shutdown_function(array('Collective_Jobs', 'afterPage'));
        if (Collective_Styles::serve($path) || Collective_Uploads::serve($path)) { return; }
        if ($isNew) {
            require_once NF_APP_BASE . '/collective/start.php';
            Collective\Look::serve($path) || Collective\Page::serve($path);
            return;
        }
        require NF_APP_BASE . '/lib/index.php'; // the edition of 2008
    }

    /** Sends a picture, script or style of the edition of 2008. Other web servers do that themselves, PHP's own one does not. */
    private static function sendOlder(string $path): bool {
        if (! preg_match('@^/xn_resources/[\w./-]+\.(\w+)$@D', $path, $match) || strpos($path, '..') !== false || ! is_file(NF_APP_BASE . $path)) { return false; }
        $types = array('js' => 'text/javascript', 'svg' => 'image/svg+xml') + Collective_Files::TYPES;
        if (! isset($types[$match[1]])) { return false; }
        Collective_Files::send(NF_APP_BASE . $path, $types[$match[1]]);
        return true;
    }

    private static function notInstalled(string $path): void {
        if ($missing = Collective_Package::missing()) { Collective_Errors::updating($missing); return; }
        // The page for setting up the network needs its styles, also on servers that do not know the rules in .htaccess
        require_once NF_APP_BASE . '/collective/start.php';
        if (Collective\Look::serve($path)) { return; }
        if (Collective\Install::alone()) {
            header('Location: /' . ltrim((string) ($_SERVER['REQUEST_URI'] ?? ''), '/'), true, 302);
            header('Cache-Control: no-store');
            return;
        }
        if (is_file(NF_APP_BASE . '/install.php')) {
            header('Location: ' . Collective_Request::directory() . '/install.php', true, 302);
            header('Cache-Control: no-store');
            return;
        }
        Collective_Errors::page(503, 'This website is being set up', 'To set it up, upload the file install.php and open it in a browser.');
    }

    private static function sendSecurityHeaders(): void {
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        // Pages of the network must not be shown inside other websites, where clicks could be stolen
        header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'");
        header('X-Frame-Options: SAMEORIGIN');
        header_remove('X-Powered-By');
        if (Collective_Request::isSecure()) { header('Strict-Transport-Security: max-age=31536000'); }
    }

    /** Adapts the database after a new version of the program has been uploaded. */
    private static function upgrade(): void {
        $version = COLLECTIVE_VERSION . '/' . Collective_Schema::VERSION;
        $isArriving = Collective_Package::isArriving();
        if (! $isArriving && Collective_Settings::get('code.version') === $version) { return; }
        // Uploading takes a while, and people come meanwhile: the new version begins when all of it is there
        $files = Collective_Package::files();
        $before = Collective_Package::files(Collective_Package::kept());
        if ($files && ($waiting = Collective_Package::waiting($files, $before) ?: ($isArriving ? array('runtime/bootstrap.php') : array())) && ! self::hasWaitedEnough($waiting)) {
            if ($isArriving && function_exists('opcache_reset')) { @opcache_reset(); } // some hosts keep the old version in memory
            Collective_Errors::updating($waiting);
            exit(1);
        }
        if (Collective_Settings::get('code.version') === $version) { return; }
        if (! Collective_Db::lock('upgrade', 30)) { Collective_Errors::page(503, 'We are updating', 'Please try again in a minute.'); exit; }
        Collective_Settings::forget();
        if (Collective_Settings::get('code.version') !== $version) {
            Collective_Schema::upgrade();
            if (Collective_Settings::isClassic()) { XN_Cache::remove(XN_Cache::ALL); }
            foreach (glob(Collective_Config::privatePath('cache/*')) ?: array() as $path) { @unlink($path); }
            if (function_exists('opcache_reset')) { @opcache_reset(); } // files of the same date would stay as they were
            require_once NF_APP_BASE . '/collective/start.php';
            Collective\Server::prepare(); // new rules for the web server
            if ($files) { Collective_Package::tidy($files, $before); }
            Collective_Package::keep();
            Collective_Settings::set('code.version', $version);
            if (! Collective_Settings::isClassic()) { Collective\Network::renew(); Collective\Job::add('checkup'); }
        }
        Collective_Db::unlock('upgrade');
    }

    /** Whether the same files have been missing for half an hour. Then the network does without them, and its checks say so. */
    private static function hasWaitedEnough(array $waiting): bool {
        $sum = md5(implode("\n", $waiting));
        list($since, $last) = explode(' ', Collective_Settings::get('code.waiting') . ' ') + array('', '');
        if ($last === $sum) { return (int) $since < time() - 1800; }
        Collective_Settings::set('code.waiting', time() . " $sum");
        return false;
    }

    // Postponed work -------------------------------------------------------------------------------

    /** Does what is said in a terminal, see collective.php. Returns 0 if it has worked. */
    public static function terminal(array $arguments): int {
        if (PHP_SAPI !== 'cli') { http_response_code(404); return 1; }
        require_once NF_APP_BASE . '/collective/start.php';
        Collective\Terminal::belong();
        $_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if (Collective_Config::installed()) {
            Collective_Request::prepare();
            self::upgrade();
        }
        $code = Collective\Terminal::start($arguments);
        if (Collective_Config::installed()) { Collective_Jobs::afterCommand(); }
        return $code;
    }

    /** Answers a request for cron.php. */
    public static function cron(): void {
        if (! Collective_Config::installed()) {
            http_response_code(503);
            echo 'Not installed';
            if (PHP_SAPI === 'cli') { exit(1); }
            return;
        }
        if (PHP_SAPI === 'cli') {
            $_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            Collective_Request::prepare();
            self::upgrade();
            Collective_Settings::set('jobs.last_cron', time());
            Collective_Jobs::run(240);
            return;
        }
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        if (isset($_GET['ping'])) { echo 'pong'; return; }
        if (isset($_GET['job'], $_GET['claim']) && is_string($_GET['job']) && is_string($_GET['claim'])) {
            Collective_Jobs::serve((int) $_GET['job'], $_GET['claim']);
            return;
        }
        $isOwnRequest = isset($_GET['run']) && is_string($_GET['run']) && Collective_Jobs::checkSignature($_GET['run']);
        $key = (string) Collective_Config::get('cron_key');
        $isScheduled = $key !== '' && isset($_GET['key']) && is_string($_GET['key']) && hash_equals($key, $_GET['key']);
        if (! $isOwnRequest && ! $isScheduled) { http_response_code(403); echo 'The key is missing or wrong'; return; }
        Collective_Request::prepare();
        self::upgrade();
        if ($isScheduled) { Collective_Settings::set('jobs.last_cron', time()); }
        Collective_Jobs::run($isScheduled ? 50 : 25, true, $isOwnRequest ? self::endResponse(...) : null);
        if ($isScheduled) { echo 'Done'; }
    }

    /** Lets the requesting page go on while the work is being done. */
    private static function endResponse(): void {
        header('Content-Length: 0');
        header('Connection: close');
        http_response_code(200);
        foreach (array('fastcgi_finish_request', 'litespeed_finish_request') as $function) {
            if (function_exists($function)) { $function(); return; }
        }
        while (ob_get_level()) { ob_end_flush(); }
        flush();
    }
}
