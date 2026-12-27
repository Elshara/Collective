<?php
namespace Collective;

/**
 * Returns the lists that can be shown: those that “View” offers, address => name.
 *
 *     Person::current(ada());
 *     make('photo');
 *     $lists = (new Field('view', ['type' => 'view']))->options();
 *     [$lists['/photos'] ?? '', $lists['/people'] ?? '']  →  ['Photos', 'People']
 */
return function (Field $field): array {
    $lists = [];
    foreach (View::places() as [$address, $title]) { if (View::at($address)) { $lists[$address] = $title; } }
    return $lists;
};
