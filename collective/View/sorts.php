<?php
namespace Collective;

/**
 * Returns the ways in which a list can be sorted: name => title. Fields of the kinds that make sense for it are among them.
 *
 *     array_keys((new View(['sorts' => ['newest', 'best']]))->sorts())  →  ['newest', 'best']
 *     isset((new View(['kinds' => ['product']]))->sorts()['field:price'])  →  true
 *     $of = static fn ($kind) => array_values(array_intersect(['upcoming', 'ending', 'rated'], array_keys((new View(['kinds' => [$kind]]))->sorts())));
 *     [$of('photo'), $of('event'), $of('step'), $of('song')]  →  [[], ['upcoming'], ['ending'], ['rated']]
 *     [isset((new View(['kinds' => ['photo']]))->sorts()['placed']), isset((new View(['kinds' => ['photo'], 'in' => 5]))->sorts()['placed'])]  →  [false, true]
 */
return function (View $view): array {
    $sorts = [];
    if (isset($view->facts['sorts'])) { foreach ((array) $view->facts['sorts'] as $name) { $sorts[$name] = str_starts_with($name, 'field:') ? t((string) (Field::all(((array) ($view->facts['kinds'] ?? ['any']))[0])[substr($name, 6)]?->title ?? $name)) : t((string) (Measures::find($name)?->title ?? $name)); } return $sorts; }
    $kinds = (array) ($view->facts['kinds'] ?? []) ?: array_keys(Kind::used());
    $measures = Measures::all();
    uasort($measures, static fn ($a, $b) => $a->order <=> $b->order);
    foreach ($measures as $name => $measure) {
        if ($name === 'placed' && empty($view->facts['in']) && $name !== ($view->find->view['sort'] ?? '')) { continue; } // only what is in an album or the like has an order of its own
        if ($measure->inner && $name !== ($view->find->view['sort'] ?? '') || $measure->for && ! array_intersect((array) $measure->for, $kinds)) { continue; }
        // Some need a field, or something that the kind can do: only events are coming up
        if ($measure->needs && ! array_filter($kinds, static fn ($kind) => Kinds::find($kind)?->{$measure->needs} || isset(Field::all($kind)[$measure->needs]))) { continue; }
        $sorts[$name] = t((string) $measure->title);
    }
    foreach ($kinds as $kind) { foreach (Field::all($kind) as $name => $field) { if ($field->sort) { $sorts["field:$name"] = t((string) $field->title); } } }
    return $sorts;
};
