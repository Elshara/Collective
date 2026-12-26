<?php
namespace Collective;

/**
 * Whether a network can run on this host: nothing that is needed is missing.
 *
 *     Checkup::isReady(['letters' => ['good', ''], 'pictures' => ['warn', '']])  →  true
 *     Checkup::isReady(['letters' => ['bad', '']])  →  false
 */
return function (array $found): bool {
    foreach ($found as $name => $result) { if ($result[0] === 'bad' && Checkups::find($name)?->isNeeded) { return false; } }
    return true;
};
