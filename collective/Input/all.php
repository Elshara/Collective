<?php
namespace Collective;

/**
 * Returns everything that has been sent; fields of a form win over parameters of the address.
 *
 *     $_GET = ['a' => '1', 'b' => '2']; $_POST = ['a' => '3'];
 *     Input::all()  →  ['a' => '3', 'b' => '2']
 */
return function (): array {
    return $_POST + $_GET;
};
