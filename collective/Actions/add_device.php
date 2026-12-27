<?php
namespace Collective;

/** The browser has allowed notices: from now on, they are sent to this device. */
return ['title' => 'Tell me on this device', 'inPerson' => true, 'said' => 'This device tells you what is new', 'icon' => 'smartphone', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'takes' => ['endpoint', 'p256dh', 'auth'], 'limit' => [20, 3600],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $session = \Collective_Session::current();
        $endpoint = (string) (is_string($values['endpoint'] ?? null) ? $values['endpoint'] : '');
        if ($session === '' || ! str_starts_with($endpoint, 'https://') || strlen($endpoint) > 1000 || strlen(Crypto::decode((string) ($values['p256dh'] ?? ''))) !== 65 || strlen(Crypto::decode((string) ($values['auth'] ?? ''))) !== 16) { throw new Problem(t('This browser has not given what is needed for notices.')); }
        Push::add($person, $session, $values, Push::browser((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')));
        $outcome->go = '/settings/notices';
    }];
