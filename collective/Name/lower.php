<?php
namespace Collective;

/**
 * Writes a name as in the middle of a sentence. Abbreviations stay as they are, and so do German nouns.
 *
 *     [Name::lower('Photo'), Name::lower('FAQ'), Name::lower('E-mail'), Name::lower('Foto', true, 'de'), Name::lower('Teilen', false, 'de')]  →  ['photo', 'FAQ', 'e-mail', 'Foto', 'teilen']
 */
return function (string $name, bool $isNoun = true, ?string $language = null): string {
    if ($isNoun && in_array(strtok($language ?? Text::language(), '-'), ['de', 'lb'], true)) { return $name; }
    return preg_match('/^\p{Lu}[\p{Lu}\d]/u', $name) ? $name : mb_strtolower(mb_substr($name, 0, 1)) . mb_substr($name, 1);
};
