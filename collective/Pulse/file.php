<?php
namespace Collective;

/**
 * Returns the name of the file for a person, or for a thing that several people look at. Nobody can guess it.
 *
 *     Pulse::file(5) === Pulse::file(5)  →  true
 *     strlen(Pulse::file(5))  →  32
 *     Pulse::file(5) === Pulse::file(6)  →  false
 */
return function (int $id): string {
    return substr(hash_hmac('sha256', "pulse thing $id", Config::key('pulse')), 0, 32);
};
