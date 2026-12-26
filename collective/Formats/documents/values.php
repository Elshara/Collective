<?php
namespace Collective;

/**
 * Finds the values for the fields of a kind among the facts at the top of a text, by the names and titles of the fields and
 * by usual words for them.
 *
 *     $values = Formats::get('documents')->part('values');
 *     $values('event', ['title' => 'E', 'time' => '2027-01-15', 'seats' => 3, 'nonsense' => 1])  →  ['time' => '2027-01-15', 'seats' => 3]
 *     $values('event', ['start' => '2027-01-15 10:00', 'end' => '2027-01-15 12:00', 'location' => 'Rome'])  →  ['time' => ['from' => '2027-01-15 10:00', 'to' => '2027-01-15 12:00'], 'spot' => ['address' => 'Rome']]
 */
return static function (string $kind, array $facts): array {
    static $known = [];
    $fields = Field::asked($kind);
    $words = $known[$kind] ??= Formats::get('table')->words($kind);
    $values = [];
    foreach ($facts as $name => $value) {
        $name = (string) $name;
        [$field, $part] = explode('.', isset($fields[$name]) ? $name : ($words[strtr($name, '_-', '  ')] ?? $words[$name] ?? ''), 2) + ['', ''];
        if (! isset($fields[$field]) || in_array($field, ['title', 'text', 'summary', 'tags', 'audience', 'place', 'language', 'cover', 'name'], true) || $value === null || $value === '' || $value === []) { continue; }
        if ($part === '') { $values[$field] = $value; }
        elseif (! isset($values[$field]) || is_array($values[$field])) { $values[$field][$part] = $value; }
    }
    return $values;
};
