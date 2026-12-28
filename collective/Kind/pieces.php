<?php
namespace Collective;

/**
 * Returns what can be made to stand on a page: name => Word. Everything else that exists can stand there as well: the page points to it.
 *
 *     array_slice(array_keys(Kind::pieces()), 0, 2)  →  ['text', 'view']
 */
return function (): array {
    return array_filter(array_intersect_key(Kinds::all(), array_flip((array) Kinds::get('page')->holds)), static fn ($kind) => $kind->on !== false);
};
