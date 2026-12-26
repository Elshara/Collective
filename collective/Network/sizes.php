<?php
namespace Collective;

/**
 * Returns how many things of each kind a person can find here: kind => number. It is counted roughly: what is only for some
 * people is left out.
 *
 *     make('photo'); make('photo', ['audience' => 'members']); make('photo', ['audience' => 'me']);
 *     [Network::sizes(Person::guest())['photo'], Network::sizes(ada())['photo']]  →  [1, 2]
 */
return function (Person $person): array {
    $audiences = $person->id ? ['everyone', 'members'] : ['everyone'];
    return array_map('intval', Db::pairs('SELECT kind, COUNT(*) FROM {thing} WHERE state = \'public\' AND origin = \'\' AND audience IN (' . Db::marks($audiences) . ') GROUP BY kind', $audiences));
};
