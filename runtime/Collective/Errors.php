<?php
/**
 * Logs problems and shows visitors a plain error page instead of a blank one.
 */
final class Collective_Errors {

    private static $failed = false;
    private static $hasLogged = false;

    /**
     * Decides what PHP reports.
     *
     * The application was written when reading a missing array key or property was not worth a warning,
     * and does so on every page. Those warnings are switched off; real errors are logged to
     * error.log in the private folder and are never shown to visitors.
     */
    public static function start(): void {
        ini_set('display_errors', '0');
        ini_set('html_errors', '0');
        ini_set('log_errors', '1');
        $log = self::logPath();
        if (is_writable(is_file($log) ? $log : dirname($log))) {
            if (@filesize($log) > 5000000) { @rename($log, $log . '.1'); }
            ini_set('error_log', $log);
        }
        error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        set_exception_handler(array(__CLASS__, 'fail'));
        register_shutdown_function(array(__CLASS__, 'onShutdown'));
        if (getenv('COLLECTIVE_TRACE')) { self::trace(getenv('COLLECTIVE_TRACE')); }
    }

    public static function logPath(): string {
        return Collective_Config::privatePath('error.log');
    }

    /** Logs an unhandled problem and ends the request with the error page. */
    public static function fail(Throwable $e): void {
        self::$failed = true;
        // While files are being uploaded, some are missing, some are half there, and some are already of the next version
        $waiting = Collective_Package::missing();
        if ($e instanceof ParseError && Collective_Package::isDamaged($e->getFile())) { $waiting[] = Collective_Package::name($e->getFile()); }
        if ($waiting || Collective_Package::isArriving()) { self::updating($waiting); exit(1); }
        self::log($e);
        if ($e instanceof PDOException && ! Collective_Db::isConnected()) {
            self::page(503, 'The network cannot reach its data at the moment', 'Please try again in a few minutes.', '<a href="/install.php">Is it your network? This page helps.</a>');
            exit(1);
        }
        self::page(500);
        exit(1);
    }

    /** Asks people to come back while the program is being uploaded, and tells the owner what is still missing. */
    public static function updating(array $waiting): void {
        $count = count($waiting);
        $names = implode(', ', array_slice($waiting, 0, 8)) . ($count > 8 ? ' …' : '');
        $what = $waiting ? ($count === 1 ? 'One file has' : "$count files have") . " not arrived yet: $names." : 'Not all files have arrived yet.';
        $then = 'If nothing is being uploaded any more, upload the program once more, or open the page install.php here: it can get the program by itself.';
        if (PHP_SAPI === 'cli') { self::page(503, 'Not all files are there yet', "$what $then"); return; }
        if (! class_exists('Collective_Config') || ! Collective_Config::installed()) {
            self::page(503, 'Not all files are there yet', htmlspecialchars($what) . ' When the upload has finished, open this page again. ' . $then, '<a href="">Look again</a>');
            return;
        }
        self::page(503, 'We are updating', 'Please come back in a few minutes.', '<details><summary>Is it your network?</summary><p>The new version begins when all of its files are there. ' . htmlspecialchars($what) . " $then</p></details>");
    }

    /** Writes the problem, where it happened and how the code got there to the log. */
    public static function log(Throwable $e): void {
        self::$hasLogged = true;
        $message = '';
        for ($cause = $e; $cause; $cause = $cause->getPrevious()) {
            $message .= ($message ? "\nCaused by " : '') . get_class($cause) . ': ' . $cause->getMessage()
                    . ' in ' . $cause->getFile() . ':' . $cause->getLine() . "\n" . $cause->getTraceAsString();
        }
        error_log(($_SERVER['REQUEST_METHOD'] ?? 'CLI') . ' ' . strtok($_SERVER['REQUEST_URI'] ?? '', '?') . "\n" . $message);
    }

    /** Whether a part of the page could not be made. */
    public static function hasLogged(): bool {
        return self::$hasLogged;
    }

    /** PHP ends a request without calling the exception handler when memory or time runs out. */
    public static function onShutdown(): void {
        $error = error_get_last();
        if (self::$failed || ! $error || ! in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) { return; }
        self::page(500);
    }

    /** Shows a page that depends on nothing that might be broken. */
    public static function page(int $code, ?string $title = null, ?string $text = null, ?string $link = null): void {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, ($title ?? 'The request failed') . "\n" . ($text ?? 'See ' . self::logPath()) . "\n");
            return;
        }
        while (ob_get_level()) { @ob_end_clean(); }
        echo self::html($code, $title, $text, $link);
    }

    /**
     * Sets the headers for the error page and returns it.
     *
     * @param string $title  plain text
     * @param string $text  HTML
     * @param string $link  HTML of the link below the text; by default to the main page
     */
    public static function html(int $code, ?string $title = null, ?string $text = null, ?string $link = null): string {
        if (! headers_sent()) {
            http_response_code($code);
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Robots-Tag: noindex');
            header_remove('Location');
            header_remove('Content-Length');
            if ($code === 503) { header('Retry-After: 120'); }
        }
        $title = htmlspecialchars($title ?? 'Sorry, something went wrong');
        $text = $text ?? 'Please try again in a moment. If this keeps happening, tell the person who runs this site; the cause has been logged.';
        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<title>' . $title . '</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f3f5f6;color:#26323a;'
                . 'font:1rem/1.6 system-ui,sans-serif}main{max-width:34rem;margin:1rem;padding:2rem;background:#fff;border-radius:.75rem;'
                . 'box-shadow:0 1px 3px #0002}h1{margin:0 0 .5rem;font-size:1.4rem;line-height:1.3}a{color:#0b5d85}</style></head><body><main><h1>'
                . $title . '</h1><p>' . $text . '</p><div>' . ($link ?? '<a href="/">Go to the main page</a>') . '</div></main></body></html>';
    }

    /**
     * Records every distinct warning in a file. For development only: it finds places where PHP 8 behaves
     * differently from the PHP the application was written for.
     */
    private static function trace(string $path): void {
        $expected = '/^(Undefined (array key|variable|property|offset|index)|Trying to access array offset|Attempt to read property|[\\w:\\\\]+\\(\\): Passing null to parameter|Creation of dynamic property|ob_|Constant )/';
        set_error_handler(static function ($type, $message, $file, $line) use ($path, $expected) {
            static $seen = array();
            $key = "$file:$line:$message";
            if (isset($seen[$key]) || preg_match($expected, $message)) { return false; }
            $seen[$key] = true;
            if ((error_reporting() & $type) || ! (error_reporting() === 4437)) { // not silenced with @
                file_put_contents($path, str_replace(NF_APP_BASE . '/', '', $file) . ":$line\t$message\t" . ($_SERVER['REQUEST_URI'] ?? '') . "\n", FILE_APPEND);
            }
            return false;
        });
    }
}
