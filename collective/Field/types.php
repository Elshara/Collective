<?php
namespace Collective;

/**
 * Returns the types from which people choose when they make a field: group => [name => title]. A type that is not for
 * everybody is there only if the field has it already.
 *
 *     array_keys(Field::types())  →  ['Text', 'Choices', 'Numbers', 'Time', 'Files', 'Connections', 'Contact', 'Structure', 'Other']
 *     array_slice(Field::types()['Text'], 0, 2)  →  ['line' => 'Line of text', 'plain' => 'Text without formatting']
 *     [isset(Field::types()['Structure']['rows']), isset(Field::types('line', true)['Structure']['rows'])]  →  [true, false]
 *     Field::types('audience')['Other']['audience']  →  'Audience'
 */
return function (string $current = 'line', bool $isInside = false): array {
    $groups = array_fill_keys(['Text', 'Choices', 'Numbers', 'Time', 'Files', 'Connections', 'Contact', 'Structure', 'Other'], []);
    $types = Fields::all();
    uasort($types, static fn ($a, $b) => $a->order <=> $b->order);
    foreach ($types as $name => $type) {
        if ($name !== $current && ($type->inner || $isInside && in_array($name, ['rows', 'group', 'formula'], true))) { continue; }
        $groups[isset($groups[$type->group_of]) && ! $type->inner ? $type->group_of : 'Other'][$name] = t((string) $type->title);
    }
    return array_filter($groups);
};
