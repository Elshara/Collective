<?php
namespace Collective;

/**
 * Puts all ready-made formats back on the shelf, except for those of which there is something already. Returns the switches as
 * they are afterwards. What people have made themselves stays. For an owner, those go as well of which nobody else has made or can see anything.
 *
 *     make('photo', [], ada()); make('post', ['audience' => 'me'], olivia()); make('event', ['state' => 'draft'], olivia());
 *     Kind::blank();
 *     array_keys(Kind::used())  →  ['post', 'photo', 'event']
 *     Kind::blank(olivia());
 *     array_keys(Kind::used())  →  ['photo']
 *     Setting::set('kinds', []); make('space', [], olivia()); Kind::blank(olivia());
 *     array_keys(Kind::offered())  →  ['photo', 'space']
 */
return function (?Person $owner = null): array {
    $others = $owner && Db::value('SELECT 1 FROM {idea} WHERE kind = \'person\' AND state = \'public\' AND origin = \'\' AND id <> ? LIMIT 1', [$owner->id]);
    $has = $owner ? Db::pairs('SELECT kind, COUNT(*) FROM {idea} WHERE state <> \'deleted\' AND (person <> ? OR state = \'public\' AND ' . ($others ? 'audience <> \'me\'' : 'audience = \'everyone\'') . ') GROUP BY kind', [$owner->id])
        : Db::pairs('SELECT kind, COUNT(*) FROM {idea} WHERE state <> \'deleted\' GROUP BY kind');
    $switches = (array) Setting::get('kinds', []);
    foreach (Kinds::all() as $name => $kind) { if (Kind::isFormat($kind) && ! $kind->idea && ! $kind->places && empty($has[$name]) && $kind->on) { $switches[$name] = false; } }
    Setting::set('kinds', $switches);
    return $switches;
};
