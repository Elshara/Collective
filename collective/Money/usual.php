<?php
namespace Collective;

/**
 * Returns the code of the currency that the network uses unless people choose another one.
 *
 *     Money::usual()  →  'USD'
 */
return function (): string {
    return (string) Setting::get('currency', 'USD');
};
