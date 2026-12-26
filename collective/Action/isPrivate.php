<?php
namespace Collective;

/**
 * Returns whether it is nobody else's business that somebody has done this: whom they block, what they report, save or vote
 * for. The history tells it only to themselves. An action says so with the fact "isPrivate"; without it, that is so for
 * everything that only connects a person with an idea, and for all that people say about something.
 *
 *     array_map(static fn ($name) => Action::isPrivate(Actions::get($name)), ['block', 'report', 'vote', 'collect', 'reply'])  →  [true, true, true, true, true]
 *     array_map(static fn ($name) => Action::isPrivate(Actions::get($name)), ['edit', 'help', 'tick', 'suspend'])  →  [false, false, false, false]
 */
return function (Word $action): bool {
    return (bool) ($action->isPrivate ?? ($action->relation || in_array($action->group, ['react', 'safety'], true)));
};
