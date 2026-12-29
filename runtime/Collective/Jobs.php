<?php
/**
 * Runs work that has been postponed until after the page was sent: e-mails to many members, clean-up...
 *
 * Shared hosts have no permanent processes, so work is started in whichever of these ways the host allows:
 *  - cron.php is requested by the host's scheduler, every five minutes or so;
 *  - a page that creates work requests cron.php itself, without waiting for the answer;
 *  - if the server cannot reach itself, that page does some of the work after its answer has been sent.
 *
 * One process does all of it, however many visitors there are: small hosts allow only a few at the same time. Before it goes
 * home, it looks whether something has come in the meantime; if its time is over, it calls the next one.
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
            // After five quiet minutes, the next page wakes the work that comes round regularly: letters, planned posts, new versions
            $isDue = self::$hasWork || (int) Collective_Settings::get('jobs.last_run', 0) < time() - 300;
            if (! $isDue || self::$current || self::call()) { return; }
            if (! self::releaseVisitor()) { return; } // the visitor would have to wait; leave the work to cron.php
            self::run(20, false);
        } catch (Throwable $e) {
            Collective_Errors::log($e);
        }
    }

    /** Called after a command in a terminal: nobody waits for a page there, so what it has caused is done at once. */
    public static function afterCommand(): void {
        if (! self::$hasWork) { return; }
        self::$hasWork = false;
        self::run(20);
    }

    /** Sees to it that a process of the server does what is waiting. Returns whether there is one. */
    private static function call(): bool {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            if (! Collective_Db::isFree('jobs')) { return true; } // it looks again before it goes home
            if (Collective_Settings::get('jobs.loopback', '1') === '0') { return false; }
            if (! Collective_Db::lock('jobs.call', 0)) { return true; } // another page is calling at this moment
            try { $reply = self::request('/cron.php?run=' . self::signature(), false); }
            finally { Collective_Db::unlock('jobs.call'); }
            if ($reply['status'] === 0 && stripos((string) $reply['error'], 'timed out') !== false) { return true; } // it has been sent
            if ($reply['status'] !== 200 && $reply['status'] !== 204) {
                Collective_Settings::set('jobs.loopback', '0'); // cron.php tries again from time to time
                return false;
            }
            // Another page may have relied on this call when the work had just been finished
            if (! self::isDue()) { return true; }
        }
        return true;
    }

    /** Whether there is a job whose time has come. */
    private static function isDue(): bool {
        return Collective_Db::value('SELECT 1 FROM {job} WHERE run_after <= ? AND claimed < ? LIMIT 1', array(time(), time() - self::TIMEOUT)) !== null;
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
     * @param bool $mayRunHere  whether this process may execute a job of the edition of 2008 itself, which ends it, if the
     *         server cannot reach itself
     * @param ?callable $begin  called as soon as it is certain who does the work
     */
    public static function run(float $seconds, bool $mayRunHere = true, ?callable $begin = null): void {
        @ignore_user_abort(true);
        $end = microtime(true) + $seconds;
        $person = Collective_Session::screenName();
        $isNew = ! Collective_Settings::isClassic();
        if ($isNew) { require_once NF_APP_BASE . '/collective/start.php'; }
        do {
            $hasLock = Collective_Db::lock('jobs', 0); // otherwise, somebody else is at it
            if ($begin) { $begin(); $begin = null; }
            if (! $hasLock) { break; }
            @set_time_limit((int) $seconds + 60);
            try {
                Collective_Settings::set('jobs.last_run', time());
                if ($isNew) { Collective\Job::plan(); }
                Collective_Mailer::deliver($end); // e-mails come first, because people are waiting for them
                $isDone = self::work($end, $mayRunHere);
                $last = (int) Collective_Db::value('SELECT MAX(id) FROM {mail_queue}');
                $isSent = Collective_Mailer::deliver($end); // those that the jobs have written
                self::maintain($end);
            } finally {
                Collective_Db::unlock('jobs');
            }
            // What has come in the meantime was left to this process, because it was still here
            $isMore = self::isDue() || (int) Collective_Db::value('SELECT MAX(id) FROM {mail_queue}') > $last;
            $hasRoom = microtime(true) < $end && self::hasMemory();
        } while ($isDone && $isMore && $hasRoom);
        if ($isNew && $hasLock) { Collective\Job::begin($person); }
        if ($hasLock && ! $hasRoom && ($isMore || ! $isSent)) { self::call(); } // the next one carries on
    }

    /** Does one job after the other. Returns whether all have been done for which the time has come. */
    private static function work(float $end, bool $mayRunHere): bool {
        $canReachItself = null;
        while (microtime(true) < $end && self::hasMemory()) {
            $job = self::claim();
            if (! $job) { return true; }
            if (self::isNative($job)) { self::serveNative($job); continue; }
            // The edition of 2008 needs a process of its own for each job
            $canReachItself ??= Collective_Settings::get('jobs.loopback', '1') !== '0' || (random_int(1, 12) === 1 && self::testLoopback());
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
            return false;
        }
        return true;
    }

    /** Whether there is enough memory for another job. */
    private static function hasMemory(): bool {
        $limit = Collective_Images::bytes((string) ini_get('memory_limit'));
        return $limit <= 0 || memory_get_usage() < $limit * .6;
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
        if (self::isNative($job)) { self::serveNative($job); exit; }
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
        register_shutdown_function(static function () use ($job) {
            $error = error_get_last();
            $hasDied = $error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true);
            $status = (int) http_response_code();
            self::finish($job, $hasDied ? $error['message'] : ($status >= 500 ? "Status $status" : null));
        });
        require NF_APP_BASE . '/lib/index.php';
        exit;
    }

    /** Whether the job belongs to the program in collective/, see Jobs/ there. */
    private static function isNative(array $job): bool {
        return strncmp($job['url'], 'collective:', 11) === 0;
    }

    /** Does such a job in this process, as if it had been started for this job alone. */
    private static function serveNative(array $job): void {
        static $isWatched = false;
        require_once NF_APP_BASE . '/collective/start.php';
        if (! $isWatched) {
            $isWatched = true;
            register_shutdown_function(static function () {
                // PHP has given up in the middle of a job, because of the memory or the time
                if (self::$current && self::isNative(self::$current)) { self::finish(self::$current, error_get_last()['message'] ?? 'It ended early'); }
            });
        }
        self::$current = $job;
        @set_time_limit(300);
        $error = null;
        ob_start();
        try {
            Collective\Job::begin($job['owner'] === '' ? null : $job['owner']);
            Collective\Job::work(substr($job['url'], 11), json_decode($job['body'], true) ?: array());
        } catch (Throwable $e) {
            $error = $e->getMessage() . ' @ ' . basename(dirname($e->getFile())) . '/' . basename($e->getFile()) . ':' . $e->getLine();
            Collective_Errors::log($e);
        }
        ob_end_clean();
        self::$current = null;
        self::finish($job, $error);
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
        if (Collective_Settings::isClassic()) { Collective_Search::continueReindexing($end); }
        if ((int) Collective_Settings::get('jobs.last_cleaning', 0) > time() - 3600) { return; }
        Collective_Settings::set('jobs.last_cleaning', time());
        $now = time();
        Collective_Db::exec('DELETE FROM {account_session} WHERE expires < ?', array($now));
        Collective_Db::exec('DELETE FROM {attempt} WHERE happened < ?', array($now - 86400));
        Collective_Tokens::deleteExpired();
        if (Collective_Settings::isClassic()) { XN_Cache::_clean(); }
        Collective_Mailer::clean();
        foreach (array_merge(glob(Collective_Config::privatePath('tmp/*')) ?: array(), glob(Collective_Config::privatePath('locks/*')) ?: array()) as $file) {
            if (is_file($file) && @filemtime($file) < $now - 86400) { @unlink($file); }
        }
        if (Collective_Settings::isClassic()) { XN_Event::fire('collective/maintenance', array($end)); self::renew(); }
    }

    /** Gets the newest version for a network of 2008 that was set up with one file. The new edition does it with a job of its own. */
    private static function renew(): void {
        require_once NF_APP_BASE . '/collective/start.php';
        if (Collective\Fetch::origin(NF_APP_BASE)[0] === '') { return; }
        try { Collective\Version::update(); } catch (Throwable $e) { Collective_Errors::log($e); }
    }
}
