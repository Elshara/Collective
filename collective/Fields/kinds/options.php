<?php
namespace Collective;

/**
 * Returns the kinds of ideas that people can post.
 *
 *     (new Field('offers', ['type' => 'kinds']))->options()['photo']  →  'Photos'
 */
return function (Field $field): array {
    return array_map(static fn ($kind) => $kind->called('Many'), Kind::used());
};
