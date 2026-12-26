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
    $kinds = Kind::used($place ? Idea::get($place) : null);
    if (count($kinds) < 2) { return Html::raw(''); }
    return Html::nav(['aria-label' => t('Kinds of content')], Html::ul(['class' => 'kind-row'], array_map(static fn ($name, $kind) => $person->may('publish', Idea::make($name, ['place' => $place], $person)) ? Html::li(Html::a(['href' => "/do/publish?kind=$name" . ($place ? "&place=$place" : ''), 'aria-current' => $name === $current->name ? 'true' : null, 'aria-label' => $kind->called('New')], Icon::show($kind->icon), $kind->called('One'))) : null, array_keys($kinds), $kinds)));
};
