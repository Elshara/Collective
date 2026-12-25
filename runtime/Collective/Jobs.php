<?php
/**
 * Runs work that has been postponed until after the page was sent: e-mails to many members, clean-up...
 *
 * Shared hosts have no permanent processes, so work is started in whichever of these ways the host allows:
 *  - cron.php is requested by the host's scheduler, every five minutes or so;
 *  - a page that creates work requests cron.php itself, without waiting for the answer;
 *  - if the server cannot reach itself, that page does some of the work after its answer has been sent.
 */
final class Collective_Jobs {

    const MAX_ATTEMPTS = 4;
    /** A job that has not finished after this many seconds is taken to have been stopped by the host. */
    const TIMEOUT = 600;

    /** Whether this request has created work. */
    private static $hasWork = false;
    /** The job that this request is executing. */
    private static $current = null;

    /**
     * Adds a job.
     *
     * @param string $url  the address of the network that does the work
     * @param array|string $content  what to send to it
     */
    public static function add(string $url, $content, string $type, int $delay = 0): string {
        self::$hasWork = true;
        return Collective_Db::insert('job', array('owner' => class_exists('XN_Profile', false) ? (string) XN_Profile::current()->screenName : (string) Collective_Session::screenName(), 'url' => $url, 'content_type' => $type,
                'body' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), 'run_after' => time() + $delay, 'created' => time()));
    }

    /** Notes that there is work other than jobs, i.e., e-mail. */
    public static function noteWork(): void {
        self::$hasWork = true;
    }

    // Starting -------------------------------------------------------------------------------------

    /** Called when a page has been sent. Sees to it that new or forgotten work gets done. */
    public static function afterPage(): void {
        try {
            // Now and then check for work that an earlier request has left behind
            $isDue = self::$hasWork || (random_int(1, 20) === 1 && (int) Collective_Settings::get('jobs.last_run', 0) < time() - 300);
            if (! $isDue || self::$current) { return; }
            if (Collective_Settings::get('jobs.loopback', '1') !== '0') {
                $reply = self::request('/cron.php?run=' . self::signature(), false);
                if ($reply['status'] === 200 || $reply['status'] === 204) { return; }
                if ($reply['status'] === 0 && stripos((string) $reply['error'], 'timed out') !== false) { return; } // it has been sent
                Collective_Settings::set('jobs.loopback', '0'); // cron.php tries again from time to time
            }
            if (! self::releaseVisitor()) { return; } // the visitor would have to wait; leave the work to cron.php
            self::run(20, false);
        } catch (Throwable $e) {
            Collective_Errors::log($e);
        }
    }

    /** Ends the answer to the visitor while PHP continues. Returns whether the server supports that. */
    private static function releaseVisitor(): bool {
        foreach (array('fastcgi_finish_request', 'litespeed_finish_request') as $function) {
            if (function_exists($function)) { $function(); return true; }
        }
        return false;
    }

    /** Proves to cron.php that a request comes from this installation. */
    public static function signature(): string {
        $hour = intdiv(time(), 3600);
        return $hour . '.' . Collective_Crypto::sign("run $hour", 'cron');
    }

    public static function checkSignature(string $signature): bool {
        list($hour, $code) = explode('.', $signature . '.', 3);
        return abs((int) $hour - intdiv(time(), 3600)) <= 1 && Collective_Crypto::verify('run ' . (int) $hour, 'cron', $code);
    }

    /** Requests an address of this installation, in the way that has been found to work on this host. */
    private static function request(string $path, bool $wait): array {
        return Collective_Http::self($path, array('headers' => array('X-Collective-Job' => '1'), 'address' => Collective_Settings::get('jobs.address') ?: null), $wait);
    }

    /** Finds out whether, and how, the server can reach itself. */
    public static function testLoopback(): bool {
        foreach (array_unique(array('', $_SERVER['SERVER_ADDR'] ?? '127.0.0.1', '127.0.0.1')) as $address) {
            $reply = Collective_Http::self('/cron.php?ping=1', array('headers' => array('X-Collective-Job' => '1'), 'timeout' => 5, 'address' => $address ?: null));
            if ($reply['status'] === 200 && trim($reply['body']) === 'pong') {
                Collective_Settings::set('jobs.address', $address ?: null);
                Collective_Settings::set('jobs.loopback', '1');
                return true;
            }
        }
        Collective_Settings::set('jobs.loopback', '0');
        return false;
    }

    // Running --------------------------------------------------------------------------------------

    /**
     * Does as much of the waiting work as fits into the time.
     *
     * @param bool $mayRunHere  whether this process may execute a job itself, which ends it, if the server cannot reach itself
     */
    public static function run(float $seconds, bool $mayRunHere = true): void {
        if (! Collective_Db::lock('jobs', 0)) { return; } // somebody else is at it
        @ignore_user_abort(true);
        @set_time_limit((int) $seconds + 60);
        $end = microtime(true) + $seconds;
        Collective_Settings::set('jobs.last_run', time());
        if (self::isNew()) { require_once NF_APP_BASE . '/collective/start.php'; Collective\Job::plan(); }
        $canReachItself = Collective_Settings::get('jobs.loopback', '1') !== '0' || (random_int(1, 12) === 1 && self::testLoopback());
        Collective_Mailer::deliver($end); // e-mails come first, because people are waiting for them
        while (microtime(true) < $end && ($job = self::claim())) {
            if ($canReachItself) {
                $reply = self::request("/cron.php?job={$job['id']}&claim={$job['claim']}", true);
                if ($reply['status'] !== 0) { continue; } // serve() has recorded how it went
                $canReachItself = self::testLoopback();
                if ($canReachItself) { self::finish($job, 'No answer: ' . $reply['error']); continue; }
            }
            if ($mayRunHere) {
                Collective_Mailer::deliver($end);
                self::maintain($end);
                Collective_Db::unlock('jobs');
                self::serve((int) $job['id'], $job['claim']); // does not return
            }
            self::release($job);
            break;
        }
        Collective_Mailer::deliver($end); // those that the jobs have written
        self::maintain($end);
        Collective_Db::unlock('jobs');
    }

    /** Whether the network uses the part of the program in collective/. */
    private static function isNew(): bool {
        return Collective_Settings::get('edition') === 'new';
    }

    /** Takes the next job, so that no other process does. */
    private static function claim(): ?array {
        $claim = Collective_Crypto::token(20);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $now = time();
            $id = Collective_Db::value('SELECT id FROM {job} WHERE run_after <= ? AND claimed < ? ORDER BY run_after, id LIMIT 1', array($now, $now - self::TIMEOUT));
            if ($id === null) { return null; }
            if (Collective_Db::exec('UPDATE {job} SET claimed = ?, claim = ?, attempts = attempts + 1 WHERE id = ? AND claimed < ?', array($now, $claim, (int) $id, $now - self::TIMEOUT))) {
                return Collective_Db::row('SELECT * FROM {job} WHERE id = ?', array((int) $id));
            }
        }
        return null;
    }

    private static function release(array $job): void {
        Collective_Db::update('job', array('claimed' => 0, 'claim' => '', 'attempts' => $job['attempts'] - 1), array('id' => (int) $job['id']));
    }

    /** Executes a job as if the member who caused it had sent the form. Ends the request. */
    public static function serve(int $id, string $claim): void {
        $job = Collective_Db::row('SELECT * FROM {job} WHERE id = ? AND claim = ? AND claimed > 0', array($id, $claim));
        if (! $job || $claim === '') { http_response_code(404); echo 'No such job'; exit; }
        self::$current = $job;
        $content = json_decode($job['body'], true);
        $parts = parse_url($job['url']);
        $_SERVER['REQUEST_URI'] = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
        $_SERVER['QUERY_STRING'] = $parts['query'] ?? '';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['CONTENT_TYPE'] = $job['content_type'];
        parse_str($parts['query'] ?? '', $_GET);
        $_POST = is_array($content) ? $content : array();
        $_REQUEST = $_POST + $_GET;
        $_COOKIE = $_FILES = array();
        Collective_Request::prepare();
        Collective_Session::impersonate($job['owner'] === '' ? null : $job['owner']);
        @set_time_limit(300);
        ob_start();
        if (strncmp($job['url'], 'collective:', 11) === 0) { self::serveNative($job, is_array($content) ? $content : array()); }
        register_shutdown_function(static function () use ($job) {
            $error = error_get_last();
            $hasDied = $error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true);
            $status = (int) http_response_code();
            self::finish($job, $hasDied ? $error['message'] : ($status >= 500 ? "Status $status" : null));
        });
        require NF_APP_BASE . '/lib/index.php';
        exit;
    }

    /** Does a job of the part of the program in collective/, see Jobs/ there. */
    private static function serveNative(array $job, array $content): void {
        require_once NF_APP_BASE . '/collective/start.php';
        $error = null;
        try { Collective\Job::work(substr($job['url'], 11), $content); }
        catch (Throwable $e) { $error = $e->getMessage() . ' @ ' . basename(dirname($e->getFile())) . '/' . basename($e->getFile()) . ':' . $e->getLine(); Collective_Errors::log($e); }
        self::finish($job, $error);
        exit;
    }

    /** Records how a job went: removes it, or schedules another attempt. */
    private static function finish(array $job, ?string $error): void {
        if ($error === null) {
            Collective_Db::exec('DELETE FROM {job} WHERE id = ?', array((int) $job['id']));
            return;
        }
        $path = strtok($job['url'], '?');
        if ($job['attempts'] >= self::MAX_ATTEMPTS) {
            error_log("Gave up on the job $path: $error");
            Collective_Db::exec('DELETE FROM {job} WHERE id = ?', array((int) $job['id']));
            return;
        }
        error_log("The job $path failed and will be repeated: $error");
        Collective_Db::update('job', array('claimed' => 0, 'claim' => '', 'last_error' => mb_substr($error, 0, 1000), 'run_after' => time() + 60 * 4 ** $job['attempts']), array('id' => (int) $job['id']));
    }

    /** Whether this request executes a job. */
    public static function isRunning(): bool {
        return self::$current !== null;
    }

    // Clean-up -------------------------------------------------------------------------------------

    private static function maintain(float $end): void {
        if (! self::isNew()) { Collective_Search::continueReindexing($end); }
        if ((int) Collective_Settings::get('jobs.last_cleaning', 0) > time() - 3600) { return; }
        Collective_Settings::set('jobs.last_cleaning', time());
        $now = time();
        Collective_Db::exec('DELETE FROM {account_session} WHERE expires < ?', array($now));
        Collective_Db::exec('DELETE FROM {attempt} WHERE happened < ?', array($now - 86400));
        Collective_Tokens::deleteExpired();
        if (! self::isNew()) { XN_Cache::_clean(); }
        Collective_Mailer::clean();
        foreach (glob(Collective_Config::volatilePath('tmp/*')) ?: array() as $file) {
            if (is_file($file) && @filemtime($file) < $now - 86400) { @unlink($file); }
        }
        if (! self::isNew()) { XN_Event::fire('collective/maintenance', array($end)); }
    }
}
