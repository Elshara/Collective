<?php
/** A folder of a web space with the program in it, and the server that shows it. */
final class Place {
    public string $folder, $url;
    public int $port;
    /** Whether the program stays as it is while the server runs: then PHP may remember its files, which is faster */
    public bool $isSteady = false;
    private array $servers = [];

    /** With $isWhole, the folder gets everything that is in the project, as in the ZIP file that GitHub offers, instead of the package. */
    public function __construct(private array $environment = [], private string $inside = '', bool $isWhole = false) {
        $this->folder = sys_get_temp_dir() . '/collective-place-' . bin2hex(random_bytes(6));
        mkdir($this->folder . $inside, 0755, true);
        $root = dirname(__DIR__, 2);
        if ($isWhole) { exec('cd ' . escapeshellarg($root) . ' && git ls-files -z --cached --others --exclude-standard | tar --create --null --files-from=- | tar --extract --directory=' . escapeshellarg($this->folder . $inside), $said, $code); }
        else { exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, "$root/build/package.php", $this->folder . $inside])), $said, $code); }
        if ($code) { throw new RuntimeException('There is no package: ' . implode("\n", $said)); }
        $this->port = self::freePort();
        $this->url = "http://127.0.0.1:$this->port";
        register_shutdown_function([$this, 'end']);
    }

    /**
     * Returns a port that no other test gets as long as this one runs: an empty folder says that it is taken. The system gives those from
     * 32768 on to any connection, so one of them could be gone just before the server begins, and a test would talk to another network.
     */
    public static function freePort(): int {
        for ($try = 0; $try < 2000; $try++) {
            $port = random_int(20000, 32000);
            $mine = sys_get_temp_dir() . "/collective-port-$port";
            if (! @mkdir($mine)) { continue; }
            register_shutdown_function(static fn () => @rmdir($mine));
            if ($free = @stream_socket_server("tcp://127.0.0.1:$port", $code, $message, STREAM_SERVER_BIND)) { fclose($free); return $port; }
        }
        throw new RuntimeException('No port is free.');
    }

    /** Lets PHP's own web server show the folder, if wanted some seconds later than now, or without sending everything to index.php. */
    public function serve(int $later = 0, bool $isPlain = false): self {
        $command = [...$this->php(), '-d', 'opcache.enable=' . (int) $this->isSteady, '-d', 'opcache.max_accelerated_files=20000', '-S', "127.0.0.1:$this->port", '-t', $this->folder];
        if ($this->inside === '' && ! $isPlain) { $command[] = 'index.php'; }
        if ($later) {
            // Inside of the program, this function takes the place of the one of PHP
            file_put_contents("$this->folder.later.php", "<?php\nnamespace Collective;\nfunction time(): int { return \\time() + $later; }\nreturn require '$this->folder/index.php';\n");
            $command[array_key_last($command)] = "$this->folder.later.php";
        }
        return $this->runs($command, ['PHP_CLI_SERVER_WORKERS' => '6'])->waits();
    }

    /** Takes everything away except for what is named, as if somebody had uploaded only that. */
    public function onlyWith(array $files): self {
        exec('rm -rf ' . escapeshellarg($this->folder) . ' && mkdir -p ' . escapeshellarg($this->folder));
        foreach ($files as $name) { copy(dirname(__DIR__, 2) . "/$name", "$this->folder/$name"); }
        return $this;
    }

    /** Starts a program that goes on until the end of the test, such as another web server. */
    public function runs(array $command, array $environment = []): self {
        $this->servers[] = proc_open($command, [['file', '/dev/null', 'r'], ['file', "$this->folder.log", 'a'], ['file', "$this->folder.log", 'a']], $pipes, $this->folder, $environment + $this->environment + $this->plain());
        return $this;
    }

    /** Waits until a web server answers. */
    public function waits(): self {
        for ($i = 0; $i < 200; $i++) {
            usleep(25000);
            if (! proc_get_status(end($this->servers))['running']) { break; }
            if ($connection = @fsockopen('127.0.0.1', $this->port, $code, $message, 1)) { fclose($connection); return $this; }
        }
        throw new RuntimeException("The web server did not start: " . file_get_contents("$this->folder.log"));
    }

    /** Starts a command in the folder, as somebody in a terminal, and gives back what it says. */
    public function start(array $arguments, &$output) {
        $process = proc_open([...$this->php(), ...$arguments], [['file', '/dev/null', 'r'], ['pipe', 'w'], ['redirect', 1]], $pipes, $this->folder, $this->environment + $this->plain());
        $output = $pipes[1];
        return $process;
    }

    /** Runs a command to its end. Returns [exit code, what it has said]. */
    public function run(array $arguments): array {
        $process = $this->start($arguments, $output);
        $said = stream_get_contents($output);
        return [proc_close($process), $said];
    }

    /** Sets up a network from the terminal, for tests that are about what comes afterwards. If that does not work, it says why. */
    public function founds(array $answers = []): self {
        $answers += ['name' => 'Garden', 'owner' => 'Ada', 'email' => 'ada@example.com', 'password' => 'violets and roses', 'url' => $this->url];
        [$code, $said] = $this->run(['install.php', ...array_map(static fn ($name, $value) => "--$name=$value", array_keys($answers), $answers)]);
        if ($code !== 0 || empty($this->config()['installed'])) { throw new RuntimeException("The network could not be set up (code $code): $said " . $this->errors()); }
        return $this;
    }

    /** PHP, with a mail program that puts letters into a file: no test ever sends one to somebody. */
    public function php(): array { return [PHP_BINARY, '-d', 'sendmail_path=' . $this->mailer()]; }

    /** The command that takes the letters. */
    public function mailer(): string { return "/bin/sh -c 'cat >> $0' $this->folder.mail"; }

    /** The environment without what belongs to the tests. */
    private function plain(): array { return ['NO_PROXY' => '*', 'no_proxy' => '*'] + array_filter(getenv(), static fn ($name) => ! preg_match('/^(COLLECTIVE|TEST|DB|DATABASE|MYSQL|MARIADB)_/', $name), ARRAY_FILTER_USE_KEY); }

    /** Settings that the installation has written. */
    public function config(): array { return is_file("$this->folder/private/config.php") ? (include "$this->folder/private/config.php") : []; }

    /** Path of the folder that only the network knows. */
    public function hidden(string $name = ''): string { return "$this->folder/private/" . ($this->config()['folder'] ?? '?') . "/$name"; }

    /** Errors that the network has written down. */
    public function errors(): string { return is_file($this->hidden('error.log')) ? file_get_contents($this->hidden('error.log')) : ''; }

    /** Stops the web server. */
    public function stop(): void {
        foreach (array_reverse($this->servers) as $server) {
            // Before PHP 8.3, the helpers of its own web server went on without it, and answered at the same address
            exec('pgrep -P ' . (int) proc_get_status($server)['pid'], $helpers);
            proc_terminate($server);
            for ($i = 0; $i < 40 && proc_get_status($server)['running']; $i++) { usleep(25000); }
            proc_terminate($server, 9);
            proc_close($server);
            if ($helpers) { exec('kill -9 ' . implode(' ', array_map('intval', $helpers)) . ' 2>/dev/null'); }
            $helpers = [];
        }
        $this->servers = [];
    }

    /** Stops everything and clears the folder. A page that has just been shown may still have work to do, and files come and go meanwhile. */
    public function end(): void {
        $this->stop();
        for ($i = 0; $i < 60 && ($left = array_filter([$this->folder, ...glob("$this->folder.*")], 'file_exists')); $i++) {
            if ($i) { usleep(50000); }
            exec('rm -rf -- ' . implode(' ', array_map('escapeshellarg', $left)) . ' 2>&1');
            clearstatcache();
        }
    }
}
