<?php
namespace Collective;

/**
 * Checks one thing again and keeps the result, without news for the owner: it is the owner who has just changed it.
 *
 *     Setting::set('owner', 'olivia'); Person::forgetRoles();
 *     Checkup::watch(['mail' => ['warn', 'Something.', '', []]]);
 *     Checkup::note('mail');
 *     Checkup::watch(['mail' => Checkup::last()['mail']]);
 *     count(Notice::of(olivia()))  →  0
 */
return function (string $name): void {
    $last = Checkup::last();
    if (! isset($last[$name])) { return; }
    $word = Checkups::get($name);
    $last[$name] = $word->do($word) + ['good', '', '', []];
    \Collective_Settings::setText('checkups', json_encode($last, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
};
