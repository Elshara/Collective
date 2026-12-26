<?php
namespace Collective;

/**
 * Returns where one can go from every page: [address, title, icon, group]. The owner arranges them under "Menu"; until then
 * they are made from what is switched on.
 *
 *     Page::ways()[0]  →  ['/', 'Home', 'home', '']
 *     in_array('/photos', array_column(Page::ways(), 0), true)  →  true
 */
return function (): array {
    $person = Person::current();
    $own = (array) Setting::get('ways', []);
    if ($own) {
        return array_values(array_map(static fn ($way) => [(string) $way['address'], (string) $way['title'], (string) ($way['icon'] ?? 'link'), (string) ($way['group'] ?? '')], array_filter($own, static fn ($way) => ! empty($way['address']) && (empty($way['who']) || array_intersect((array) $way['who'], $person->roles())))));
    }
    $ways = [['/', t('Home'), 'home', ''], ['/discover', t('Discover'), 'compass', ''], ['/spaces', Kinds::get('space')->called('Section'), 'users', ''], ['/people', Kinds::get('person')->called('Section'), 'user', '']];
    foreach (Kind::used() as $kind) { if (! $kind->places && $kind->name !== 'post' && $person->may('see', $kind->name)) { $ways[] = ["/$kind->address", $kind->called('Section'), $kind->icon, count($ways) < 9 ? '' : t('More sections')]; } }
    return $ways;
};
