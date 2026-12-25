<?php
namespace Collective;

/**
 * Keeps what differs from "everyone".
 *
 *     (new Field('allows', ['type' => 'allowances']))->read(['write' => 'friends', 'like' => 'everyone', 'delete' => 'nobody'])  →  ['write' => 'friends']
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    $own = [];
    foreach ((array) $sent as $name => $who) { if (is_string($name) && Actions::find($name)?->choice && in_array($who, ['followers', 'friends', 'place', 'nobody'], true)) { $own[$name] = $who; } }
    return $own ?: null;
};
