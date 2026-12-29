<?php
namespace Collective;

/**
 * Returns what can decide on which ideas of some formats a button stands: the fields that all of these formats have, name => Field.
 *
 *     $has = static fn (array $kinds) => array_keys(Button::among($kinds));
 *     [in_array('seats', $has(['event']), true), in_array('seats', $has(['event', 'post']), true), in_array('tags', $has(['event', 'post']), true)]  →  [true, false, true]
 *     $has([])  →  []
 */
return function (array $kinds): array {
    $kinds = array_filter($kinds, Kinds::exists(...)); // it can stand in the menu as well
    $all = array_map(static fn ($kind) => array_filter(Field::asked($kind), static fn ($field) => ! $field->decides && ! $field->inner && ! in_array($field->type()->name, ['file', 'files', 'image', 'video', 'audio', 'structure', 'conditions'], true)), array_values($kinds));
    return $all ? array_intersect_key(...$all) : [];
};
