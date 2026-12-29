<?php
/**
 * Works out the address of the current request, and presents it to the application the way Ning's front
 * end did.
 */
final class Collective_Request {

    /** Prepares $_SERVER and $_POST. Called once, before the application starts. */
    public static function prepare(): void {
        foreach (array('HTTP_USER_AGENT', 'HTTP_REFERER', 'HTTP_ACCEPT_LANGUAGE', 'QUERY_STRING', 'REMOTE_ADDR') as $name) {
            if (! isset($_SERVER[$name])) { $_SERVER[$name] = ''; }
        }
        if (! isset($_SERVER['REQUEST_METHOD'])) { $_SERVER['REQUEST_METHOD'] = 'GET'; }
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        if (preg_match('@^https?://[^/]+(/.*)?$@i', $uri, $match)) { $uri = $match[1] ?? '/'; } // absolute form, as sent to proxies
        if ($uri === '' || $uri[0] !== '/') { $uri = '/' . $uri; }
        $_SERVER['REQUEST_URI'] = $_SERVER['HTTP_X_NING_REQUEST_URI'] = $uri;
        // Scripts of the application write the name of this file before the path
        $_SERVER['PATH_INFO'] = preg_replace('@^/index\.php(?=/|$)@', '', rawurldecode(strtok($uri, '?'))) ?: '/';
        $_SERVER['DOCUMENT_ROOT'] = NF_APP_BASE;
        // What the visitor has asked for, before the network's own address takes its place
        if (! isset($_SERVER['SENT'])) { $_SERVER['SENT'] = array(self::sentHost(), self::sentSecurely()); }
        $host = self::host();
        $_SERVER['HTTP_HOST'] = $host;
        $_SERVER['SERVER_NAME'] = preg_replace('/:\d+$/', '', $host);
        $_SERVER['SCRIPT_URI'] = self::origin() . $_SERVER['PATH_INFO'];
        if (self::isSecure()) { $_SERVER['HTTPS'] = 'on'; }
        self::keepRedirectsHere();
        self::prepareUploads();
    }

    /** Parameters with the address of the page to go to afterwards. */
    const REDIRECT_PARAMETERS = array('target', 'successTarget', 'joinTarget', 'joinGroupTarget', 'cancelTarget', 'cancelUrl', 'previousUrl');

    /**
     * Makes sure that links to this network cannot be used to send people to another website, e.g., to one
     * that imitates the sign-in page.
     */
    private static function keepRedirectsHere(): void {
        foreach (self::REDIRECT_PARAMETERS as $name) {
            foreach (array('_GET', '_POST', '_REQUEST') as $variable) {
                if (! isset($GLOBALS[$variable][$name])) { continue; }
                $GLOBALS[$variable][$name] = self::ownAddress($GLOBALS[$variable][$name]);
            }
        }
    }

    /** Returns an address within this network: the given one, or if it belongs to another host, the same path here. */
    public static function ownAddress($url): string {
        $url = is_string($url) ? trim($url) : '';
        if ($url === '') { return ''; }
        // Browsers read \\ as / and skip control characters, so such addresses are not what they seem
        if (preg_match('/[\x00-\x1f\\\\]/', $url)) { return self::origin() . '/'; }
        if (preg_match('@^/(?!/)@', $url) || $url[0] === '?') { return $url; }
        if (preg_match('@^https?://[^/?#]*(.*)$@is', $url, $match)) {
            if (stripos($url, self::origin() . '/') === 0) { return $url; }
            $path = $match[1];
            if ($path === '' || $path[0] !== '/') { $path = '/' . $path; }
            return self::origin() . '/' . ltrim($path, '/');
        }
        return self::origin() . '/';
    }

    /**
     * Returns the host name, with the port if it is unusual.
     *
     * It comes from the configuration, not from what the browser sent, because it ends up in links and
     * e-mails: otherwise anyone could have password-reset links made that point to their own server.
     */
    public static function host(): string {
        $configured = parse_url((string) Collective_Config::get('url'));
        if (! empty($configured['host'])) {
            return strtolower($configured['host']) . (isset($configured['port']) ? ':' . $configured['port'] : '');
        }
        return self::sentHost();
    }

    /** Returns the path from the root of the website to this installation; "" if it is the root itself. */
    public static function directory(): string {
        return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }

