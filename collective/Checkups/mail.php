<?php
namespace Collective;

return ['title' => 'E-mail', 'icon' => 'mail', 'order' => 4, 'do' => static function (): array {
    $waiting = \Collective_Mailer::waiting();
    $failed = (int) Db::value('SELECT COUNT(*) FROM {mail_queue} WHERE attempts >= 3 AND sent = 0');
    if ($failed) { return ['bad', Text::count($failed, 'One e-mail could not be sent.', '{n} e-mails could not be sent.') . ' ' . (string) Db::value('SELECT last_error FROM {mail_queue} WHERE attempts >= 3 AND sent = 0 ORDER BY id DESC LIMIT 1')]; }
    return ['good', $waiting ? Text::count($waiting, 'One e-mail is on its way.', '{n} e-mails are on their way.') : t('Nothing is waiting.')];
}];
