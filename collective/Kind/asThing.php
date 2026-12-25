<?php
namespace Collective;

/**
 * Returns what a kind of content says about itself, as values for the form in which it can be changed.
 *
 *     $values = Kind::asThing('photo');
 *     [$values['title'], $values['plural'], in_array('text', array_column($values['fields'], 'name'), true)]  →  ['Photo', 'Photos', true]
 *     Kind::asThing('nonsense')  →  throws
 */
return function (string $name): array {
    $kind = Kinds::find($name) ?? throw new Problem(t('There is no such kind of content.'), '', 404);
    $fields = [];
    foreach (Field::asked($name) as $field) { $fields[] = ['name' => $field->name, 'title' => (string) $field->title, 'type' => $field->type()->name] + array_intersect_key($field->facts, array_flip(['help', 'required', 'group', 'when', 'show', 'filter', 'options', 'most', 'least', 'unit', 'default', 'kinds'])); }
    return ['title' => (string) $kind->title, 'plural' => (string) $kind->plural, 'text' => (string) $kind->about, 'icon' => (string) $kind->icon, 'fields' => $fields, 'display' => (string) $kind->display, 'sort' => (string) $kind->sort, 'replies' => (bool) $kind->replies, 'schema' => (string) $kind->schema];
};
