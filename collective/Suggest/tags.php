<?php
namespace Collective;

/**
 * Returns the tags that have been used most in the last weeks.
 *
 *     make('post', ['tags' => ['roses', 'snow']], ada()); make('post', ['tags' => ['roses']], ben());
 *     Suggest::tags()  →  ['roses', 'snow']
 */
return function (int $most = 12, int $days = 30): array {
    return array_map('strval', array_keys((new Find(['where' => [['published', 'more', time() - $days * 86400]]]))->groups('tags', $most)));
};
