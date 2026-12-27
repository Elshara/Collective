<?php
namespace Collective;

/**
 * Whatever is changed about a format that is there already counts at once. A new one is there when all of it has been said.
 *
 *     [Reader::find('Actions/shape', 'keeps')([], ['kind' => 'photo']), Reader::find('Actions/shape', 'keeps')([], [])]  →  [true, false]
 */
return function (array $ideas, array $given): bool {
    return is_string($given['kind'] ?? null) && Kinds::exists($given['kind']);
};
