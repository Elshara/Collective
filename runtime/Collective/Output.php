<?php
/**
 * Improves pages just before they are sent, and lets parts of pages be cached together with their effects
 * on the rest of the page.
 */
final class Collective_Output {

    /** Whether the pages come from collective/, whose addresses are short already. */
    private static bool $isNew = false;

    /** Collects the output of the whole request, so that an error page can take its place at any time. */
    public static function start(bool $isNew = false): void {
        self::$isNew = $isNew;
        ob_start(array(__CLASS__, 'finish'));
    }

    /** Called by PHP with the complete output. */
    public static function finish(string $output, int $phase = PHP_OUTPUT_HANDLER_FINAL): string {
        if ($phase & PHP_OUTPUT_HANDLER_CLEAN) { return ''; }
        // Feeds and JSON are not valid with blank lines in front, which source files tend to produce
        $output = ltrim($output);
        if ($output === '') {
            if (http_response_code() !== 200 || headers_sent()) { return ''; }
            if (Collective_Errors::hasLogged()) { return Collective_Errors::html(500); }
            http_response_code(204); // not a page, so no search engine should list it as an empty one
            return '';
        }
        $output = self::useOneOrigin($output);
        if (self::$isNew) { return self::linkToFinishedCopies($output); }
        try {
            $output = Collective_Routes::shortenLinks($output);
        } catch (Throwable $e) {
            // The long addresses work as well
            error_log('Could not shorten the addresses of a page: ' . $e->getMessage());
        }
        return self::linkToFinishedCopies($output);
    }

    /** Members' texts may contain addresses from before the network got its certificate. */
    private static function useOneOrigin(string $output): string {
        if (! Collective_Request::isSecure()) { return $output; }
        $host = Collective_Request::host();
        return preg_replace('@http(:|%3A)(\\\\?/\\\\?/|%2F%2F)' . preg_quote($host, '@') . '(?=[\\\\/"\'\s<%?#]|$)@i', 'https$1$2' . $host, $output) ?? $output;
    }

    /**
     * Replaces addresses such as /files/.../photo.jpg?width=100 by that of the finished copy, if there is
     * one. The web server sends it without starting PHP.
     */
    private static function linkToFinishedCopies(string $output): string {
        if (strpos($output, '/files/') === false) { return $output; }
        return preg_replace_callback('@(/files/([\w-]{2})/(\2[\w-]{18,62})/)([\w.-]+)\?([^"\'\s<>\\\\)]+)@', static function ($match) {
            parse_str(html_entity_decode($match[5], ENT_QUOTES, 'UTF-8'), $query);
            $request = Collective_Images::parse($query);
            if (! $request) { return $match[0]; }
            $copy = Collective_Images::copyPath(Collective_Files::path($match[3], $match[4]), $request);
            return is_file($copy) ? $match[1] . basename($copy) : $match[0];
        }, $output) ?? $output;
    }

    // Answers of actions ---------------------------------------------------------------------------

    /** How many capture() calls are running. */
    private static $captures = 0;

    /**
     * Sends the complete answer to a request, and ends the request: nothing may follow.
     * Within capture(), the answer goes there instead.
     */
    public static function answer(string $text): void {
        if (self::$captures) { throw new Collective_Answer($text); }
        echo $text;
        exit;
    }

    /** Runs an action, and returns what it would send to the browser. */
    public static function capture(callable $action): string {
        $level = ob_get_level();
        ob_start();
        self::$captures++;
        $text = null;
        try {
            $action();
        } catch (Collective_Answer $e) {
            $text = $e->getMessage();
        } finally {
            self::$captures--;
            $output = '';
            while (ob_get_level() > $level) { $output = ob_get_clean() . $output; }
        }
        return $text ?? $output;
    }

    // Recording ------------------------------------------------------------------------------------

    /** One list of calls for each part of the page that is being cached. */
    private static $recordings = array();

    /** Starts to note calls of record(). */
    public static function startRecording(): void {
        self::$recordings[] = array();
    }

    /** Returns the noted calls, to be repeated when the output is taken from the cache. */
    public static function stopRecording(): array {
        return array_pop(self::$recordings) ?? array();
    }

    /**
     * Notes a call that has an effect elsewhere on the page, e.g., a script that has to be loaded.
     *
     * @param callable-string|array $callback  the function, by name
     */
    public static function record($callback, array $arguments): void {
        foreach (array_keys(self::$recordings) as $i) { self::$recordings[$i][] = array($callback, $arguments); }
    }
}
