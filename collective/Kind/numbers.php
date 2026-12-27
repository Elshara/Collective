<?php
namespace Collective;

/**
 * Returns the names of the answers with which something can be calculated.
 *
 *     Kind::numbers([['name' => 'price', 'type' => 'money'], ['name' => 'number', 'type' => 'number'], ['name' => 'title', 'type' => 'line'], ['name' => 'kilos', 'type' => 'number', 'off' => true]])  →  ['price', 'number']
 */
return function (array $rows): array {
    return array_column(array_filter($rows, static fn ($row) => empty($row['off']) && (bool) Fields::find((string) ($row['type'] ?? 'line'))?->number && ! Fields::get((string) ($row['type'] ?? 'line'))->is('idea')), 'name');
};
