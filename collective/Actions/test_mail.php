<?php
namespace Collective;

return ['title' => 'Send me an e-mail', 'said' => 'Sent', 'icon' => 'mail', 'isFinal' => true, 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true, 'limit' => [10, 3600],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $email = (string) ($person->account()['email'] ?? '');
        $problem = \Collective_Mailer::sendNow($email, t('It works'), t('This is a test from {network}. If you can read it, e-mail works.', ['network' => (string) Setting::get('name')]));
        if ($problem !== null) { throw new Problem(t('It could not be sent: {reason}', ['reason' => $problem])); }
        \Collective_Settings::set('mail.tested', (string) time());
        $outcome->message = t('It has been sent to {address}. Please also look among the unwanted e-mails.', ['address' => $email]);
        $outcome->go = '/manage/system';
    }];
