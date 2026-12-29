<?php
/**
 * Checks whether a web host can run the network, and sets it up. Used by install.php.
 */
final class Collective_Installer {

    /**
     * Tests the server.
     *
     * @return array[]  each with: name; status "good", "note" (works, but not everything) or "bad" (cannot be installed); text (HTML)
     */
    public static function checks(): array {
        $checks = array();
        $add = static function (string $name, string $status, string $text) use (&$checks) { $checks[] = array('name' => $name, 'status' => $status, 'text' => $text); };

        $add('PHP ' . PHP_VERSION, PHP_VERSION_ID >= 80100 ? 'good' : 'bad', PHP_VERSION_ID >= 80100 ? 'New enough.' : 'PHP 8.1 or newer is needed. Choose it in your hosting control panel.');

        foreach (array('pdo_mysql' => 'talks to the database', 'mbstring' => 'handles text in all languages', 'simplexml' => 'reads settings and feeds', 'json' => 'exchanges data with pages',
                'ctype' => 'checks text', 'iconv' => 'converts text', 'fileinfo' => '', 'openssl' => 'protects connections to other servers') as $extension => $use) {
            if ($use === '' || extension_loaded($extension)) { continue; }
            $add("PHP extension $extension", 'bad', "It $use. Switch it on in your hosting control panel, usually on the page where the PHP version is chosen.");
        }
        if (! array_filter($checks, static fn ($check) => $check['status'] === 'bad')) { $add('PHP extensions', 'good', 'Everything that is required is there.'); }
        if (! Collective_Images::available()) { $add('Pictures', 'note', 'The PHP extension <b>gd</b> is missing. Photos are then shown in their original size, which makes pages slow. Switch it on if you can.'); }
        elseif (! Collective_Images::canWrite('webp')) { $add('Pictures', 'note', 'Photos are resized, but not converted to the smaller WebP format, because the PHP extension gd was built without it.'); }
        else { $add('Pictures', 'good', 'Photos are resized and converted to WebP.'); }
        if (! extension_loaded('curl') && ! ini_get('allow_url_fopen')) { $add('Connections to other servers', 'note', 'Not possible, so RSS boxes and video links cannot be used. Switch on the PHP extension <b>curl</b>.'); }

        foreach (array('xn_private', 'files') as $directory) {
            $path = NF_APP_BASE . '/' . $directory;
            $problem = self::writeProblem($path);
            $add("Folder $directory", $problem === null ? 'good' : 'bad', $problem ?? 'Can be written.');
        }

        $size = min(Collective_Images::bytes((string) ini_get('upload_max_filesize')), Collective_Images::bytes((string) ini_get('post_max_size')) ?: PHP_INT_MAX);
        $megabytes = round($size / 1048576);
        $add('Largest upload: ' . $megabytes . ' MB', $size >= 16 * 1048576 ? 'good' : 'note', $size >= 16 * 1048576 ? 'Enough for photos. For longer videos, raise <code>upload_max_filesize</code> and <code>post_max_size</code>.'
                : 'Photos of modern phones and videos can be larger. Raise <code>upload_max_filesize</code> and <code>post_max_size</code> in your hosting control panel.');
        $memory = Collective_Images::bytes((string) ini_get('memory_limit'));
        if ($memory > 0 && $memory < 96 * 1048576) { $add('Memory: ' . ini_get('memory_limit'), 'note', 'Large photos need more. Set <code>memory_limit</code> to 128M or higher.'); }
        return $checks;
    }

    private static function writeProblem(string $path): ?string {
        if (! is_dir($path) && ! @mkdir($path, 0755, true)) { return 'It does not exist and could not be created. Create it in the file manager.'; }
        $file = $path . '/.write-test-' . bin2hex(random_bytes(4));
        if (@file_put_contents($file, 'test') !== 4) { return 'It cannot be written. In the file manager, set the permissions of this folder to 755, or to 775 if that does not help.'; }
        @unlink($file);
        return null;
    }

    /** Returns the path from the root of the website to this installation; "" if it is the root itself. */
    public static function directory(): string {
        return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }

    /** Whether the web server passes addresses that are not files to index.php. Needs a working request to itself. Null if unknown. */
    public static function rewritingWorks(string $url): ?bool {
        $reply = Collective_Http::self('/collective-rewrite-test', array('headers' => array('X-Collective-Job' => '1'), 'timeout' => 5));
        if ($reply['status'] === 0) { return null; }
        return trim($reply['body']) === 'rewriting works';
    }

