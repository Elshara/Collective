<?php
namespace Collective;

/** All ways between the network and other programs: feeds, calendar, app, other websites, search engines. */
return ['title' => 'Feeds and connections', 'inPerson' => true, 'about' => 'Use the network from other programs, and other programs from here', 'menu' => 'settings/connections', 'icon' => 'plug', 'keep' => 60, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $roles = ['visitor', ...$person->rank()];
    $words = array_filter(Connections::all(), static fn ($word) => array_intersect((array) $word->who, $roles));
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    $parts = [];
    foreach ($words as $name => $word) { if ($shown = $word->show($person)) { $parts[] = Html::section(['class' => 'card', 'id' => $name], Html::h2(Icon::show($word->icon), ' ', t((string) $word->title)), $shown); } }
    return Html::join($parts);
}];
