<?php
namespace Collective;

/**
 * Returns whether an action asks something before it does anything. If not, one press is enough.
 *
 *     [Action::asks(Actions::get('edit')), Action::asks(Actions::get('like')), Action::asks(Actions::get('delete'))]  →  [true, false, true]
 */
return function (Word $action): bool {
    return ! $action->quick && ($action->fields !== null || $action->confirm || $action->can('fields'));
};
