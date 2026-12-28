<?php
namespace Collective;

/**
 * Checks conditions, whether they come from a form or as they are kept. Conditions in groups stay as they are written.
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => ['deal' => 'Offer', 'price' => 'Price']]);
 *     $field->read('[["any", [["deal", "is", "sell"], ["price", "more", 5]]]]')  →  [['any', [['deal', 'is', 'sell'], ['price', 'more', 5]]]]
 *     $field->read([['field' => 'Offer', 'is' => 'is', 'value' => 'sell']])  →  [['deal', 'is', 'sell']]
 *     $field->read([['field' => 'Offer', 'is' => 'strange', 'value' => 'sell']])  →  throws
 *
 * An answer can be written as people see it, and one that is offered can be chosen with one press.
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => ['deal' => new Field('deal', ['type' => 'choice', 'title' => 'Offer', 'options' => ['sell' => 'For sale']])]]);
 *     $field->read([['field' => 'Offer', 'is' => 'is', 'value' => 'for sale']])  →  [['deal', 'is', 'sell']]
 *     $field->read([['field' => '', 'is' => 'is', 'value' => ''], 'ready' => '[["deal","is","sell"]]'])  →  [['deal', 'is', 'sell']]
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_array($sent) && isset($sent['ready'])) { $sent = $sent['ready']; } // one of those that can be chosen with one press: see ready.php
    $value = is_string($sent) ? json_decode($sent, true, 24) : $sent;
    $isGrouped = array_filter(is_array($value) ? $value : [], static fn ($one) => is_array($one) && in_array($one[0] ?? '', ['any', 'all', 'not'], true) && is_array($one[1] ?? null));
    $read = ($isGrouped ? Fields::get('structure') : Fields::get('rows'))->part('read')($field, $sent, $before);
    return $read && $field->among ? Condition::written($read, $field->known()) : $read;
};
