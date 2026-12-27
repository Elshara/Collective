<?php
namespace Collective;

/**
 * Adds fields to others. A field with the same name changes what it says about itself; null removes it. Fields can also
 * come as a list, as the form for them makes it; "off" leaves one out there. If more is still to be added below, what is
 * removed has to be remembered. Something with a new name is not asked for with the old question.
 *
 *     Field::merge(['title' => ['most' => 9, 'title' => 'Title'], 'text' => []], ['title' => ['title' => 'Name'], 'text' => null])  →  ['title' => ['title' => 'Name', 'most' => 9]]
 *     Field::merge(['title' => ['title' => 'Title', 'ask' => 'What is it called?']], ['title' => ['title' => 'Word']])  →  ['title' => ['title' => 'Word']]
 *     Field::merge([], [['name' => 'size', 'type' => 'number']])  →  ['size' => ['name' => 'size', 'type' => 'number', 'order' => 100]]
 *     Field::merge(['spot' => []], [['name' => 'spot', 'off' => true]])  →  []
 *     Field::merge(['spot' => []], [['name' => 'spot', 'off' => true]], true)  →  ['spot' => null]
 */
return function (array $fields, array $others, bool $remembers = false): array {
    $place = 100;
    foreach ($others as $name => $facts) {
        if (is_int($name)) {
            if (! is_array($facts) || ($name = (string) ($facts['name'] ?? '')) === '') { continue; }
            $facts = empty($facts['off']) ? $facts + ['order' => $place++] : null;
        }
        if ($facts === null) { if ($remembers) { $fields[$name] = null; } else { unset($fields[$name]); } }
        else { $fields[$name] = $facts + array_diff_key($fields[$name] ?? [], isset($facts['title']) ? ['ask' => 0] : []); }
    }
    return $fields;
};
