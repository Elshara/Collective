<?php
namespace Collective;

/**
 * Puts names and values together as PHP does with the fields of a form, without its limit of a thousand.
 *
 *     Input::nested([['title', 'Beds'], ['fields[0][title]', 'Size'], ['fields[0][who][]', 'member'], ['fields[0][who][]', 'guide']])  →  ['title' => 'Beds', 'fields' => [['title' => 'Size', 'who' => ['member', 'guide']]]]
 *     Input::nested([['a', '1'], ['a', '2'], ['a[b]', '3'], ['[x]', '4'], ['b', ['x']], 'c'])  →  ['a' => ['b' => '3']]
 */
return function (array $pairs): array {
    $all = [];
    foreach ($pairs as $pair) {
        if (! is_array($pair) || ! is_scalar($pair[1] ?? null) || ! preg_match('/^([^\[\]]+)((?:\[[^\[\]]*\]){0,30})$/D', (string) ($pair[0] ?? ''), $match)) { continue; }
        preg_match_all('/\[([^\[\]]*)\]/', $match[2], $keys);
        $at = &$all[$match[1]];
        foreach ($keys[1] as $key) {
            if (! is_array($at)) { $at = []; }
            if ($key === '') { $at = &$at[]; } else { $at = &$at[$key]; }
        }
        $at = (string) $pair[1];
        unset($at);
    }
    return $all;
};
