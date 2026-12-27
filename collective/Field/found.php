<?php
namespace Collective;

/**
 * Finds a question in a list of them by its name in the program. A question that holds others says so in its name: "parts.amount" is
 * asked in "parts".
 *
 *     $rows = [['name' => 'title', 'title' => 'Name'], ['name' => 'parts', 'type' => 'rows', 'fields' => [['name' => 'amount', 'title' => 'Amount']]]];
 *     [Field::found($rows, 'title')['title'], Field::found($rows, 'parts.amount')['title'], Field::found($rows, 'amount')]  →  ['Name', 'Amount', null]
 */
return function (array $rows, string $path): ?array {
    [$name, $rest] = explode('.', $path, 2) + [1 => ''];
    foreach ($rows as $row) { if (($row['name'] ?? '') === $name) { return $rest === '' ? $row : Field::found((array) ($row['fields'] ?? []), $rest); } }
    return null;
};
