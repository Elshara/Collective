<?php
/**
 * Requests to other servers. Uses curl if the host has it, and PHP's own streams otherwise.
 */
final class Collective_Http {

    const AGENT = 'Mozilla/5.0 (compatible; Collective/' . COLLECTIVE_VERSION . ')';

    /** @var \Closure|null  tests: answers instead of the other servers; gets the address and the options and returns what differs from an empty reply */
    public static ?\Closure $instead = null;

    /**
     * Sends a request to an address that a member may have supplied.
     *
     * Only public servers are contacted: otherwise a member could enter the address of a feed that is
     * really something on the host's internal network, and read the reply.
     *
     * @param array $options  method, headers (name => value), body, timeout, maxSize, maxRedirects
     * @return array{status: int, headers: array, body: string, url: string, error: ?string}  status 0 if there was no reply
     */
    public static function fetch(string $url, array $options = array()): array {
        $options += array('method' => 'GET', 'headers' => array(), 'body' => null, 'timeout' => 10, 'maxSize' => 5000000, 'maxRedirects' => 4);
        if (self::$instead) { return (array) (self::$instead)($url, $options) + array('status' => 200, 'headers' => array(), 'body' => '', 'url' => $url, 'error' => null); }
        for ($i = 0; ; $i++) {
            $address = self::publicAddress($url, $problem);
            if (! $address) { return self::failure($url, $problem); }
            $reply = self::send($url, $options, $address);
            $location = $reply['headers']['location'] ?? '';
            if ($location === '' || ! in_array($reply['status'], array(301, 302, 303, 307, 308), true)) { return $reply; }
            if ($i >= $options['maxRedirects']) { return self::failure($url, 'Too many redirects'); }
            $url = self::resolve($location, $url);
            if ($reply['status'] < 307 && $options['method'] !== 'HEAD') { $options['method'] = 'GET'; $options['body'] = null; }
        }
    }

    /**
     * Sends a request to this installation itself.
     *
     * @param array $options  see fetch(); address - IP address to use instead of looking up the host name
     * @param bool $wait  false to return as soon as it has been sent
     */
    public static function self(string $path, array $options = array(), bool $wait = true): array {
        $options += array('method' => 'GET', 'headers' => array(), 'body' => null, 'timeout' => $wait ? 120 : 2, 'maxSize' => 5000000, 'verify' => false, 'address' => null);
        return self::send(Collective_Request::origin() . $path, $options, $options['address']);
    }

    /** Whether the text is an address of a public web page. */
    public static function isPublicUrl(string $url): bool {
        return self::publicAddress($url, $problem) !== null;
    }

