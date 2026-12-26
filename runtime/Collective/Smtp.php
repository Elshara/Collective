<?php
/**
 * Hands e-mail to a mail server that requires signing in, which most hosts recommend over PHP's mail().
 */
final class Collective_Smtp {

    /** Exception code: the server could not be reached or refused the account. */
    const NO_CONNECTION = 421;

    private $connection;
    private $settings;
    /** @var string[] */
    private $features = array();

    /** @param array $settings  host, port, secure (ssl, tls or none), user, password, timeout (seconds) */
    public function __construct(array $settings) {
        $this->settings = $settings + array('host' => 'localhost', 'port' => 587, 'secure' => 'tls', 'user' => '', 'password' => '', 'timeout' => 10);
        $this->connect();
    }

    private function connect(): void {
        $secure = $this->settings['secure'];
        $host = $this->settings['host'];
        $context = stream_context_create(array('ssl' => array('peer_name' => $host, 'SNI_enabled' => true, 'verify_peer' => ! in_array($host, array('localhost', '127.0.0.1'), true), 'verify_peer_name' => ! in_array($host, array('localhost', '127.0.0.1'), true))));
        $this->connection = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . (int) $this->settings['port'], $number, $message, (float) $this->settings['timeout'], STREAM_CLIENT_CONNECT, $context);
        if (! $this->connection) { throw new Exception("No connection to the mail server $host:{$this->settings['port']}: " . ($message ?: 'no reason given'), self::NO_CONNECTION); }
        stream_set_timeout($this->connection, 2 * (int) $this->settings['timeout']);
        $this->expect(220);
        $this->greet();
        if ($secure === 'tls') {
            $this->command('STARTTLS', 220);
            if (! @stream_socket_enable_crypto($this->connection, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { throw new Exception("The mail server $host does not offer a secure connection that can be verified", self::NO_CONNECTION); }
            $this->greet();
        }
        if ((string) $this->settings['user'] !== '') { $this->signIn(); }
    }

    private function greet(): void {
        $name = preg_replace('/:\d+$/', '', Collective_Request::host());
        $this->features = array_slice(explode("\n", $this->command('EHLO ' . (preg_match('/^[a-z0-9.-]+$/i', $name) ? $name : 'localhost'), 250)), 1);
    }

    private function signIn(): void {
        $methods = '';
        foreach ($this->features as $feature) { if (preg_match('/^AUTH[ =](.*)$/i', $feature, $match)) { $methods .= ' ' . strtoupper($match[1]); } }
        try {
            if (strpos($methods, 'PLAIN') !== false) {
                $this->command('AUTH PLAIN ' . base64_encode("\0" . $this->settings['user'] . "\0" . $this->settings['password']), 235);
            } else {
                $this->command('AUTH LOGIN', 334);
                $this->command(base64_encode($this->settings['user']), 334);
                $this->command(base64_encode($this->settings['password']), 235);
            }
        } catch (Exception $e) {
            throw new Exception('The mail server did not accept the user name or password: ' . $e->getMessage(), self::NO_CONNECTION);
        }
    }

    /** @param string $data  headers, an empty line and the body, with CRLF line ends */
    public function send(string $from, string $to, string $data): void {
        try {
            $this->command("MAIL FROM:<$from>", 250);
            $this->command("RCPT TO:<$to>", 250, 251);
            $this->command('DATA', 354);
            $this->write(preg_replace('/^\./m', '..', $data) . "\r\n.\r\n");
            $this->expect(250);
        } catch (Exception $e) {
            $this->quit();
            throw $e;
        }
    }

    public function quit(): void {
        if (! $this->connection) { return; }
        @fwrite($this->connection, "QUIT\r\n");
        @fclose($this->connection);
        $this->connection = null;
    }

    private function command(string $command, int ...$codes): string {
        $this->write($command . "\r\n");
        return $this->expect(...$codes);
    }

    private function write(string $data): void {
        for ($written = 0; $written < strlen($data); $written += $count) {
            $count = @fwrite($this->connection, substr($data, $written, 65536));
            if (! $count) { throw new Exception('The connection to the mail server was lost', self::NO_CONNECTION); }
        }
    }

    private function expect(int ...$codes): string {
        $text = '';
        do {
            $line = @fgets($this->connection, 2048);
            if ($line === false) { throw new Exception('The mail server did not answer', self::NO_CONNECTION); }
            $text .= rtrim(substr($line, 4)) . "\n";
        } while (isset($line[3]) && $line[3] === '-');
        $code = (int) substr($line, 0, 3);
        if (! in_array($code, $codes, true)) { throw new Exception("The mail server answered $code " . trim($text), $code); }
        return trim($text);
    }
}
