<?php
namespace Collective;

/**
 * Returns what has not been decided yet about a network: what it is, and what people are asked who join it. Each has the wizard that asks
 * for it, how many questions are open, and where it is asked.
 *
 *     Setting::set('privacy', null); $open = Network::open(olivia());
 *     [array_column($open, 'title'), $open[0]['count'], $open[0]['address'], $open[1]['address'], Network::open(ada())]  →  [['The network', 'Profiles'], 3, '/do/shape_network', '/do/shape?kind=person', []]
 *     Action::run('shape', null, ['kind' => 'person', 'parts' => ['city']], olivia()); foreach (['description', 'privacy'] as $name) { Setting::set($name, 'members'); }
 *     array_column(Network::open(olivia()), 'count', 'title')  →  ['The network' => 1]
 */
return function (?Person $person = null, array $look = []): array {
    $person ??= Person::current();
    $open = [];
    foreach ([['shape_network', [], 'home', t('The network')], ['shape', ['kind' => 'person'], 'user', t('Profiles')]] as [$name, $given, $icon, $title]) {
        if (! $person->may($name)) { continue; }
        $wizard = Wizard::of(Actions::get($name), [], $given);
        $address = $wizard->address();
        $wizard->look = $look;
        if ($count = count(array_filter($wizard->steps(), static fn ($isDone) => ! $isDone))) { $open[] = compact('wizard', 'count', 'icon', 'title', 'address'); }
    }
    return $open;
};
