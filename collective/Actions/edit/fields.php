<?php
namespace Collective;

/**
 * The fields of the idea.
 *
 *     isset(Action::fields(Actions::get('edit'), [make('event')])['time'])  →  true
 */
return function (array $ideas, array $values): array {
    if (! $ideas) { return []; }
    $fields = Field::askedIn($ideas[0]->kind, Idea::get($ideas[0]->place));
    // A draft can be left unfinished; what is needed is asked for before others see it, see Actions/release/fits.php
    return $ideas[0]->state !== 'draft' ? $fields : array_map(static fn ($field) => $field->required || $field->needs ? new Field($field->name, ['required' => false, 'needs' => null, 'isNeeded' => true, 'instead' => $field->needs] + $field->facts) : $field, $fields);
};
