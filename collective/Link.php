<?php
namespace Collective;

/**
 * Connections between things: Ada follows Ben, Ben likes a photo, the photo is in an album. A link leads from a source to
 * a target. It has a relation, and sometimes a value: which reaction, which role, which answer.
 */
final class Link extends Folder {

    /** What has been read already: "source>target" => [relation => value] */
    private static array $known = [];

    /** Returns all links from one thing to another if they have been read already, or null. With $links, remembers them. */
    public static function known(int $source, int $target, ?array $links = null): ?array {
        if ($links !== null) { self::$known["$source>$target"] = $links; }
        return self::$known["$source>$target"] ?? null;
    }

    /** Notes a link that has been read or changed, if the links between these two are known; without a value it is gone. */
    public static function learn(int $source, string $relation, int $target, ?string $value): void {
        if (! isset(self::$known["$source>$target"])) { return; }
        if ($value === null) { unset(self::$known["$source>$target"][$relation]); } else { self::$known["$source>$target"][$relation] = $value; }
    }

    /** Forgets everything, when much has changed at once. */
    public static function forget(): void {
        self::$known = [];
    }
}
