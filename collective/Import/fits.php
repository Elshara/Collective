<?php
namespace Collective;

/**
 * Chooses what becomes of a kind of records, given the kinds that somebody may import; '' if they are better left out.
 *
 *     $kinds = Import::kinds(ada());
 *     [Import::fits('photo', $kinds), Import::fits('job', $kinds), Import::fits('letter', $kinds), Import::fits('answer', $kinds), Import::fits('person', $kinds)]  →  ['photo', 'article', '', '', '']
 */
return static function (string $found, array $kinds): string {
    if (isset($kinds[$found])) { return $found; }
    if (in_array($found, ['repeat', 'answer', 'letter', 'person', 'space', 'comment'], true)) { return ''; }
    foreach (['article', 'post'] as $kind) { if (isset($kinds[$kind])) { return $kind; } }
    return '';
};
