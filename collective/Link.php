<?php
namespace Collective;

/**
 * Connections between ideas: Ada follows Ben, Ben likes a photo, the photo is in an album. A link leads from a source to
 * a target. It has a relation, and sometimes a value: which reaction, which role, which answer.
 */
final class Link extends Folder {

    /** What has been read already: "source>target" => [relation => value] */
    private static array $known = [];

    /** While an action runs whose changes can be taken back: what was there before, as [source, relation, target, row or null] */
    public static ?array $noted = null;

    /** Returns all links from one idea to another if they have been read already, or null. With $links, remembers them. */
    public static function known(int $source, int $target, ?array $links = null): ?array {
        if ($links !== null) { self::$known["$source>$target"] = $links; }
        return self::$known["$source>$target"] ?? null;
    }

    /** Notes a link that has been read or changed, if the links between these two are known; without a value it is gone. */
    public static function learn(int $source, string $relation, int $target, ?string $value): void {
        if (! isset(self::$known["$source>$target"])) { return; }
        if ($value === null) { unset(self::$known["$source>$target"][$relation]); } else { self::$known["$source>$target"][$relation] = $value; }
    }

    /** Notes what is there before it changes, if somebody wants to know. */
    public static function note(int $source, string $relation, int $target): void {
        if (self::$noted !== null) { self::$noted[] = [$source, $relation, $target, Db::row('SELECT value, number, data FROM {link} WHERE source = ? AND relation = ? AND target = ?', [$source, $relation, $target]) ?: null]; }
    }

    /** Forgets everything, when much has changed at once. */
    public static function forget(): void {
        self::$known = [];
    }
}
