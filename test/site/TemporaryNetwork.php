<?php
/**
 * A network of its own for one run of the tests: an SQLite database, uploads and settings in a temporary
 * folder, served by PHP's own web server. Nothing of the installation around it is touched.
 */
class TemporaryNetwork {

    const EMAIL = 'owner@example.com';
    const PASSWORD = 'correct horse';
    private $directory, $server, $port, $environment;

    /** @return array  url, and e-mail and password of the owner */
    public function start() {
        $url = $this->prepare();
        $this->install($url);
        $this->serve();
        return array('url' => $url, 'email' => self::EMAIL, 'password' => self::PASSWORD);
    }

    /** Serves the program before it has been installed. @return string  its address */
    public function startWithoutInstalling() {
        $url = $this->prepare();
        $this->serve();
        return $url;
    }

    /** Returns the settings that the installer has written. */
    public function config() {
        return is_file($this->directory . '/config.php') ? include $this->directory . '/config.php' : array();
    }

    /** Path of the folder with the settings */
    public function directory() {
        return $this->directory;
    }

    private function prepare() {
        $this->directory = sys_get_temp_dir() . '/collective-site-' . bin2hex(random_bytes(6));
        mkdir($this->directory . '/xn_volatile', 0700, true);
        mkdir($this->directory . '/files', 0700);
        register_shutdown_function(array($this, 'end'));
        $this->port = self::freePort();
        $this->environment = array('COLLECTIVE_CONFIG' => $this->directory . '/config.php', 'COLLECTIVE_FILES' => $this->directory . '/files', 'PHP_CLI_SERVER_WORKERS' => '4')
                + array_filter(getenv(), 'is_string');
        return "http://127.0.0.1:$this->port";
    }

    /** In a process of its own, so that the tests do not share any state with the network. */
    private function install($url) {
        $input = array('db' => array('dsn' => 'sqlite:' . $this->directory . '/network.sqlite'), 'url' => $url, 'name' => 'Garden Friends', 'owner' => 'Olivia Owner',
                'email' => self::EMAIL, 'password' => self::PASSWORD, 'timezone' => 'Europe/Berlin', 'locale' => 'en_US');
        $code = 'require ' . var_export(dirname(__DIR__, 2) . '/runtime/bootstrap.php', true) . ';'
                . '$problems = Collective_Installer::install(json_decode(' . var_export(json_encode($input), true) . ', true));'
                . 'Collective_Config::save(array("mail" => array("transport" => "log")));'
                . 'echo json_encode($problems);';
        $process = proc_open(array(PHP_BINARY, '-r', $code), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, null, $this->environment);
        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        proc_close($process);
        if (trim($output) !== '[]') { throw new RuntimeException('The network could not be installed: ' . $output . implode("\n", $this->problems())); }
    }

    private function serve() {
        $this->server = proc_open(array(PHP_BINARY, '-d', 'upload_max_filesize=20M', '-d', 'post_max_size=24M', '-S', "127.0.0.1:$this->port", __DIR__ . '/router.php'),
                array(0 => array('file', '/dev/null', 'r'), 1 => array('file', $this->directory . '/server.log', 'a'), 2 => array('file', $this->directory . '/server.log', 'a')), $pipes, dirname(__DIR__, 2), $this->environment);
        for ($i = 0; $i < 100; $i++) {
            usleep(50000);
            $connection = @fsockopen('127.0.0.1', $this->port, $code, $message, 1);
            if ($connection) { fclose($connection); return; }
        }
        throw new RuntimeException('PHP\'s web server did not start: ' . file_get_contents($this->directory . '/server.log'));
    }

    private static function freePort() {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        return $port;
    }

    /** Path of the log with the errors of the network */
    public function log() {
        return $this->directory . '/xn_volatile/error.log';
    }

    /** Path of the file that receives the e-mails, one JSON object per line */
    public function mails() {
        return $this->directory . '/xn_volatile/mail.log';
    }

    /** Lines in the network's log */
    public function problems() {
        return is_file($this->log()) ? file($this->log(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : array();
    }

    /** Stops the server and removes everything. */
    public function end() {
        if ($this->server) {
            proc_terminate($this->server, 2);
            for ($i = 0; $i < 40 && proc_get_status($this->server)['running']; $i++) { usleep(50000); }
            proc_terminate($this->server, 9);
            proc_close($this->server);
            $this->server = null;
        }
        if (! is_dir($this->directory)) { return; }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->directory);
    }
}
