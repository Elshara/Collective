<?php
/**
 * The files of the program itself. Have all of them arrived? Is one still from the version before, or left over from it?
 *
 * A package has a list of its files with their check sums. The command sha256sum understands it as well:
 *
 *   sha256sum --check --quiet collective/files.txt
 *
 * Whoever takes the program from its source code has no such list. Then nothing is checked, and nothing is removed.
 */
final class Collective_Package {

    /** Where the list is. The network keeps a copy of it, to know later what came with the version before. */
    const FILES = 'collective/files.txt';

    /** Folders that belong to the program alone. */
    const FOLDERS = array('collective', 'runtime');

    /** Returns the files of a list: name => check sum. Names that lead out of the program are not taken. */
    public static function files(?string $path = null): array {
        $text = (string) @file_get_contents($path ?? NF_APP_BASE . '/' . self::FILES);
        preg_match_all('~^([0-9a-f]{64})  ((?:[\w@+-][\w.@+-]*/)*[\w@+-][\w.@+-]*)\r?$~m', $text, $match);
        return array_combine($match[2], $match[1]);
    }

    /** Whether the network can do without a file: people delete what is only there to be read. */
    private static function isNeeded(string $name): bool {
        return ! preg_match('~^docs/|\.(?:md|txt)$~', $name);
    }

    /**
     * Returns the files that the program needs and that are not there. Before the program runs, this is asked by install.php,
     * so nothing else of the program is used here.
     */
    public static function missing(string $root = NF_APP_BASE): array {
        $needed = array('runtime/bootstrap.php' => 1, 'collective/start.php' => 1) + self::files("$root/" . self::FILES);
        $missing = array();
        foreach ($needed as $name => $sum) { if (self::isNeeded($name) && ! @filesize("$root/$name")) { $missing[] = $name; } }
        // A package has an addition to its version. Without the list, nobody knows what else is missing
        if (count($needed) === 2 && preg_match("/COLLECTIVE_VERSION', '[^']*\\+/", (string) @file_get_contents("$root/runtime/bootstrap.php"))) { $missing[] = self::FILES; }
        return $missing;
    }

    /** Whether a file of the program is not as it was published, for instance because its upload was interrupted. */
    public static function isDamaged(string $path): bool {
        $sum = self::files()[self::name($path)] ?? null;
        return $sum !== null && @hash_file('sha256', $path) !== $sum;
    }

    /** Returns the name that a file has in the list. */
    public static function name(string $path): string {
        return strtr(substr($path, strlen(NF_APP_BASE) + 1), '\\', '/');
    }

    /** Returns the path of the copy of the list that the network keeps. */
    public static function kept(): string {
        return Collective_Config::privatePath('files.txt');
    }

    /** Keeps the list for the next version. */
    public static function keep(): void {
        if (is_file(NF_APP_BASE . '/' . self::FILES)) { @copy(NF_APP_BASE . '/' . self::FILES, self::kept()); } else { @unlink(self::kept()); }
    }

    /**
     * Returns the files that have not arrived yet while somebody is uploading a new version: those that are missing, those
     * that are still from the version before, and those that are being written at this moment. What the owner has changed is
     * not among them.
     *
     * @param array $new  the files of the new version
     * @param array $old  those of the version before
     */
    public static function waiting(array $new, array $old, string $root = NF_APP_BASE): array {
        $waiting = array();
        foreach ($new as $name => $sum) {
            $path = "$root/$name";
            if (! self::isNeeded($name)) { continue; }
            if (! is_file($path)) { $waiting[] = $name; continue; }
            if (($old[$name] ?? '') === $sum) { continue; } // the same in both versions
            $is = hash_file('sha256', $path);
            if ($is !== $sum && ($is === ($old[$name] ?? '') || filemtime($path) > time() - 60)) { $waiting[] = $name; }
        }
        return $waiting;
    }

    /** Whether the files are being replaced at this moment: the list is from another version than the one that runs. */
    public static function isArriving(): bool {
        $file = @fopen(NF_APP_BASE . '/' . self::FILES, 'r');
        if (! $file) { return false; }
        $line = (string) fgets($file, 100);
        fclose($file);
        return preg_match('/^# Collective (\S+)/', $line, $match) && $match[1] !== COLLECTIVE_VERSION;
    }

    /**
     * Removes what came with the version before and is not part of the new one. Otherwise, a word whose file is left over
     * would go on living. Files that somebody has changed stay. Returns the names of those that are gone.
     */
    public static function tidy(array $new, array $old, string $root = NF_APP_BASE): array {
        $gone = array();
        foreach (array_diff_key($old, $new) as $name => $sum) {
            $path = "$root/$name";
            if (! in_array(strtok($name, '/'), self::FOLDERS, true) || is_link($path) || ! is_file($path) || hash_file('sha256', $path) !== $sum || ! @unlink($path)) { continue; }
            $gone[] = $name;
            for ($folder = dirname($name); strpos($folder, '/') && @rmdir("$root/$folder"); $folder = dirname($folder)) { }
        }
        return $gone;
    }

    /** Compares what is there with the list. Returns the names of files by 'missing', 'changed' and 'extra'. */
    public static function compare(array $files, string $root = NF_APP_BASE): array {
        $found = array('missing' => array(), 'changed' => array(), 'extra' => array());
        foreach ($files as $name => $sum) {
            if (! is_file("$root/$name")) { if (self::isNeeded($name)) { $found['missing'][] = $name; } } elseif (hash_file('sha256', "$root/$name") !== $sum) { $found['changed'][] = $name; }
        }
        foreach (is_file("$root/lib/index.php") ? array() : self::FOLDERS as $folder) { // the edition of 2008 has more files
            if (! is_dir("$root/$folder")) { continue; }
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$folder", FilesystemIterator::SKIP_DOTS)) as $path) {
                $name = strtr(substr((string) $path, strlen($root) + 1), '\\', '/');
                if (! isset($files[$name]) && $name !== self::FILES) { $found['extra'][] = $name; }
            }
        }
        sort($found['extra']);
        return $found;
    }
}
