<?php
namespace Collective;

/**
 * Returns the lists that can be shown: what somebody has built, each format of the network, also one that is still empty, and people; address => name.
 *
 *     Person::current(ada());
 *     $red = make('view', ['title' => 'Red things', 'view' => ['kinds' => ['photo']]]);
 *     $lists = (new Field('view', ['type' => 'view']))->options();
 *     [$lists[$red->url()] ?? '', $lists['/photos'] ?? '', $lists['/people'] ?? '', isset($lists['/jobs']), isset($lists['/@ada'])]  →  ['Red things', 'Photos', 'People', false, false]
 */
return function (Field $field): array {
    $lists = [];
    foreach (View::places() as $one) { if (! str_starts_with($one['address'], '/@') && View::at($one['address'])) { $lists[$one['address']] = $one['title']; } }
    foreach ([...array_values(Kind::offered()), Kinds::get('person')] as $kind) { $lists["/$kind->address"] ??= $kind->called('Section'); }
    return $lists;
};
