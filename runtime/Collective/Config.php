<?php
/**
 * The settings of this installation: database, address, secrets, mail.
 *
 * They live in private/config.php, which the installer writes. It is a PHP file that returns an array,
 * so that a server that ignores .htaccess still cannot show its contents.
 */
final class Collective_Config {

    /** @var array|null  the settings, or null if they have not been read yet */
    private static $values = null;
    /** @var string  which version of the file has been read */
    private static $version = '';
    /** @var array  what counts for this request only */
    private static $overrides = array();

    /** Where the settings are stored. COLLECTIVE_CONFIG lets the tests use a separate installation. */
    public static function path(): string {
        $override = getenv('COLLECTIVE_CONFIG');
        if ($override) { return $override; }
        // Networks that were set up before there was a folder "private" keep their settings where they are
        $old = NF_APP_BASE . '/xn_private/collective-config.php';
        return is_file($old) ? $old : NF_APP_BASE . '/private/config.php';
    }

    /**
     * Returns the path of a file or folder that the program keeps for itself, where no browser can get it.
     *
     * The installer gives the folder a name that nobody can guess: a server that ignores .htaccess then
     * still does not show what is in it.
     */
    public static function privatePath(string $name): string {
        return dirname(self::path()) . '/' . (self::get('folder') ?: (self::installed() ? 'xn_volatile' : 'setup')) . '/' . $name;
    }

    /** Whether the installer has finished. */
    public static function installed(): bool {
        return (bool) self::get('installed');
    }

    /**
     * Returns a setting.
     *
     * @param string $name  its name; a dot reads from a nested array, e.g., mail.host
     * @param mixed $default  what to return if it is not set
     */
    public static function get(string $name, $default = null) {
        if (self::$values === null) { self::reload(); }
        $value = self::$values;
        foreach (explode('.', $name) as $key) {
            if (! is_array($value) || ! array_key_exists($key, $value)) { return $default; }
            $value = $value[$key];
        }
        return $value === null ? $default : $value;
    }

    public static function reload(): void {
        $path = self::path();
        $line = null;
        self::$version = self::version();
        self::$overrides = array();
        try { $values = is_file($path) ? include $path : array(); } catch (ParseError $e) { $values = null; $line = $e->getLine(); }
        self::$values = is_array($values) ? $values : array();
        if (! is_array($values)) {
            // Without its settings, a network would look as if there were none yet. What PHP says about the mistake may contain a password
            Collective_Errors::page(500, 'The settings of this website cannot be read', 'Is it your website? Then look at the file ' . basename(dirname($path)) . '/' . basename($path) . ': '
                . ($line ? "something is wrong in line $line, or just before it. Often a comma, a quotation mark or a bracket is missing." : 'it contains no settings.') . ' If you have a copy of it from before, put that one there again.');
            exit(1);
        }
    }

    /** Reads the settings again if somebody has changed them since: work in the background can go on for a while. */
    public static function refresh(): void {
        if (self::$values === null || self::version() === self::$version) { return; }
        $overrides = self::$overrides;
        if (function_exists('opcache_invalidate')) { @opcache_invalidate(self::path(), true); }
        self::reload();
        if ($overrides) { self::override($overrides); }
    }

    /** Returns by what one can tell whether the file is still the same. */
    private static function version(): string {
        clearstatcache(true, self::path());
        $facts = @stat(self::path());
        return $facts ? "{$facts['ino']} {$facts['mtime']} {$facts['size']}" : '';
    }

    /** Replaces the settings for this request only. */
    public static function override(array $values): void {
        if (self::$values === null) { self::reload(); }
        self::$values = array_replace_recursive(self::$values, $values);
        self::$overrides = array_replace_recursive(self::$overrides, $values);
    }

    /**
     * Saves settings, keeping those that are not mentioned.
     *
     * The file is written under a temporary name and then renamed, so that a request that arrives
     * meanwhile never reads half a file.
     */
    public static function save(array $changes): void {
        self::reload();
        $values = array_replace_recursive(self::$values, $changes);
        $path = self::path();
        $contents = "<?php\n// Written by the installer. Contains secrets: do not publish, commit or e-mail this file.\n"
                . 'return ' . var_export($values, true) . ";\n";
        $temporary = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($temporary, $contents) !== strlen($contents)) {
            @unlink($temporary);
            throw new Exception('Could not write ' . $path . '. Make the folder ' . dirname($path) . ' writable.');
        }
        @chmod($temporary, 0600);
        if (! @rename($temporary, $path)) {
            @unlink($temporary);
            throw new Exception('Could not replace ' . $path);
        }
        if (function_exists('opcache_invalidate')) { @opcache_invalidate($path, true); }
        self::$values = $values;
        self::$version = self::version();
    }

    /**
     * Returns a key derived from the installation's secret, so that each purpose has its own key.
     *
     * @return string  32 bytes
     */
    public static function key(string $purpose): string {
        $secret = self::get('secret');
        if (! is_string($secret) || strlen($secret) < 32) { throw new Exception('The installation has no secret; run install.php'); }
        return hash_hmac('sha256', $purpose, $secret, true);
    }
}