    /** Returns the host name the browser asked for. */
    public static function sentHost(): string {
        if (isset($_SERVER['SENT'])) { return $_SERVER['SENT'][0]; }
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost'));
        return preg_match('/^(\[[0-9a-f:.]+\]|[a-z0-9_.-]+)(:\d{1,5})?$/', $host) ? $host : 'localhost';
    }

    /** Whether the visitor's browser is using HTTPS, also when a proxy such as Cloudflare is in between. */
    public static function sentSecurely(): bool {
        if (isset($_SERVER['SENT'])) { return $_SERVER['SENT'][1]; }
        if (! empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') { return true; }
        if (($_SERVER['SERVER_PORT'] ?? '') == 443) { return true; }
        $protocol = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
        if ($protocol !== '') { return $protocol === 'https'; }
        if (strtolower($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on') { return true; }
        return strpos($_SERVER['HTTP_CF_VISITOR'] ?? '', '"https"') !== false;
    }

    /** Whether the network's own address starts with https. */
    public static function isSecure(): bool {
        $url = (string) Collective_Config::get('url');
        return $url === '' ? self::sentSecurely() : stripos($url, 'https://') === 0;
    }

    /** Returns the start of every address of the network, e.g., https://example.com. */
    public static function origin(): string {
        return (self::isSecure() ? 'https://' : 'http://') . self::host();
    }

    /**
     * Sends browsers and search engines that use another spelling of the address (http instead of https,
     * with www instead of without) to the configured one, so that every page has a single address.
     */
    public static function redirectToCanonicalHost(): void {
        if (! Collective_Config::get('url') || PHP_SAPI === 'cli' || ! empty($_SERVER['HTTP_X_COLLECTIVE_JOB'])) { return; }
        $sameHost = preg_replace('/:(?:80|443)$/D', '', self::sentHost()) === preg_replace('/:(?:80|443)$/D', '', self::host());
        // Some proxies do not say that the visitor uses https. Where nobody has been seen to use it since yesterday, leading
        // everybody from http to https would go round in circles
        if (self::isSecure() && self::sentSecurely() && (int) Collective_Settings::get('https.seen') < time() - 3600) { Collective_Settings::set('https.seen', (string) time()); }
        if ($sameHost && (self::sentSecurely() || ! self::isSecure() || (int) Collective_Settings::get('https.seen') < time() - 86400)) { return; }
        if (! in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET', 'HEAD'), true)) {
            // A redirected form would lose its fields, so accept it as it is if the host is right
            if ($sameHost) { return; }
            Collective_Errors::page(421, 'This form was sent to the wrong address', 'Please open <a href="' . htmlspecialchars(self::origin()) . '/">' . htmlspecialchars(self::host()) . '</a> and try again.');
            exit;
        }
        // A host that is not a variant of the network's own name is somebody's scan or a wrong DNS entry; it is redirected too.
        // Where the folder of a subdomain lies inside of another website, its own addresses do not have that folder
        $path = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $folder = self::directory();
        if ($folder !== '' && strncmp($path, "$folder/", strlen($folder) + 1) === 0) { $path = substr($path, strlen($folder)); }
        header('Location: ' . self::origin() . $path, true, 301);
        header('Cache-Control: max-age=3600');
        exit;
    }

    /**
     * Refuses forms that another website submits on behalf of a signed-in member.
     *
     * The application adds a token to its own forms but only logged when it was missing. Browsers name
     * the page that a form comes from, which protects every form, including those without a token.
     */
    public static function rejectForeignForms(): void {
        if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET', 'HEAD', 'OPTIONS'), true)) { return; }
        if (PHP_SAPI === 'cli' || ! empty($_SERVER['HTTP_X_COLLECTIVE_JOB'])) { return; }
        // A program with a key. Browsers do not send one for another website, and below /api no cookie counts
        if (self::key() !== '' && preg_match('~^/api(?:/|$)~D', (string) ($_SERVER['PATH_INFO'] ?? ''))) { return; }
        $site = strtolower($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');
        if ($site === 'same-origin') { return; }
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin === '' && ! empty($_SERVER['HTTP_REFERER'])) { $origin = $_SERVER['HTTP_REFERER']; }
        if ($origin === '' && $site === '') { return; } // not a browser, so it carries no member's cookie either
        $parts = parse_url($origin);
        $host = isset($parts['host']) ? strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '') : '';
        if ($host !== '' && ($host === self::host() || $host === self::sentHost())) { return; }
        if (empty($_COOKIE[Collective_Session::cookieName()])) { return; } // signed out: nothing to protect
        error_log('Refused a form from another site: ' . substr($origin, 0, 200) . ' to ' . ($_SERVER['REQUEST_URI'] ?? ''));
        Collective_Errors::page(403, 'This form came from another site', 'For your safety it was not accepted.');
        exit;
    }

    /**
     * Returns the key that a program has sent with "Authorization: Bearer ...", or ''.
     *
     * Some servers keep this header to themselves, and a website behind a password of the host needs it for that: the key can
     * be sent as "X-API-Key" as well.
     */
    public static function key(): string {
        foreach (array('HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'REDIRECT_REDIRECT_HTTP_AUTHORIZATION') as $name) {
            if (preg_match('/^Bearer\s+(\S+)$/i', trim((string) ($_SERVER[$name] ?? '')), $match)) { return $match[1]; }
        }
        return trim((string) ($_SERVER['HTTP_X_API_KEY'] ?? ''));
    }

    /**
     * The visitor's address, as far as it can be trusted. Used to limit attempts.
     *
     * A request that comes from this server or its own local network has been passed on by a proxy, such as the one in front
     * of a container. The proxy adds the address of the visitor at the end of X-Forwarded-For; what stands before that may
     * have been made up by the visitor. Proxies elsewhere, such as Cloudflare, have to be named: client_address_header.
     */
    public static function address(): string {
        $address = $_SERVER['REMOTE_ADDR'] ?? '';
        $isPublic = static fn (string $one): bool => (bool) filter_var($one, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        $header = (string) Collective_Config::get('client_address_header', '');
        if ($header !== '') {
            $sent = trim(explode(',', $_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $header))] ?? '')[0]);
            if (filter_var($sent, FILTER_VALIDATE_IP)) { $address = $sent; }
        } elseif ($address !== '' && ! $isPublic($address)) {
            foreach (array_reverse(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')) as $sent) {
                if ($isPublic($sent = trim($sent))) { $address = $sent; break; }
            }
        }
        // A household or server normally controls a whole /64 of IPv6 addresses
        if (strpos($address, ':') !== false && ($packed = @inet_pton($address)) !== false) {
            $address = inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8)) . '/64';
        }
        return $address;
    }

