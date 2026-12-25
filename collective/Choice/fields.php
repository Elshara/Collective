<?php
namespace Collective;

/**
 * Returns the choices on one page of the settings, as fields.
 *
 *     array_keys(Choice::fields('privacy'))  →  ['audience', 'hidden', 'quiet', 'alone', 'allows']
 */
return function (string $page): array {
    $facts = [];
    foreach (Choices::all() as $name => $word) { if ($word->page === $page) { $facts[$name] = $word->facts + ['order' => $word->order, 'type' => $word->type]; } }
    return Field::list($facts);
};
