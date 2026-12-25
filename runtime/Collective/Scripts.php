<?php
/**
 * Delivers the program's JavaScript modules.
 *
 * A page names the modules it needs, e.g., xg.shared.util. They are sent in one file together with the
 * modules that they need themselves. The browser also says which modules it has already.
 */
final class Collective_Scripts {

    /** Module names and folders. The folders that the browser proposes are ignored. */
    const FOLDERS = array('xg.custom.shared' => null, 'xg.shared' => '/xn_resources/widgets/shared/js', 'xg' => '/xn_resources/widgets/$1/js');

    const MOST_MODULES = 300;

    /** Answers the request if it is for a script. */
    public static function serve(string $path): bool {
        if ($path !== '/xn/loader') { return false; }
        $wanted = isset($_GET['r']) && is_string($_GET['r']) ? self::parse($_GET['r'], false) : array();
        $present = isset($_GET['h']) && is_string($_GET['h']) ? self::parse($_GET['h'], true) : array();
        header('Content-Type: text/javascript; charset=utf-8');
        header('Cache-Control: public, max-age=31536000, immutable'); // the address contains the version
        header('X-Robots-Tag: noindex');
        echo self::bundle($wanted, $present);
        return true;
    }

    /** Returns a text that changes when one of the modules changes, so that browsers may keep them until then. */
    public static function version(): string {
        $version = XN_Cache::get('scripts-version', 600);
        if (! is_string($version)) {
            $newest = 0;
            foreach (glob(NF_APP_BASE . '/xn_resources/widgets/*/js', GLOB_ONLYDIR) ?: array() as $folder) {
                $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));
                foreach ($files as $file) { $newest = max($newest, $file->getMTime()); }
            }
            $version = base_convert((string) $newest, 10, 36);
            XN_Cache::put('scripts-version', $version);
        }
        return $version;
    }

    /** Returns the code of the modules and of those that they need, each after the ones it depends on. */
    public static function bundle(array $wanted, array $present = array()): string {
        $done = array_fill_keys($present, true);
        $code = '';
        foreach (array_slice($wanted, 0, self::MOST_MODULES) as $module) { self::add($module, $done, $code); }
        return $code;
    }

    private static function add(string $module, array &$done, string &$code): void {
        if (isset($done[$module])) { return; }
        $done[$module] = true;
        $source = self::source($module);
        if ($source === null) { return; }
        if (preg_match_all('/dojo\.require\(\s*["\']([\w$.]+)["\']\s*\)/', $source, $matches)) {
            foreach ($matches[1] as $needed) { self::add($needed, $done, $code); }
        }
        $code .= 'if(!dojo.hostenv.findModule("' . $module . '",false)){' . $source . "\n}\n";
    }

    /** Returns the code of a module, or null if there is none. */
    private static function source(string $module): ?string {
        if (! preg_match('/^xg\.([a-z]\w*)(\.\w+)+$/i', $module, $match)) { return null; }
        if (strncmp($module, 'xg.custom.shared.', 17) === 0) {
            return preg_match('/^xg\.custom\.shared\.messagecatalogs\.(\w+)$/', $module, $match) ? XG_LanguageHelper::customJavaScriptCatalog($match[1]) : null;
        }
        $folder = $match[1] === 'shared' ? self::FOLDERS['xg.shared'] : str_replace('$1', $match[1], self::FOLDERS['xg']);
        $file = NF_APP_BASE . $folder . '/' . str_replace('.', '/', substr($module, strlen($match[1]) + 4)) . '.js';
        return is_file($file) ? preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($file)) : null;
    }

    /**
     * Reads the short form in which the browser sends module names: a.b(c,d{e}f) stands for a.b.c, a.b.d, a.b.d.e and a.b.f.
     *
     * @param bool $mayBeCut  whether the text may end anywhere, as the browser limits its length
     */
    public static function parse(string $text, bool $mayBeCut): array {
        $modules = array();
        $length = strlen($text);
        $position = 0;
        $prefixes = array(''); // of the lists that are open
        $current = '';
        while ($position < $length) {
            $nameLength = strspn($text, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789_$', $position);
            if ($nameLength) {
                $current .= substr($text, $position, $nameLength);
                $position += $nameLength;
                if ($position >= $length) {
                    if (! $mayBeCut || count($prefixes) === 1) { $modules[] = $current; }
                    break;
                }
            }
            $character = $text[$position++];
            if ($character === '.') { $current .= '.'; continue; }
            if ($character === '{' || $character === '(') {
                if ($character === '{') { $modules[] = $current; }
                $current .= '.';
                if ($current === '.') { $current = ''; } // the outermost list
                $prefixes[] = $current;
                if (count($prefixes) > 20) { break; }
                continue;
            }
            if ($nameLength) { $modules[] = $current; }
            if ($character === ')' || $character === '}') { if (count($prefixes) > 1) { array_pop($prefixes); } } elseif ($character !== ',') { break; }
            // After a list, the next name belongs to the list around it
            $current = end($prefixes);
        }
        return array_slice(array_values(array_unique(array_filter($modules, 'strlen'))), 0, self::MOST_MODULES * 3);
    }
}
