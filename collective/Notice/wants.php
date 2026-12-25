<?php
namespace Collective;

/**
 * Returns how a person wants to be told about something: on the network, on the phone, and by e-mail now, once a day or
 * never.
 *
 *     Notice::wants(ada(), 'reply')  →  ['site' => true, 'push' => true, 'mail' => 'now']
 *     $ada = ada(); $ada->notices = ['reply' => ['mail' => 'never']];
 *     Notice::wants($ada, 'reply')['mail']  →  'never'
 */
return function (Person $person, string $type): array {
    $notice = Notices::get($type);
    $own = (array) ($person->notices[$type] ?? []);
    $wants = ['site' => (bool) ($own['site'] ?? $notice->site), 'push' => (bool) ($own['push'] ?? $notice->push), 'mail' => (string) ($own['mail'] ?? $notice->mail)];
    if ($notice->required) { $wants['site'] = true; }
    if ($person->notices['mail'] ?? '') { $wants['mail'] = $wants['mail'] === 'never' ? 'never' : (string) $person->notices['mail']; } // one choice for all e-mails
    return $wants;
};
