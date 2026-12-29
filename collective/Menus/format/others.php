<?php
namespace Collective;

/**
 * Every format but the one that is open. What can be set about each is fetched when somebody looks at it.
 *
 *     Person::current(olivia());
 *     $others = array_column(Menu::at('/events')->holds('format/others'), 'branch', 'title');
 *     [$others['Posts'], $others['Profiles'], isset($others['Events'])]  →  ['format/one/post', 'format/one/person', false]
 */
return function (Menu $menu): array {
    if (! $menu->person->may('shape')) { return []; }
    $others = array_diff_key(Kind::offered() + ['person' => Kinds::get('person')], [(string) $menu->kind()?->name => 0]);
    return array_map(static fn ($kind) => ['title' => $kind->name === 'person' ? t('Profiles') : $kind->called('Section'), 'icon' => (string) $kind->icon, 'says' => $kind->name === 'person' ? t('what people say about themselves') : Kind::about($kind), 'branch' => "format/one/$kind->name", 'isLater' => true], array_values($others));
};
