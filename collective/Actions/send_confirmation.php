<?php
namespace Collective;

return ['title' => 'Send the link again', 'inPerson' => true, 'said' => 'Sent', 'icon' => 'mail', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'limit' => [3, 3600],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $email = (string) ($person->account()['email'] ?? '');
        Account::letter($email, t('Please confirm your address'), [t('Hello {name},', ['name' => $person->title]), t('please confirm that this is your address.')], t('Confirm the address'), Account::key('confirm address', $person->name, '/settings/account', 7 * 86400, $email));
        $outcome->go = '/settings/account';
    }];