    /**
     * Tries to use a database.
     *
     * @param array $input  host, port, name, user, password, prefix
     * @return array{0: array, 1: ?string}  settings for Collective_Config, and what is wrong or null
     */
    public static function database(array $input): array {
        $host = trim((string) ($input['host'] ?? '')) ?: 'localhost';
        $port = '';
        if (preg_match('/^(.+):(\d+)$/', $host, $match)) { list(, $host, $port) = $match; }
        $dsn = strpos($host, '/') === 0 ? "mysql:unix_socket=$host" : "mysql:host=$host" . ($port === '' ? '' : ";port=$port");
        $settings = array('dsn' => $dsn . ';dbname=' . trim((string) ($input['name'] ?? '')) . ';charset=utf8mb4', 'user' => trim((string) ($input['user'] ?? '')),
                'password' => (string) ($input['password'] ?? ''), 'prefix' => preg_replace('/\W+/', '', (string) ($input['prefix'] ?? '')));
        if (! empty($input['dsn'])) { $settings['dsn'] = $input['dsn']; }
        try {
            Collective_Db::connect($settings);
            if (Collective_Db::isMysql()) {
                $version = (string) Collective_Db::value('SELECT VERSION()');
                $isMaria = stripos($version, 'mariadb') !== false;
                preg_match('/(\d+\.\d+)(?:\.\d+)?(?=-mariadb)/i', $version, $match) || preg_match('/^(\d+\.\d+)/', $version, $match);
                $minimum = $isMaria ? '10.3' : '5.7';
                if (version_compare($match[1] ?? '0', $minimum, '<')) { return array($settings, 'The database server is ' . ($isMaria ? 'MariaDB ' : 'MySQL ') . ($match[1] ?? $version) . ', but at least version ' . $minimum . ' is needed.'); }
            }
            Collective_Db::pdo()->exec('CREATE TABLE ' . $settings['prefix'] . 'install_test (id INT NOT NULL)');
            Collective_Db::pdo()->exec('DROP TABLE ' . $settings['prefix'] . 'install_test');
        } catch (PDOException $e) {
            Collective_Db::disconnect();
            return array($settings, self::explain($e, $settings));
        }
        return array($settings, null);
    }

    /** Says in plain words why the database could not be used. */
    private static function explain(PDOException $e, array $settings): string {
        $message = $e->getMessage();
        if (strpos($message, '[1045]') !== false) { return 'The user name or the password of the database is wrong. Many hosts put the name of your hosting account in front of both, as in <code>account_name</code>.'; }
        if (strpos($message, '[1044]') !== false || strpos($message, '1142') !== false) { return 'The user may not use this database. In the control panel, add the user to the database with all privileges.'; }
        if (strpos($message, '[1049]') !== false) { return 'There is no database with this name. Create it in the control panel first. Many hosts put the name of your hosting account in front of it.'; }
        if (strpos($message, '[2002]') !== false) { return 'There is no database server at this address. Most hosts use <code>localhost</code>; others show the address next to the database in the control panel.'; }
        return 'The database server answered: ' . htmlspecialchars($message);
    }

