<?php
namespace Collective;

/**
 * Returns whether one of these actions has happened. Some actions count as another one as well: whoever fills in a
 * sentence has posted something, so everything that follows a post follows here, too (the fact "counts_as").
 *
 *     [Happening::heard('publish', ['publish', 'edit']), Happening::heard('like', ['publish', 'edit'])]  →  [true, false]
 *     [Happening::heard('fill_in', ['publish']), Happening::heard('fill_in', 'fill_in'), Happening::heard('unknown', 'publish')]  →  [true, true, false]
 */
return fn (string $action, array|string $actions): bool => (bool) array_intersect([$action, ...(array) Actions::find($action)?->counts_as], (array) $actions);
