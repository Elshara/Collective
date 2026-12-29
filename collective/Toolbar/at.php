<?php
namespace Collective;

/**
 * Returns the toolbars that stand in one place, without those that the person has put away. What is one's own comes first where only one can stand, and in
 * the local menu.
 *
 *     $of = static fn (Person $person, string $title, string $stands) => make('toolbar', ['title' => $title, 'stands' => $stands, 'entries' => [['what' => 'page:search']], 'audience' => 'everyone'], $person);
 *     $of(olivia(), 'First', 'top'); $second = $of(olivia(), 'Second', 'top'); $of(olivia(), 'Below', 'foot'); $of(olivia(), 'Theirs', 'bar'); $of(ada(), 'Mine', 'bar');
 *     $titles = static function (string $stands) { Person::current(ada()); return array_column(Toolbar::at(Menu::at('/'), $stands), 'title'); };
 *     [$titles('top'), $titles('foot'), $titles('bar'), $titles('menu')]  →  [['First', 'Second'], ['Below'], ['Mine', 'Theirs'], []]
 *     Action::run('put_away', $second, [], ada());
 *     $titles('top')  →  ['First']
 *
 * One that is for some things only is there while one of them is open.
 *
 *     make('toolbar', ['title' => 'For events', 'stands' => 'top', 'kinds' => ['event'], 'entries' => [['what' => 'page:search']]], ada());
 *     [$titles('top'), array_column(Toolbar::at(Menu::at('/events'), 'top'), 'title')]  →  [['First'], ['First', 'For events']]
 */
return function (Menu $menu, string $stands): array {
    $menu->toolbars ??= Toolbar::all($menu->person);
    if (! $menu->toolbars) { return []; }
    $menu->away ??= $menu->person->id ? array_flip(Link::targets($menu->person->id, 'puts_away')) : [];
    $here = array_values(array_filter($menu->toolbars, static fn ($one) => $one->stands === $stands && ! isset($menu->away[$one->id]) && Toolbar::fits($one, $menu)));
    if ($stands === 'bar') { usort($here, static fn ($a, $b) => [$b->person === $menu->person->id, $b->id] <=> [$a->person === $menu->person->id, $a->id]); }
    if ($stands === 'local') { usort($here, static fn ($a, $b) => [$b->person === $menu->person->id, $a->id] <=> [$a->person === $menu->person->id, $b->id]); }
    return $here;
};
