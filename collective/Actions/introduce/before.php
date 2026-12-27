<?php
namespace Collective;

/**
 * What somebody has said about oneself so far.
 *
 *     Person::current(ada());
 *     Actions::get('introduce')->before([])['title']  →  'Ada'
 */
return function (array $ideas): array {
    return Person::current()->values();
};
