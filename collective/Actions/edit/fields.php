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
    $fields = Field::of($ideas[0], $values);
    if ($ideas[0]->state !== 'draft') { return $fields; }
    return Field::leftOpen($fields, array_combine($names = array_keys($fields), array_map(static fn ($name) => $ideas[0]->$name, $names)));
};