    /**
     * Describes uploaded files the way the application expects: $_POST['file'] is the original name, and
     * $_POST['file:status'], 'file:size' and 'file:type' tell how the upload went.
     */
    private static function prepareUploads(): void {
        self::addUploadsInParts();
        foreach ($_FILES as $field => $file) {
            if (is_array($file['name'])) { continue; } // name[] fields are read from $_FILES
            if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                $_POST[$field] = '';
                $_POST[$field . ':status'] = UPLOAD_ERR_NO_FILE;
                continue;
            }
            $_POST[$field] = $_REQUEST[$field] = Collective_Files::registerUpload($file);
            $_POST[$field . ':status'] = $_REQUEST[$field . ':status'] = $file['error'];
            $_POST[$field . ':size'] = $file['size'];
            $_POST[$field . ':type'] = $file['error'] === UPLOAD_ERR_OK ? Collective_Files::detectType($file['tmp_name'], $file['name']) : $file['type'];
        }
    }

    /** Adds the files that were sent in parts to $_FILES. The form names them: uploaded[field] = key, uploadedName[field] = name. */
    private static function addUploadsInParts(): void {
        $keys = $_POST['uploaded'] ?? null;
        $names = $_POST['uploadedName'] ?? null;
        unset($_POST['uploaded'], $_POST['uploadedName'], $_REQUEST['uploaded'], $_REQUEST['uploadedName']);
        if (! is_array($keys)) { return; }
        foreach ($keys as $field => $key) {
            if (! is_string($key) || ! preg_match('/^\w+$/D', (string) $field)) { continue; }
            $name = is_array($names) && is_string($names[$field] ?? null) ? $names[$field] : 'file';
            $_FILES[$field] = Collective_Uploads::take($key, $name) ?? array('name' => $name, 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_PARTIAL, 'size' => 0);
        }
    }
}
