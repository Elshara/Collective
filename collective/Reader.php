<?php
namespace Collective;

/**
 * Finds functions and words by the names of their files, and reads each file when it is first used.
 */
final class Reader {

    /** Folders with functions and words: the program itself, then each extension that is switched on */
    private static array $places = [ROOT];
    private static array $functions = [];
    private static array $lists = [];

    /** Adds the folder of an extension. Its files add to those of the program, or take their place. */
    public static function add(string $folder): void {
        self::$places[] = rtrim($folder, '/');
        self::$functions = self::$lists = [];
    }

    /** Returns the function in the file $folder/$name.php, or null. */
    public static function find(string $folder, string $name): ?\Closure {
        $key = "$folder/$name";
        if (array_key_exists($key, self::$functions)) { return self::$functions[$key]; }
        $function = null;
        foreach (self::$places as $place) {
            if (! preg_match('@^[\w/]+$@D', $key) || ! is_file($file = "$place/$key.php")) { continue; }
            $next = require $file;
            if (! $next instanceof \Closure) { throw new \LogicException("$file does not return a function"); }
            if ($function && ((new \ReflectionFunction($next))->getParameters()[0]->name ?? '') === 'original') {
                $next = static fn (...$arguments) => $next($function, ...$arguments);
            }
            $function = $next;
        }
        return self::$functions[$key] = $function;
    }

    /** Returns the facts in the file $folder/$name.php or $folder/$name/about.php, or null. */
    public static function facts(string $folder, string $name): ?array {
        $facts = null;
        foreach (preg_match('/^\w+$/D', $name) ? self::$places : [] as $place) {
            foreach (["$place/$folder/$name.php", "$place/$folder/$name/about.php"] as $file) {
                if (is_file($file)) { $facts = (require $file) + ($facts ?? []); }
            }
        }
        return $facts;
    }

    /** Returns the names of all functions or words in a folder. */
    public static function names(string $folder): array {
        if (isset(self::$lists[$folder])) { return self::$lists[$folder]; }
        $names = [];
        foreach (self::$places as $place) {
            foreach (glob("$place/$folder/*") ?: [] as $file) {
                $name = basename($file, '.php');
                if (is_dir($file) ? is_file("$file/about.php") : substr($file, -4) === '.php') { $names[$name] = $name; }
            }
        }
        ksort($names);
        return self::$lists[$folder] = array_values($names);
    }
}
