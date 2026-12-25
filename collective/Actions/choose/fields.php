<?php
namespace Collective;

/**
 * Returns the choices on the page that is open.
 *
 *     isset(Action::fields(Actions::get('choose'), [], ['page' => 'reading'])['tone'])  →  true
 */
return function (array $things, array $values): array {
    return Choice::fields(is_string($values['page'] ?? null) ? $values['page'] : 'reading');
};
