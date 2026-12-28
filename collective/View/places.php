<?php
namespace Collective;

/**
 * Returns what there is to see for somebody, as entries for the menu: their shortcuts, the pages and lists that somebody has built, each
 * format of which there is something, the spaces they belong to, and their own page as soon as something stands on it. What is empty is
 * not there. With $most, no more than so many.
 *
 *     Person::current(ada());
 *     View::places()  →  []
 *     make('photo', [], ada()); make('post', ['audience' => 'me'], ben()); make('page', ['title' => 'Who we are'], olivia());
 *     [array_column(View::places(), 'title'), count(View::places(1))]  →  [['Who we are', 'Photos', 'My page'], 1]
 *     ada()->shortcuts = [['title' => 'My roses', 'address' => '/photos?words=rose', 'icon' => 'image']];
 *     [View::places()[0]['title'], array_column(View::places(), 'says', 'title')['My page']]  →  ['My roses', 'what I have made']
 */
return function (int $most = 0): array {
    $person = Person::current();
    $isEnough = static function (array $places) use ($most): bool { return $most && count($places) >= $most; };
    $places = array_map(static fn ($one) => ['title' => $one['title'], 'address' => $one['address'], 'icon' => $one['icon'] ?? 'bookmark'], (array) $person->shortcuts);
    if ($isEnough($places)) { return array_slice($places, 0, $most); }
    foreach (['page' => 60, 'view' => 40] as $kind => $number) {
        // Of the lists, those that whoever looks after the network has built, and one's own
        foreach (Find::kind($kind, ['sort' => 'title'], $person)->ideas($number) as $built) { if ($built->name !== 'front' && ! ($kind === 'view' && $built->place && Idea::get($built->place)?->kind === 'page') && ($kind === 'page' || $built->person === $person->id || $built->author()->may('shape'))) { $places[] = ['title' => $built->headline(60), 'address' => $built->url(), 'icon' => Kinds::get($kind)->icon]; } }
        if ($isEnough($places)) { return array_slice($places, 0, $most); }
    }
    $used = array_filter(Kind::used(), static fn ($kind) => ! $kind->places && $person->may('see', $kind->name));
    $counts = $used ? array_intersect_key((new Find(['kinds' => array_keys($used)], $person))->groups('kind'), $used) : [];
    foreach (array_intersect_key($used, $counts) as $name => $kind) { $places[] = ['title' => $kind->called('Section'), 'address' => "/$kind->address", 'icon' => $kind->icon, 'says' => Text::number($counts[$name])]; }
    if ($isEnough($places)) { return array_slice($places, 0, $most); }
    $space = Kinds::get('space');
    if (Kind::isOn($space) && $person->may('see', 'space')) {
        $joined = $person->id ? Find::kind('space', ['where' => [['id', 'joined']], 'sort' => 'active'], $person)->ideas(12) : [];
        foreach ($joined as $one) { $places[] = ['title' => $one->title, 'address' => $one->url(), 'icon' => Idea::avatar($one, 'small', false), 'says' => $space->called('One')]; }
        if (($all = Find::kind('space', [], $person)->count()) > count($joined)) { $places[] = ['title' => $space->called('All'), 'address' => "/$space->address", 'icon' => $space->icon, 'says' => Text::number($all)]; }
    }
    if ($person->id && (new Find(['person' => $person->id, 'loose' => true], $person))->ids(1)) { $places[] = ['title' => t('My page'), 'address' => $person->url(), 'icon' => Idea::avatar($person, 'small', false), 'says' => t('what I have made')]; }
    return $most ? array_slice($places, 0, $most) : $places;
};
