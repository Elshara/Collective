<?php
namespace Collective;

/**
 * One more question for a format: for each of them.
 *
 *     Person::current(olivia());
 *     array_column(Menu::at('/events')->holds('file/question'), 'title', 'address')['/do/shape_question?kind=event']  →  'For Events'
 */
return function (Menu $menu): array {
    if (! $menu->person->may('shape_question')) { return []; }
    $formats = Kind::offered() + ['person' => Kinds::get('person')];
    $first = (string) $menu->kind()?->name;
    if (isset($formats[$first])) { $formats = [$first => $formats[$first]] + $formats; }
    return array_map(static fn ($kind) => ['title' => t('For {format}', ['format' => $kind->called('Section')]), 'icon' => (string) $kind->icon, 'address' => "/do/shape_question?kind=$kind->name", 'asks' => true], array_values($formats));
};
