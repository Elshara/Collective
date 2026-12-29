<?php
namespace Collective;

/**
 * Returns where something is: the name of its place, or that it is on the page of whoever has made it.
 *
 *     $album = make('album', ['title' => 'Slugs']); $field = new Field('place', ['type' => 'place']);
 *     [$field->text($album->id), $field->text(0)]  →  ['Slugs', 'My page']
 */
return fn (Field $field, mixed $value): string => $value ? (string) Idea::get((int) $value)?->headline(80) : t('My page');