    /** Returns the absolute address that a link leads to when it appears on the given page. */
    public static function resolve(string $link, string $base): string {
        if (preg_match('@^[a-z][a-z0-9+.-]*:@i', $link)) { return $link; }
        $parts = parse_url($base);
        $origin = ($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if (strncmp($link, '//', 2) === 0) { return ($parts['scheme'] ?? 'http') . ':' . $link; }
        if ($link !== '' && $link[0] === '/') { return $origin . $link; }
        $directory = preg_replace('@/[^/]*$@', '/', $parts['path'] ?? '/');
        return $origin . ($directory === '' ? '/' : $directory) . $link;
    }

    /** Returns the IP address to connect to, or null if the server is not a public one. */
    private static function publicAddress(string $url, ?string &$problem): ?string {
        $parts = parse_url($url);
        if (! $parts || empty($parts['host']) || ! in_array(strtolower($parts['scheme'] ?? ''), array('http', 'https'), true)) {
            $problem = 'Not a web address';
            return null;
        }
        if (isset($parts['port']) && ! in_array($parts['port'], array(80, 443, 8000, 8080, 8443), true)) {
            $problem = 'Port not allowed';
            return null;
        }
        $host = trim($parts['host'], '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? array($host) : self::lookUp($host);
        if (! $addresses) {
            $problem = 'Unknown server';
            return null;
        }
        foreach ($addresses as $address) {
            if (! self::isPublicAddress($address)) {
                $problem = 'Not a public server';
                return null;
            }
        }
        return $addresses[0];
    }

    private static function lookUp(string $host): array {
        $addresses = @gethostbynamel($host) ?: array();
        if (! $addresses && function_exists('dns_get_record')) {
            foreach (@dns_get_record($host, DNS_AAAA) ?: array() as $record) { $addresses[] = $record['ipv6']; }
        }
        return $addresses;
    }

    public static function isPublicAddress(string $address): bool {
        $packed = @inet_pton($address);
        if ($packed === false) { return false; }
        // ::ffff:10.0.0.1 and 64:ff9b::10.0.0.1 are other spellings of an IPv4 address
        if (strlen($packed) === 16 && (substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff" || substr($packed, 0, 12) === "\0\x64\xff\x9b" . str_repeat("\0", 8))) {
            $address = inet_ntop(substr($packed, 12));
        }
        if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { return false; }
        foreach (array('100.64.0.0/10', '192.0.0.0/24', '198.18.0.0/15', '224.0.0.0/4') as $range) { // shared, test and multicast networks
            list($network, $bits) = explode('/', $range);
            if (strpos($address, '.') && (ip2long($address) >> (32 - (int) $bits)) === (ip2long($network) >> (32 - (int) $bits))) { return false; }
        }
        return true;
    }

    /** @param string|null $address  the IP address that was checked, so that a second look-up cannot return another one */
    private static function send(string $url, array $options, ?string $address): array {
        $lines = array();
        foreach ($options['headers'] as $name => $value) { $lines[] = $name . ': ' . str_replace(array("\r", "\n"), ' ', $value); }
        // Some hosts offer cURL and then give nothing: they have forbidden it
        $curl = function_exists('curl_init') ? @curl_init($url) : null;
        return $curl instanceof CurlHandle ? self::sendWithCurl($curl, $url, $options, $lines, $address) : self::sendWithStream($url, $options, $lines, $address);
    }

    private static function sendWithCurl(CurlHandle $curl, string $url, array $options, array $lines, ?string $address): array {
        $body = '';
        $headers = array();
        $settings = array(
                CURLOPT_CUSTOMREQUEST => $options['method'],
                CURLOPT_NOBODY => $options['method'] === 'HEAD',
                CURLOPT_HTTPHEADER => $lines,
                CURLOPT_USERAGENT => self::AGENT,
                CURLOPT_CONNECTTIMEOUT => min(10, $options['timeout']),
                CURLOPT_TIMEOUT => $options['timeout'],
                CURLOPT_ENCODING => '',
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_HEADERFUNCTION => static function ($curl, $line) use (&$headers) {
                    if (strncasecmp($line, 'HTTP/', 5) === 0) { $headers = array(); } // a new reply, e.g., after 100 Continue
                    elseif (strpos($line, ':')) { list($name, $value) = explode(':', $line, 2); $headers[strtolower(trim($name))] = trim($value); }
                    return strlen($line);
                },
                CURLOPT_WRITEFUNCTION => static function ($curl, $data) use (&$body, $options) {
                    $body .= $data;
                    return strlen($body) > $options['maxSize'] ? 0 : strlen($data);
                });
        if ($options['body'] !== null) { $settings[CURLOPT_POSTFIELDS] = $options['body']; }
        if (($options['verify'] ?? true) === false) { $settings[CURLOPT_SSL_VERIFYPEER] = false; $settings[CURLOPT_SSL_VERIFYHOST] = 0; } // our own server; its certificate may be for the public name only
        if ($address !== null && ! getenv('HTTPS_PROXY') && ! getenv('https_proxy')) {
            $parts = parse_url($url);
            $port = $parts['port'] ?? (strtolower($parts['scheme']) === 'https' ? 443 : 80);
            $settings[CURLOPT_RESOLVE] = array(trim($parts['host'], '[]') . ":$port:" . (strpos($address, ':') !== false ? "[$address]" : $address));
        }
        curl_setopt_array($curl, $settings);
        $succeeded = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = $succeeded === false ? curl_error($curl) : null;
        return array('status' => $error && ! $status ? 0 : $status, 'headers' => $headers, 'body' => $body, 'url' => $url, 'error' => $error);
    }

    private static function sendWithStream(string $url, array $options, array $lines, ?string $address): array {
        $parts = parse_url($url);
        $context = array(
                'http' => array('method' => $options['method'], 'header' => implode("\r\n", $lines), 'user_agent' => self::AGENT, 'content' => (string) $options['body'],
                        'timeout' => $options['timeout'], 'follow_location' => 0, 'ignore_errors' => true, 'protocol_version' => 1.1),
                'ssl' => ($options['verify'] ?? true) ? array('peer_name' => $parts['host'], 'SNI_enabled' => true) : array('verify_peer' => false, 'verify_peer_name' => false));
        $context['http']['header'] = trim($context['http']['header'] . "\r\nConnection: close");
        $target = $url;
        if ($address !== null) {
            $host = strpos($address, ':') !== false ? "[$address]" : $address;
            $target = $parts['scheme'] . '://' . $host . (isset($parts['port']) ? ':' . $parts['port'] : '') . ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
            $context['http']['header'] .= "\r\nHost: " . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        }
        $stream = @fopen($target, 'rb', false, stream_context_create($context));
        if (! $stream) { return self::failure($url, error_get_last()['message'] ?? 'No connection'); }
        stream_set_timeout($stream, $options['timeout']);
        $body = (string) stream_get_contents($stream, $options['maxSize']);
        $status = 0;
        $headers = array();
        foreach (stream_get_meta_data($stream)['wrapper_data'] ?? array() as $line) {
            if (preg_match('@^HTTP/\S+ (\d+)@', $line, $match)) { $status = (int) $match[1]; $headers = array(); }
            elseif (strpos($line, ':')) { list($name, $value) = explode(':', $line, 2); $headers[strtolower(trim($name))] = trim($value); }
        }
        fclose($stream);
        return array('status' => $status, 'headers' => $headers, 'body' => $body, 'url' => $url, 'error' => null);
    }

    private static function failure(string $url, ?string $error): array {
        return array('status' => 0, 'headers' => array(), 'body' => '', 'url' => $url, 'error' => $error);
    }
}
