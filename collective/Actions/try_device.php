<?php
namespace Collective;

/** Sends a notice to all devices of the person at once, so that they see whether it works. */
return ['title' => 'Try it out', 'inPerson' => true, 'icon' => 'bell', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'limit' => [10, 600],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $sent = 0;
        foreach (Push::devices($person) as $device) { $sent += (int) Push::send($device, ['title' => t('It works'), 'text' => t('This is how you hear from {network}.', ['network' => (string) Setting::get('name')]), 'url' => '/notices', 'icon' => '/icon?size=192', 'tag' => 'try']); }
        if (! $sent) { throw new Problem(t('The notice could not be sent. Switch notices off and on again on this device.')); }
        $outcome->message = Text::count($sent, 'Sent to one device', 'Sent to {n} devices');
        $outcome->go = '/settings/notices';
    }];
