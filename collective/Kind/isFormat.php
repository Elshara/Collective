<?php
namespace Collective;

/**
 * Returns whether a kind is a format: something in which people save what they add, and that a network can take or put away.
 *
 *     array_map(static fn ($name) => Kind::isFormat(Kinds::get($name)), ['photo', 'event', 'space', 'person', 'comment', 'page'])  →  [true, true, true, false, false, false]
 */
return function (Word $kind): bool {
    return $kind->isFormat ?? in_array($kind->group, ['content', 'moment'], true);
};
