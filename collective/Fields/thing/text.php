<?php
namespace Collective;

/**
 * Returns the titles of the things.
 *
 *     $rose = make('photo', ['title' => 'Rose']);
 *     (new Field('about', ['type' => 'thing']))->text($rose->id)  →  'Rose'
 */
return function (Field $field, mixed $value): string {
    return implode(', ', array_map(static fn ($thing) => $thing->kind === 'person' ? "@$thing->name" : $thing->headline(), Thing::many((array) $value)));
};
