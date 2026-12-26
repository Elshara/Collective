<?php
namespace Collective;

/**
 * Tells whether the last letter of an English verb is written twice before "ing" and "ed": tagging, planned, beginning.
 *
 *     array_map([Name::class, 'doubles'], ['tag', 'plan', 'begin', 'share', 'edit', 'show', 'mix', 'visit', 'unpin'])  →  [true, true, true, false, false, false, false, false, true]
 */
return function (string $verb): bool {
    return (bool) preg_match('/^(?:[^aeiou]*|qu)[aeiou][^aeiouwxy]$|^(?:un|re)[^aeiou]+[aeiou][^aeiouwxy]$/', $verb) || in_array($verb, ['begin', 'forget', 'submit', 'admit', 'permit', 'commit', 'omit', 'refer', 'prefer', 'transfer', 'occur', 'equip'], true);
};
