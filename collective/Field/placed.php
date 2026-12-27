<?php
namespace Collective;

/**
 * Puts a question into a list of them: a new one, or one that says something else now, at its place or behind another one ('' is the
 * first place). Without anything, it is taken away. What comes with the program is only left out then, so that it can come back; and
 * others that were asked only because of it are asked always.
 *
 *     $rows = [['name' => 'title', 'base' => true], ['name' => 'offer', 'title' => 'Offer'], ['name' => 'price', 'title' => 'Price', 'when' => [['offer', 'filled']]], ['name' => 'tags', 'base' => true]];
 *     $names = static fn (array $rows) => array_column($rows, 'name');
 *     $names(Field::placed($rows, 'size', ['title' => 'Size']))  →  ['title', 'offer', 'price', 'size', 'tags']
 *     $names(Field::placed($rows, 'price', $rows[2], 'title'))  →  ['title', 'price', 'offer', 'tags']
 *     [$names(Field::placed($rows, 'price', $rows[2], '')), Field::placed($rows, 'offer', ['title' => 'Deal'])[1]]  →  [['price', 'title', 'offer', 'tags'], ['name' => 'offer', 'title' => 'Deal']]
 *     $less = Field::placed($rows, 'offer', null);
 *     [$names($less), isset($less[1]['when']), Field::placed($rows, 'tags', null)[3]]  →  [['title', 'price', 'tags'], false, ['off' => true, 'name' => 'tags', 'base' => true]]
 *     $rows[] = ['name' => 'parts', 'fields' => [['name' => 'what']]];
 *     Field::placed($rows, 'parts.amount', ['title' => 'Amount'])[4]['fields']  →  [['name' => 'what'], ['name' => 'amount', 'title' => 'Amount']]
 *
 * One that has no name in the program yet is a new one, also in another one: "parts." means a new one in "parts".
 *
 *     Field::placed($rows, 'parts.', ['title' => 'Amount'])[4]  →  ['name' => 'parts', 'fields' => [['name' => 'what'], ['name' => '', 'title' => 'Amount']]]
 *     $names(Field::placed($rows, '', ['title' => 'Size']))  →  ['title', 'offer', 'price', 'tags', 'parts', '']
 */
return function (array $rows, string $path, ?array $row, ?string $after = null): array {
    [$name, $rest] = explode('.', $path, 2) + [1 => null];
    $place = static fn (string $name): int|false => array_search($name, array_column($rows, 'name'), true);
    $at = $place($name);
    if ($rest !== null) {
        if ($at !== false) { $rows[$at]['fields'] = Field::placed((array) ($rows[$at]['fields'] ?? []), $rest, $row, $after); }
        return $rows;
    }
    if ($row === null) {
        if ($at === false) { return $rows; }
        if (empty($rows[$at]['base'])) { array_splice($rows, $at, 1); } else { $rows[$at] = ['off' => true] + $rows[$at]; }
        return array_map(static function ($one) use ($name) {
            if (empty($one['when'])) { return $one; }
            $one['when'] = Condition::renamed((array) $one['when'], $name, null);
            return array_filter($one, static fn ($value, $fact) => $fact !== 'when' || $value, ARRAY_FILTER_USE_BOTH);
        }, $rows);
    }
    $row = ['name' => $name] + $row;
    if ($at !== false && $after === null) { $rows[$at] = $row; return $rows; }
    if ($at !== false) { array_splice($rows, $at, 1); }
    $behind = $after === null || $after === '' ? false : $place($after);
    array_splice($rows, $after === '' ? 0 : ($behind === false ? (new Field('fields', ['type' => 'fields']))->room($rows) : $behind + 1), 0, [$row]);
    return $rows;
};
