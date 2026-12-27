<?php
namespace Collective;

/**
 * Says how a program or a terminal gets the list that somebody is setting.
 *
 *     Person::current(cora()); Pass::make(cora(), 'Script');
 *     str_contains(Actions::get('set_view')->same([], ['of' => '/photos?sort=best']), 'collective.php photos --sort=best')  →  true
 *     Actions::get('set_view')->same([], ['of' => '/nothing'])->isEmpty()  →  true
 */
return function (array $ids, array $values): Html {
    return View::at(is_string($values['of'] ?? null) ? $values['of'] : '')?->same() ?? Html::raw('');
};
