<?php
namespace Collective;

/**
 * Returns what one can find an answer by: "flower=roses" for this blank, "=roses" for every blank in which it stands. An
 * idea can be found by its number as well.
 *
 *     (new Field('said', ['type' => 'said']))->index(['flower' => ['Red roses', null, 7], 'km' => ['42 km', 42.0, 0]])  →  [['flower=red roses', null], ['=red roses', null], ['flower=#7', null], ['=#7', null], ['km=42 km', 42.0], ['=42 km', null]]
 */
return function (Field $field, mixed $value): array {
    $rows = [];
    foreach (is_array($value) ? $value : [] as $name => $one) {
        [$text, $number, $id] = array_values((array) $one) + ['', null, 0];
        $text = mb_strtolower((string) $text);
        $rows[] = [mb_substr("$name=$text", 0, 190), $number === null ? null : (float) $number];
        $rows[] = [mb_substr("=$text", 0, 190), null];
        if ($id) { array_push($rows, ["$name=#$id", null], ["=#$id", null]); }
    }
    return $rows;
};