    /** Whether the database already contains a network with this prefix. */
    public static function hasNetwork(): bool {
        try {
            return (bool) Collective_Db::value('SELECT 1 FROM {account} LIMIT 1');
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Sets up the network and creates the account of its owner.
     *
     * @param array $input  db: see database(); url; name: of the network; owner: full name; email; password; timezone; locale
     * @return string[]  what is wrong, by field; empty if it has been installed
     */
    public static function install(array $input): array {
        $problems = array();
        $url = rtrim(trim((string) ($input['url'] ?? '')), '/');
        if (! preg_match('@^https?://[a-z0-9.:\[\]_-]+$@i', $url)) { $problems['url'] = 'Enter the address of the website, such as https://example.com, without a folder.'; }
        foreach (array('name' => 'Enter a name for the network.', 'owner' => 'Enter your name.') as $field => $text) {
            if (trim((string) ($input[$field] ?? '')) === '') { $problems[$field] = $text; }
        }
        if (! filter_var(trim((string) ($input['email'] ?? '')), FILTER_VALIDATE_EMAIL)) { $problems['email'] = 'Enter your e-mail address. You will sign in with it.'; }
        if (mb_strlen((string) ($input['password'] ?? '')) < XN_Profile::SHORTEST_PASSWORD) { $problems['password'] = 'The password needs at least ' . XN_Profile::SHORTEST_PASSWORD . ' characters.'; }
        elseif (strlen((string) $input['password']) > XN_Profile::LONGEST_PASSWORD) { $problems['password'] = 'The password is too long.'; }
        list($database, $problem) = self::database($input['db'] ?? array());
        if ($problem !== null) { $problems['db'] = $problem; }
        elseif (self::hasNetwork() && ! self::wasInterrupted($database)) { $problems['db'] = 'This database already contains a network. Enter another table prefix to keep both, or an empty database.'; }
        if ($problems) { return $problems; }

        $old = Collective_Config::get('secret');
        Collective_Config::save(array('installed' => false, 'started' => true, 'db' => $database, 'url' => strtolower($url),
                'secret' => is_string($old) && strlen($old) >= 32 ? $old : Collective_Crypto::token(32), 'cron_key' => Collective_Crypto::token(18)));
        Collective_Schema::install();
        Collective_Db::exec('DELETE FROM {account}'); // of an attempt that was interrupted
        Collective_Settings::forget();
        foreach (array('app.id' => 'n' . bin2hex(random_bytes(6)), 'app.name' => trim($input['name']), 'app.created' => time(), 'app.online' => 'Y', 'code.version' => COLLECTIVE_VERSION . '/' . Collective_Schema::VERSION) as $name => $value) {
            Collective_Settings::set($name, $value);
        }

        if (($input['edition'] ?? 'classic') === 'new') {
            require_once NF_APP_BASE . '/collective/start.php';
            try { Collective\Network::found($input); }
            catch (Collective\Problem $problem) { return array($problem->field ?: 'general' => $problem->getMessage()); }
            Collective_Config::save(array('installed' => true, 'started' => false));
            return array();
        }
        if ($problems = self::found($input)) { return $problems; }
        Collective_Config::save(array('installed' => true, 'started' => false));
        return array();
    }

    /**
     * Founds a network of 2008 in a database that has its tables: its name, the account of its owner, its time zone and language.
     *
     * @return string[]  what is wrong, by field; empty if it is there
     */
    public static function found(array $input): array {
        foreach (array('edition' => 'classic', 'app.name' => trim($input['name']), 'app.online' => 'Y') as $name => $value) { Collective_Settings::set($name, $value); }
        $owner = XN_Profile::create($input['email'], $input['password']);
        $owner->setFullName($input['owner']);
        $result = $owner->save();
        if ($result !== true) { return array('email' => implode(' ', (array) $result)); }
        Collective_Settings::set('app.owner', $owner->screenName);
        self::setDefaults($input);
        return array();
    }

    /** Whether an earlier attempt with the same database did not get to its end, for example because the host stopped it. */
    private static function wasInterrupted(array $database): bool {
        return Collective_Config::get('started') === true && Collective_Config::get('db.dsn') === $database['dsn'] && Collective_Config::get('db.prefix') === $database['prefix'];
    }

    /** Stores the time zone and the language in the settings of the main widget. */
    private static function setDefaults(array $input): void {
        $xml = simplexml_load_file(NF_APP_BASE . '/instances/main/widget-configuration.xml');
        $timezone = (string) ($input['timezone'] ?? 'UTC');
        $xml->config->timezone = in_array($timezone, DateTimeZone::listIdentifiers(), true) ? $timezone : 'UTC';
        $locale = (string) ($input['locale'] ?? 'en_US');
        $xml->config->locale = preg_match('/^[a-z]{2}_[A-Z]{2}$/', $locale) && is_file(NF_APP_BASE . "/lib/XG_MessageCatalog_$locale.php") ? $locale : 'en_US';
        Collective_Settings::set('widget.main.public', $xml->asXML());
        $private = simplexml_load_file(NF_APP_BASE . '/xn_private/main-private-configuration.xml');
        $private->privateConfig->tzSet = 1;
        Collective_Settings::set('widget.main.private', $private->asXML());
    }

    /** Ideas that need the network to run already. */
    public static function finish(string $screenName): void {
        Collective_Request::prepare();
        Collective_Session::start($screenName);
        Collective_Jobs::testLoopback();
    }
}
