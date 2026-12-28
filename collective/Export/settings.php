<?php
namespace Collective;

/**
 * Returns what has been set for the network, for another one that is to look and work the same. To whom it belongs, and what
 * has to stay secret, is not in it.
 *
 *     Setting::set('name', 'Garden'); Setting::set('owner', 'olivia');
 *     Export::settings()  →  ['name' => 'Garden', 'privacy' => 'everyone']
 */
return static function (): array {
    $set = [];
    foreach (Settings::all() as $name => $word) {
        if ($name === 'any' || in_array($name, ['owner', 'edition'], true) || $word->type === 'secret' || ! Setting::isSet($name)) { continue; }
        $set[$name] = Setting::get($name);
    }
    return $set;
};
