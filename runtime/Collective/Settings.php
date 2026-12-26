<?php
/**
 * Settings that are kept in the database because they change while the network is running.
 *
 * All of them are read with one query and remembered for the rest of the request.
 */
final class Collective_Settings {

    /** @var array|null */
    private static $values = null;

    /** Whether this is a network of the edition of 2008, which lives in lib/ and widgets/. */
    public static function isClassic(): bool {
        return self::get('edition') !== 'new' && Collective_Config::installed() && is_file(NF_APP_BASE . '/lib/index.php');
    }

    public static function get(string $name, $default = null) {
        self::load();
        return self::$values[$name] ?? $default;
    }

    /** Returns the settings whose names start with the given text, without that text. */
    public static function startingWith(string $prefix): array {
        self::load();
        $found = array();
        foreach (self::$values as $name => $value) {
            if (strncmp($name, $prefix, strlen($prefix)) === 0) { $found[substr($name, strlen($prefix))] = $value; }
        }
        return $found;
    }

    /** Saves a setting; null deletes it. */
    public static function set(string $name, $value): void {
        self::load();
        if ($value === null) {
            Collective_Db::exec('DELETE FROM {setting} WHERE name = ?', array($name));
            unset(self::$values[$name]);
            return;
        }
        Collective_Db::upsert('setting', array('name' => $name, 'value' => (string) $value), array('name'));
        self::$values[$name] = (string) $value;
    }

    /** Returns a long text, such as a style sheet, which is read from the database only when it is needed. */
    public static function text(string $name): ?string {
        if (! Collective_Config::get('db')) { return null; }
        $value = self::read(static fn () => Collective_Db::value('SELECT value FROM {setting} WHERE name = ?', array('text.' . $name)));
        return $value === null || $value === false ? null : (string) $value;
    }

    /** Saves a long text; null deletes it. */
    public static function setText(string $name, ?string $value): void {
        if ($value === null) { Collective_Db::exec('DELETE FROM {setting} WHERE name = ?', array('text.' . $name)); return; }
        Collective_Db::upsert('setting', array('name' => 'text.' . $name, 'value' => $value), array('name'));
    }

    public static function forget(): void {
        self::$values = null;
    }

    private static function load(): void {
        if (self::$values !== null) { return; }
        if (! Collective_Config::get('db')) { self::$values = array(); return; } // there is no network yet
        self::$values = self::read(static fn () => Collective_Db::pairs("SELECT name, value FROM {setting} WHERE name NOT LIKE 'text.%'")) ?? array();
    }

    /** Reads from the table, which may not be there yet if somebody has begun to set up the network and was interrupted. */
    private static function read(callable $query) {
        try { return $query(); }
        catch (PDOException $problem) {
            if (Collective_Config::installed()) { throw $problem; }
            return null;
        }
    }
}
