<?php
namespace Collective;

/**
 * Returns after how many rows a new field belongs: before the questions with which every form ends, such as the tags and
 * who can see it.
 *
 *     $rows = [['name' => 'title', 'base' => true], ['name' => 'text', 'base' => true], ['name' => 'tags', 'base' => true], ['name' => 'audience', 'base' => true]];
 *     (new Field('fields', ['type' => 'fields']))->room($rows)  →  2
 *     (new Field('fields', ['type' => 'fields']))->room([...$rows, ['name' => 'minutes']])  →  5
 */
return function (Field $field, array $rows): int {
    $usual = Kinds::get('any')->facts['fields'];
    $n = count($rows);
    while ($n > 0 && ! empty($rows[$n - 1]['base']) && ($usual[$rows[$n - 1]['name'] ?? '']['order'] ?? 0) >= 80) { $n--; }
    return $n;
};
