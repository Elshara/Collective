<?php
namespace Collective;

/**
 * Returns the name of the file for a person, or for a thing that several people look at. Nobody can guess it.
 *
 *     Pulse::file('person 5') === Pulse::file('person 5')  →  true
 *     strlen(Pulse::file('person 5'))  →  32
 *     Pulse::file('person 5') === Pulse::file('person 6')  →  false
 */
return function (string $about): string {
    return substr(hash_hmac('sha256', "pulse $about", Config::key('pulse')), 0, 32);
};
