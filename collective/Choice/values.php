<?php
namespace Collective;

/**
 * Returns what a person has chosen on one page of the settings.
 *
 *     ada()->reading = ['tone' => 'dark'];
 *     Choice::values(ada(), 'reading')['tone']  →  'dark'
 */
return function (Person $person, string $page): array {
    $values = [];
    foreach (Choice::fields($page) as $name => $field) { $values[$name] = $field->in ? ($person->{$field->in}[$name] ?? $field->default) : ($person->$name ?? $field->default); }
    return $values;
};
