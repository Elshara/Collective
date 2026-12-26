<?php
namespace Collective;

/**
 * Shows the kinds of content as ways to something new: the first ones in a row, all others in a menu. In an album, a folder
 * and the like there is also the way to what one has already; in a collection it comes first.
 *
 *     Kind::ways()->isEmpty()  →  true
 *     Person::current(ada());
 *     $html = (string) Kind::ways(null, 'photo');
 *     [str_contains($html, 'href="/do/publish?kind=photo"'), substr_count($html, 'aria-current="true"'), str_contains($html, '<summary')]  →  [true, 1, true]
 *     $album = make('album', [], ada()); $list = make('collection', [], ada());
 *     str_contains(Kind::ways($album), "href=\"/do/publish?kind=photo&amp;place=$album->id\"")  →  true
 *     strpos(Kind::ways($list), "/do/attach?about=$list->id") < strpos(Kind::ways($list), '/do/publish')  →  true
 *     str_contains(Kind::ways(null, '', 'photo'), 'kind=photo')  →  false
 */
return function (?Idea $place = null, string $current = '', string $without = ''): Html {
    $person = Person::current();
    $ways = [];
    foreach ($person->id ? Kind::used($place) : [] as $name => $kind) {
        if ($name !== $without && $person->may('publish', Idea::make($name, ['place' => (int) $place?->id], $person))) { $ways[$name] = ['icon' => $kind->icon, 'title' => $kind->called('One'), 'whole' => $kind->called('New'), 'address' => "/do/publish?kind=$name" . ($place ? "&place=$place->id" : '')]; }
    }
    if ($place?->word()->attaches && $current === '' && $person->id) {
        $have = ['' => ['icon' => 'paperclip', 'title' => t('Something you have'), 'whole' => Actions::get('attach')->says($place, []), 'address' => "/do/attach?about=$place->id"]];
        $ways = $place->word()->refers ? $have + $ways : array_slice($ways, 0, 3, true) + $have + $ways;
    }
    if (! $ways) { return Html::raw(''); }
    // What has been chosen is seen without opening the menu
    if ($current !== '' && isset($ways[$current]) && array_search($current, array_keys($ways), true) > 2) { $ways = [$current => $ways[$current]] + $ways; }
    // Where there is little space, two more go into the menu. A page of its own is left for another one, not covered by it
    $most = isset($ways['']) ? 4 : 5;
    [$many, $few] = count($ways) > $most + 1 ? [$most, 3] : [$most + 1, $most + 1];
    $asks = $current === '' || in_array(Page::current()?->frame, [null, 'bare'], true);
    $way = static fn ($name, $facts, $class = null) => Html::a(['href' => $facts['address'], 'data-does' => $asks ? 'ask' : null, 'aria-current' => $current !== '' && $name === $current ? 'true' : null, 'aria-label' => $facts['whole'], 'class' => $class], Icon::show($facts['icon']), $facts['title']);
    $names = array_keys($ways);
    return Html::ul(['class' => 'kind-row'], array_map(static fn ($name, $n) => Html::li($way($name, $ways[$name]), ['class' => $n >= $few ? 'only-wide' : null]), array_slice($names, 0, $many), array_keys(array_slice($names, 0, $many))),
        count($names) > $many ? Html::li(Html::details(['class' => 'menu', 'data-does' => 'menu'], Html::summary(['aria-label' => t('More kinds of content')], Icon::show('more'), Html::span(t('More'))),
            Html::div(['class' => 'menu-list'], array_map(static fn ($name, $n) => $way($name, $ways[$name], $n + $few < $many ? 'only-narrow' : null), array_slice($names, $few), array_keys(array_slice($names, $few)))))) : null);
};
