<?php
namespace Collective;

/**
 * Checks everything, keeps the results, and tells the owner what has changed since the last time.
 *
 *     Setting::set('owner', 'olivia'); Person::forgetRoles();
 *     Checkup::watch(['mail' => ['good', 'Fine.', '', []], 'errors' => ['good', '', '', []]]);
 *     count(Notice::of(olivia()))  →  0
 *     Checkup::watch(['mail' => ['bad', 'No e-mail can be sent.', '', []], 'errors' => ['warn', 'Something.', '', []]]);
 *     Notice::text(Notice::of(olivia())[0])  →  'E-mail: No e-mail can be sent.'
 *     Checkup::watch(['mail' => ['good', 'Fine.', '', []]]);
 *     Notice::text(Notice::of(olivia())[0])  →  'E-mail works again.'
 *     Checkup::last()['mail'][0]  →  'good'
 */
return function (?array $found = null): void {
    $last = Checkup::last();
    $found ??= Checkup::all('all');
    \Collective_Settings::setText('checkups', json_encode($found, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $owner = Person::of((string) Setting::get('owner'));
    if (! $owner) { return; }
    foreach ($found as $name => [$state, $text]) {
        $word = Checkups::get($name);
        $before = $last[$name][0] ?? null;
        if (! $word->isWatched || $before === null || ($before === 'good') === ($state === 'good')) { continue; }
        Notice::send($owner, 'checkup', null, null, ['title' => $word->title, 'message' => $state === 'good' ? '' : $text]);
    }
};
