<?php
namespace Collective;

/**
 * Returns the address of the network as the browser knows it.
 *
 *     Install::address()  →  'https://network.example'
 */
return function (): string {
    return (Request::sentSecurely() ? 'https://' : 'http://') . Request::sentHost();
};
