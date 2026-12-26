<?php
namespace Collective;

/**
 * Returns the titles of the ideas.
 *
 *     $rose = make('photo', ['title' => 'Rose']);
 *     (new Field('about', ['type' => 'idea']))->text($rose->id)  →  'Rose'
 */
return function (Field $field, mixed $value): string {
    return implode(', ', array_map(static fn ($idea) => $idea->kind === 'person' ? "@$idea->name" : $idea->headline(), Idea::many((array) $value)));
};
