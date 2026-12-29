<?php
namespace Collective;

/**
 * Returns the names of the kinds that ideas of a kind can hold: those for which it is made ("holds", where * means
 * everything), those that are made for it ("places"), and those that can be attached to everything ("attaches").
 *
 *     Kind::holds(Kinds::get('album'))  →  ['photo', 'video', 'song', 'album', 'project', 'folder', 'collection']
 *     Kind::holds(Kinds::get('comment'))  →  ['album', 'project', 'folder', 'collection']
 *     Kind::holds(Kinds::get('tag'))  →  []
 *     in_array('step', Kind::holds(Kinds::get('project')), true)  →  true
 *
 * An idea can also be somewhere else, and only be pointed to. Whatever takes everything can point to people, spaces and
 * answers, too, and so can a page, which has only texts, lists and buttons of its own.
 *
 *     [in_array('person', Kind::holds(Kinds::get('collection')), true), in_array('person', Kind::holds(Kinds::get('collection'), true), true), in_array('comment', Kind::holds(Kinds::get('collection'), true), true)]  →  [false, true, true]
 *     in_array('person', Kind::holds(Kinds::get('album'), true), true)  →  false
 *     [Kind::holds(Kinds::get('page')), in_array('person', Kind::holds(Kinds::get('page'), true), true)]  →  [['text', 'view', 'action', 'toolbar'], true]
 *     Setting::set('kinds', ['folder' => false]);
 *     Kind::holds(Kinds::get('post'))  →  ['album', 'project', 'collection']
 */
return function (Word $kind, bool $isPointedTo = false): array {
    $switches = (array) Setting::get('kinds', []);
    $known = &Words::$kept["$kind->name holds " . (int) $isPointedTo . json_encode($switches)];
    if ($known !== null) { return $known; }
    $on = array_filter(Kinds::all(), static fn ($one) => ($one->group !== 'inner' || $one->carries) && ($switches[$one->name] ?? $one->on));
    uasort($on, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    $held = (array) $kind->holds;
    $takesAll = in_array('*', $held, true);
    if ($isPointedTo && ($takesAll || $kind->refers)) { return $known = array_values(array_unique([...array_keys($on), ...array_diff($held, ['*'])])); }
    $used = array_filter($on, static fn ($one) => in_array($one->group, ['content', 'moment'], true));
    if ($takesAll) { $held = array_keys(array_filter($used, static fn ($one) => ! $one->places)); }
    foreach ($used as $name => $one) { if (array_filter((array) $one->places, static fn ($place) => $kind->is($place))) { $held[] = $name; } }
    // Tags, imports and the like are nobody's own, or nothing to look at
    $carries = $kind->carries ?? in_array($kind->group, ['content', 'moment', 'people'], true);
    if ($carries) { foreach ($used as $name => $one) { if ($one->attaches) { $held[] = $name; } } }
    return $known = array_values(array_unique($held));
};
