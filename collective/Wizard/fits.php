<?php
namespace Collective;

/**
 * Returns whether these fields are asked one by one: always, unless there is nothing to ask, or a line in a page asks for one thing
 * and stays there.
 *
 *     Wizard::fits(Action::fields(Actions::get('report'), []))  →  true
 *     Wizard::fits(Action::fields(Actions::get('report'), []), ['puts' => '#talk-5'])  →  false
 *     Wizard::fits([])  →  false
 */
return function (array $fields, array $look = []): bool {
    return empty($look['puts']) && empty($look['avatar']) && empty($look['plain']) && (bool) array_filter($fields, static fn ($field) => ! $field->computed && ! $field->type()->is('hidden'));
};
