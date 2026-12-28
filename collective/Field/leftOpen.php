<?php
namespace Collective;

/**
 * Returns the questions of a draft, which can be left unfinished: what others need to see is marked as needed, and asked for before
 * they see it, see Actions/release/fits.php. $has is what has been answered so far.
 *
 *     $asks = static fn (array $has) => Field::leftOpen(Field::asked('post'), $has)['text']->isNeeded;
 *     [$asks([]), $asks(['title' => 'Tea'])]  →  [true, null]
 *     $time = Field::leftOpen(Field::asked('event'), [])['time'];
 *     [$time->required, $time->isNeeded]  →  [false, true]
 */
return function (array $fields, array $has): array {
    $isMet = static fn (Field $field) => (bool) array_filter((array) $field->needs, static fn ($other) => ! in_array($has[$other] ?? null, [null, '', []], true));
    return array_map(static fn ($field) => ! $field->required && ! $field->needs ? $field : new Field($field->name, ['required' => false, 'needs' => null] + ($isMet($field) ? [] : ['isNeeded' => true, 'instead' => $field->needs]) + $field->facts), $fields);
};
