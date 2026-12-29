<?php
namespace Collective;

/**
 * Returns whether "Previous" leads from the first question of a wizard to its start page, see begin.php: if there are several questions, and they do not stand on another
 * page. What everybody knows, such as signing in, says so with the fact "isDirect".
 *
 *     Person::current(ada());
 *     $has = static fn (string $action, array $ideas = [], array $given = []) => Wizard::of(Actions::get($action), $ideas, $given)->hasStart();
 *     [$has('publish', [], ['kind' => 'event']), $has('move', [make('post', [], ada())]), $has('sign_in'), $has('publish', [], ['kind' => 'event', 'here' => '/say'])]  →  [true, false, false, false]
 */
return function (Wizard $wizard): bool {
    return ! $wizard->isAlone && ! $wizard->action->isDirect && ! isset($wizard->look['here']) && count($wizard->steps()) > 1;
};
