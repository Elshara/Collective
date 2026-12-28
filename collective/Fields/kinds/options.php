<?php
namespace Collective;

/**
 * Returns the kinds of ideas that people can post, unless the question says itself what there is to choose from.
 *
 *     (new Field('offers', ['type' => 'kinds']))->options()['photo']  →  'Photos'
 *     (new Field('offers', ['type' => 'kinds', 'options' => ['person' => 'People']]))->options()  →  ['person' => 'People']
 */
return function (Field $field): array {
    return isset($field->facts['options']) ? (Fields::get('choice')->part('options'))($field) : array_map(static fn ($kind) => $kind->called('Many'), Kind::used());
};
