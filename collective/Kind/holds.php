<?php
namespace Collective;

/**
 * Returns the names of the kinds that things of a kind can hold: those for which it is made ("holds", where * means
 * everything), those that are made for it ("places"), and those that can be attached to everything ("attaches").
 *
 *     Kind::holds(Kinds::get('album'))  →  ['photo', 'video', 'song', 'album', 'project', 'folder', 'collection']
 *     Kind::holds(Kinds::get('comment'))  →  ['album', 'project', 'folder', 'collection']
 *     Kind::holds(Kinds::get('tag'))  →  []
 *     in_array('step', Kind::holds(Kinds::get('project')), true)  →  true
 *     Setting::set('kinds', ['folder' => false]);
 *     Kind::holds(Kinds::get('post'))  →  ['album', 'project', 'collection']
 */
return function (Word $kind): array {
    $switches = (array) Setting::get('kinds', []);
    $used = array_filter(Kinds::all(), static fn ($one) => in_array($one->group, ['content', 'moment'], true) && ($switches[$one->name] ?? $one->on));
    uasort($used, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    $held = (array) $kind->holds;
    if (in_array('*', $held, true)) { $held = array_keys(array_filter($used, static fn ($one) => ! $one->places)); }
    foreach ($used as $name => $one) { if (in_array($kind->name, (array) $one->places, true)) { $held[] = $name; } }
    // Tags, imports and the like are nobody's own, or nothing to look at
    $carries = $kind->carries ?? in_array($kind->group, ['content', 'moment', 'people'], true);
    if ($carries) { foreach ($used as $name => $one) { if ($one->attaches) { $held[] = $name; } } }
    return array_values(array_unique($held));
};
