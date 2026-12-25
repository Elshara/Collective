<?php
namespace Collective;

/**
 * Returns whether something listens to an action: an automation, a webhook, a bridge or another network. If nothing does,
 * no work is planned.
 *
 *     Happening::matters('view')  →  false
 */
return function (string $action): bool {
    foreach (Reader::names('Listeners') as $name) { if (Listeners::get($name)->hears($action)) { return true; } }
    return false;
};
