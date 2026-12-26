<?php
namespace Collective;

/**
 * Returns the values behind the fields of an idea, so that a person can change them in a text file and a program can read
 * them again. Files, long texts, and what every idea has (such as its title) are not among them, and neither is what is
 * as usual.
 *
 *     $event = make('event', ['title' => 'E', 'time' => ['from' => 1800000000, 'to' => 1800003600], 'where' => 'spot', 'spot' => ['address' => 'Rome'], 'seats' => 3], ada());
 *     Format::values($event)  →  ['time' => '2027-01-15T08:00:00Z – 2027-01-15T09:00:00Z', 'where' => 'spot', 'spot' => 'Rome', 'seats' => 3]
 *     Format::values(make('product', ['title' => 'P', 'price' => ['amount' => '5.50', 'currency' => 'EUR'], 'deal' => 'sell'], ada()))['price']  →  '5.50 EUR'
 */
return static function (Idea $idea): array {
    $values = [];
    foreach (Field::asked($idea->kind) as $name => $field) {
        $type = $field->type();
        if (in_array($name, ['title', 'text', 'summary', 'tags', 'audience', 'place', 'language', 'name'], true) || $type->is('files') || $type->is('rich') || $type->is('secret') || $type->is('password')) { continue; }
        $value = $idea->$name;
        if ($value === null || $value === '' || $value === [] || $value === false && ! $field->default || $value === 0 && $type->is('moment') || ! $field->applies($idea->data + $idea->row()) || ! Field::visible($field, $idea)) { continue; }
        $values[$name] = match (true) {
            $type->is('span') => empty($value['whole']) ? implode(' – ', array_map(static fn ($part) => Time::iso((int) $value[$part]), array_keys(array_filter(['from' => $value['from'] ?? 0, 'to' => $value['to'] ?? 0])))) : $field->text($value),
            $type->is('moment') => is_numeric($value) ? Time::iso((int) $value) : $value,
            $type->is('spot') => isset($value['latitude']) ? $value : ($value['address'] ?? ''),
            $type->is('money') => isset($value['to']) || ! isset($value['amount']) ? $value : "$value[amount] $value[currency]",
            $type->is('idea') => is_array($value) ? array_values(array_filter(array_map(static fn ($id) => Idea::get((int) $id)?->url(true), $value))) : Idea::get((int) $value)?->url(true),
            is_numeric($value) && $type->is('number') => $value + 0,
            default => $value,
        };
    }
    return array_filter($values, static fn ($value) => $value !== null && $value !== '' && $value !== []);
};
