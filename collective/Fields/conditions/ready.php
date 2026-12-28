<?php
namespace Collective;

/**
 * Returns the conditions that can be chosen with one press, as they are kept => in words: where one of a few answers has been chosen, and
 * what is a yes or a no.
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => Field::list(['deal' => ['type' => 'choice', 'title' => 'Offer', 'options' => ['sell' => 'For sale', 'give' => 'To give away']], 'price' => ['title' => 'Price'], 'sold' => ['type' => 'yes', 'title' => 'Sold']])]);
 *     $field->ready()  →  ['[["deal","is","sell"]]' => 'Offer is “For sale”', '[["deal","is","give"]]' => 'Offer is “To give away”', '[["sold","yes"]]' => 'Sold is “Yes”', '[["sold","no"]]' => 'Sold is “No”']
 *     (new Field('where', ['type' => 'conditions']))->ready()  →  []
 */
return function (Field $field): array {
    $known = $field->among === null ? [] : $field->known();
    $list = [];
    foreach ($known as $name => $one) {
        $type = $one->type();
        $ready = match (true) {
            $type->is('yes') => [[$name, 'yes'], [$name, 'no']],
            $type->is('done') => [[$name, 'filled'], [$name, 'empty']],
            in_array($type->name, ['choice', 'choices', 'pick'], true) && ! $one->grows => array_map(static fn ($key) => [$name, 'is', (string) $key], array_keys(array_diff_key($one->options(), ['' => 0]))),
            default => [],
        };
        if (count($list) + count($ready) > 12) { continue; }
        foreach ($ready as $condition) { $list[(string) json_encode([$condition], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)] = Condition::says($condition, $known); }
    }
    return $list;
};
