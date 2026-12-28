<?php
namespace Collective;

/**
 * Returns what has to be decided about a network, and whether that has been done. Afterwards nothing is asked by itself any more.
 *
 *     Setting::set('privacy', null);
 *     Reader::find('Actions/shape_network', 'open')([], [])  →  ['description' => false, 'privacy' => false, 'joining' => false]
 *     Action::run('shape_network', null, ['privacy' => 'everyone'], olivia());
 *     Reader::find('Actions/shape_network', 'open')([], [])  →  ['description' => false, 'privacy' => true, 'joining' => false]
 */
return function (array $ideas, array $given): array {
    $names = ['description', 'privacy', 'joining'];
    return array_combine($names, array_map(static fn ($name) => Setting::isSet($name), $names));
};
