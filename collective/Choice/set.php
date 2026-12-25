<?php
namespace Collective;

/**
 * Notes what a person has chosen. What is as usual is not kept.
 *
 *     Choice::set(ada(), 'reading', ['tone' => 'dark', 'scale' => '1']);
 *     ada()->reading  →  ['tone' => 'dark']
 */
return function (Person $person, string $page, array $values): void {
    foreach (Choice::fields($page) as $name => $field) {
        if (! array_key_exists($name, $values)) { continue; }
        $value = $values[$name];
        if ($value === false || $value === '' || ! isset(Thing::COLUMNS[$name]) && $value === $field->default) { $value = null; }
        if (! $field->in) { $person->$name = $value; continue; }
        $group = (array) $person->{$field->in};
        if ($value === null) { unset($group[$name]); } else { $group[$name] = $value; }
        $person->{$field->in} = $group;
    }
};
