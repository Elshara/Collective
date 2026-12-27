<?php
namespace Collective;

/**
 * Puts all ready-made formats back on the shelf, except for those of which there is something already. Returns the switches as
 * they are afterwards. What people have made themselves stays.
 *
 *     make('photo', [], ada());
 *     Kind::blank();
 *     array_keys(Kind::used())  →  ['photo']
 */
return function (): array {
    $has = Db::pairs('SELECT kind, COUNT(*) FROM {idea} WHERE state <> \'deleted\' GROUP BY kind');
    $switches = (array) Setting::get('kinds', []);
    foreach (Kinds::all() as $name => $kind) { if (in_array($kind->group, ['content', 'moment'], true) && ! $kind->idea && ! $kind->places && empty($has[$name]) && $kind->on) { $switches[$name] = false; } }
    Setting::set('kinds', $switches);
    return $switches;
};
