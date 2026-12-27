<?php
namespace Collective;

/**
 * The fields of the idea.
 *
 *     isset(Action::fields(Actions::get('edit'), [make('event')])['time'])  →  true
 *     $asks = static fn ($title) => Action::fields(Actions::get('edit'), [make('post', ['title' => $title, 'text' => '', 'state' => 'draft'], ada())])['text']->isNeeded;
 *     [$asks(''), $asks('Tea')]  →  [true, null]
 */
return function (array $ideas, array $values): array {
    if (! $ideas) { return []; }
    $fields = Field::askedIn($ideas[0]->kind, Idea::get($ideas[0]->place));
    if ($ideas[0]->state !== 'draft') { return $fields; }
    // A draft can be left unfinished; what is needed is asked for before others see it, see Actions/release/fits.php
    $isMet = static fn (Field $field) => (bool) array_filter((array) $field->needs, static fn ($other) => ! in_array($ideas[0]->$other, [null, '', []], true));
    return array_map(static fn ($field) => ! $field->required && ! $field->needs ? $field : new Field($field->name, ['required' => false, 'needs' => null] + ($isMet($field) ? [] : ['isNeeded' => true, 'instead' => $field->needs]) + $field->facts), $fields);
};
