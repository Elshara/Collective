<?php
namespace Collective;

return ['title' => 'E-mail', 'icon' => 'mail', 'order' => 13, 'do' => static function (): array {
    $settings = ['/do/set_mail', t('Settings for e-mail')];
    $how = t('Create an e-mail address in the panel of your host, and enter its mail server here.');
    if (! function_exists('mail') && Config::get('mail.transport', 'mail') === 'mail') { return ['bad', t('This host does not send e-mail by itself, so nobody can get a new password.'), $how, $settings]; }
    $failed = (int) Db::value('SELECT COUNT(*) FROM {mail_queue} WHERE (attempts >= 3 AND sent = 0 OR sent < 0) AND created > ?', [time() - 172800]);
    if ($failed) { return ['bad', Text::count($failed, 'One e-mail could not be sent.', '{n} e-mails could not be sent.') . ' ' . t('The reason: {reason}', ['reason' => (string) Db::value('SELECT last_error FROM {mail_queue} WHERE last_error IS NOT NULL ORDER BY id DESC LIMIT 1')]), $how, $settings]; }
    $waiting = \Collective_Mailer::waiting();
    return ['good', $waiting ? Text::count($waiting, 'One e-mail is on its way.', '{n} e-mails are on their way.') : t('E-mails are sent from {address}.', ['address' => \Collective_Mailer::sender()]), '', $settings];
}];
