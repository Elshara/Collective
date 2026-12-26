<?php
namespace Collective;

/**
 * Returns a text for places where nobody can fill anything in: mails, feeds, search engines. Open blanks become lines.
 *
 *     Sentence::plain('<p>My {{flower: rose | tulip}} is ___ on {{date}}</p>')  →  '<p>My ___ is ___ on {{date}}</p>'
 */
return function (string $text): string {
    if (! str_contains($text, '{{')) { return $text; }
    return implode('', array_map(static fn ($part) => is_string($part) ? $part : ($part['isFilled'] ? '<data class="filled" value="' . htmlspecialchars($part['written'] . ($part['value'] === null ? '' : ' = ' . $part['value'])) . "\">$part[html]</data>" : '___'), Sentence::parts($text)));
};
