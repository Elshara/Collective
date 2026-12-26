<?php
namespace Collective;

/**
 * Says how to open the file. It is named without its folder, so that the network can move to another place.
 *
 *     Databases::get('file')->settings([])  →  ['dsn' => 'sqlite:network.sqlite', 'user' => '', 'password' => '', 'prefix' => '']
 */
return function (array $values): array {
    return ['dsn' => 'sqlite:network.sqlite', 'user' => '', 'password' => '', 'prefix' => ''];
};
