<?php
namespace Collective;

/**
 * Shows the other kinds of content that somebody could post instead.
 *
 *     Person::current(ada());
 *     str_contains(Action::kinds(Kinds::get('photo')), 'aria-current="true"')  →  true
 */
return function (Word $current, int $place = 0): Html {
    $person = Person::current();
    $kinds = Kind::used($place ? Thing::get($place) : null);
    if (count($kinds) < 2) { return Html::raw(''); }
    return Html::nav(['class' => 'kind-row', 'aria-label' => t('Kinds of content')], array_map(static fn ($name, $kind) => $person->may('publish', Thing::make($name, ['place' => $place], $person)) ? Html::a(['href' => "/do/publish?kind=$name" . ($place ? "&place=$place" : ''), 'aria-current' => $name === $current->name ? 'true' : null], Icon::show($kind->icon), t((string) $kind->title)) : null, array_keys($kinds), $kinds));
};
