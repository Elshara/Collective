<?php
namespace Collective;

/**
 * Returns what there is to see for somebody, as [address, title, icon, how many]: their shortcuts, kept views, what is new, each format of
 * which there is something, people and spaces. What is empty is not offered.
 *
 *     Person::current(ada());
 *     array_column(View::places(), 1)  →  ['People']
 *     make('photo'); make('post', ['audience' => 'me'], ben());
 *     array_column(View::places(), 1)  →  ['Everything new', 'Photos', 'People']
 *     ada()->shortcuts = [['title' => 'My roses', 'address' => '/photos?words=rose', 'icon' => 'image']];
 *     View::places()[0]  →  ['/photos?words=rose', 'My roses', 'image']
 */
return function (): array {
    $person = Person::current();
    $places = array_map(static fn ($one) => [$one['address'], $one['title'], $one['icon'] ?? 'list-filter'], (array) $person->shortcuts);
    foreach (Find::kind('view', ['sort' => 'title'])->ideas(20) as $kept) { $places[] = [$kept->url(), $kept->title, 'list-filter']; }
    $used = array_filter(Kind::used(), static fn ($kind) => ! $kind->places && $person->may('see', $kind->name));
    $counts = $used ? array_intersect_key((new Find(['kinds' => array_keys($used)]))->groups('kind'), $used) : [];
    if ($counts) { $places[] = [$person->id ? '/?tab=new' : '/discover?sort=newest', t('Everything new'), 'sparkles']; }
    foreach (array_intersect_key($used, $counts) as $name => $kind) { $places[] = ["/$kind->address", $kind->called('Section'), $kind->icon, Text::number($counts[$name])]; }
    if ($person->may('see', 'person')) { $places[] = ['/people', Kinds::get('person')->called('Section'), 'user', Text::number(Find::kind('person')->count())]; }
    $joined = $person->id ? Find::kind('space', ['where' => [['id', 'joined']], 'sort' => 'active'])->ideas(12) : [];
    foreach ($joined as $space) { $places[] = [$space->url(), $space->title, Idea::avatar($space, 'small', false)]; }
    if ($person->may('see', 'space') && ($spaces = Find::kind('space')->count()) > count($joined)) { $places[] = ['/spaces', t('All spaces'), 'users', Text::number($spaces)]; }
    return $places;
};
