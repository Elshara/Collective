<?php
/** A folder of a web space with the program in it, and the server that shows it. */
final class Place {
    public string $folder, $url;
    private int $port;
    private $server = null;

    public function __construct(private array $environment = [], private string $inside = '') {
        $this->folder = sys_get_temp_dir() . '/collective-place-' . bin2hex(random_bytes(6));
        mkdir($this->folder . $inside, 0755, true);
        exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, dirname(__DIR__, 2) . '/build/package.php', $this->folder . $inside])), $said, $code);
        if ($code) { throw new RuntimeException('There is no package: ' . implode("\n", $said)); }
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $this->url = "http://127.0.0.1:$this->port";
        register_shutdown_function([$this, 'end']);
    }

    /** Lets PHP's own web server show the folder, if wanted some seconds later than now. */
    public function serve(int $later = 0): self {
        $command = [PHP_BINARY, '-d', 'opcache.enable=0', '-S', "127.0.0.1:$this->port", '-t', $this->folder];
        if ($this->inside === '') { $command[] = 'index.php'; }
        if ($later) {
            // Inside of the program, this function takes the place of the one of PHP
            file_put_contents("$this->folder.later.php", "<?php\nnamespace Collective;\nfunction time(): int { return \\time() + $later; }\nreturn require '$this->folder/index.php';\n");
            $command[array_key_last($command)] = "$this->folder.later.php";
        }
        $this->server = proc_open($command, [['file', '/dev/null', 'r'], ['file', "$this->folder.log", 'a'], ['file', "$this->folder.log", 'a']], $pipes, $this->folder, ['PHP_CLI_SERVER_WORKERS' => '6'] + $this->environment + $this->plain());
        for ($i = 0; $i < 200; $i++) {
            usleep(25000);
            if ($connection = @fsockopen('127.0.0.1', $this->port, $code, $message, 1)) { fclose($connection); return $this; }
        }
        throw new RuntimeException("The web server did not start: " . file_get_contents("$this->folder.log"));
    }

    /** Starts a command in the folder, as somebody in a terminal, and gives back what it says. */
    public function start(array $arguments, &$output) {
        $process = proc_open([PHP_BINARY, ...$arguments], [['file', '/dev/null', 'r'], ['pipe', 'w'], ['redirect', 1]], $pipes, $this->folder, $this->environment + $this->plain());
        $output = $pipes[1];
        return $process;
    }

    /** Runs a command to its end. Returns [exit code, what it has said]. */
    public function run(array $arguments): array {
        $process = $this->start($arguments, $output);
        $said = stream_get_contents($output);
        return [proc_close($process), $said];
    }

    /** The environment without what belongs to the tests. */
    private function plain(): array { return ['NO_PROXY' => '*', 'no_proxy' => '*'] + array_filter(getenv(), static fn ($name) => ! preg_match('/^(COLLECTIVE|TEST|DB|DATABASE|MYSQL|MARIADB)_/', $name), ARRAY_FILTER_USE_KEY); }

    /** Settings that the installation has written. */
    public function config(): array { return is_file("$this->folder/private/config.php") ? (include "$this->folder/private/config.php") : []; }

    /** Path of the folder that only the network knows. */
    public function hidden(string $name = ''): string { return "$this->folder/private/" . ($this->config()['folder'] ?? '?') . "/$name"; }

    /** Errors that the network has written down. */
    public function errors(): string { return is_file($this->hidden('error.log')) ? file_get_contents($this->hidden('error.log')) : ''; }

    public function end(): void {
        if ($this->server) { proc_terminate($this->server); for ($i = 0; $i < 40 && proc_get_status($this->server)['running']; $i++) { usleep(25000); } proc_terminate($this->server, 9); proc_close($this->server); $this->server = null; }
        if (! is_dir($this->folder)) { return; }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) { $file->isDir() ? rmdir((string) $file) : unlink((string) $file); }
        rmdir($this->folder);
        foreach (["$this->folder.log", "$this->folder.later.php"] as $file) { if (is_file($file)) { unlink($file); } }
    }
}
