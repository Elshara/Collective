<?php
namespace Collective;

/**
 * Returns the format with a name or an ending, for a purpose: "feed", "idea" or "export".
 *
 *     Format::of('atom', 'feed')->name  →  'atom'
 *     [Format::of('json', 'feed')->name, Format::of('json', 'idea')->name]  →  ['json_feed', 'json']
 *     Format::of('exe', 'idea')  →  null
 */
return function (string $name, string $for): ?Word {
    $found = array_filter(Formats::all(), static fn ($word) => in_array($for, (array) $word->for, true) && ($word->ending === $name || $word->name === $name));
    return $found[$name] ?? (reset($found) ?: null);
};
