<?php
namespace Collective;

/**
 * Removes a person and the account from the network, with everything that the person has made or without a name on it.
 * Spaces go on under the longest-serving host or guide, if they have one.
 *
 *     $space = make('space', ['title' => 'Gardeners'], ada()); $space->admit(ben(), 'host');
 *     Account::erase(ada());
 *     [Thing::get($space->id)->person === ben()->id, Db::value('SELECT id FROM {account} WHERE screen_name = ?', ['ada'])]  →  [true, null]
 */
return function (Person $person, bool $withPosts = true): void {
    foreach (Db::column('SELECT id FROM {thing} WHERE person = ? AND kind = \'space\'', [$person->id]) as $id) {
        $space = Thing::get((int) $id);
        $next = $space instanceof Space ? Db::value('SELECT source FROM {link} WHERE target = ? AND relation = \'member\' AND value IN (\'host\', \'guide\') AND source <> ? ORDER BY value DESC, created LIMIT 1', [$space->id, $person->id]) : null;
        if ($next) { $space->person = (int) $next; $space->save(); Link::remove((int) $next, 'member', $space->id); $space->recount(); }
    }
    foreach (Db::column('SELECT id FROM {thing} WHERE person = ? AND id <> ? ORDER BY id', [$person->id, $person->id]) as $id) {
        $thing = Thing::get((int) $id);
        if (! $thing) { continue; }
        if ($withPosts) { $thing->erase(); } else { $thing->person = 0; $thing->save(); }
    }
    $name = $person->name;
    $person->erase();
    Session::endOthers($name);
    foreach (['account_session', 'account'] as $table) { Db::exec("DELETE FROM {{$table}} WHERE screen_name = ?", [$name]); }
    Thing::forget();
};
