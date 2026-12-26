<?php
namespace Collective;

return ['title' => 'Encryption', 'icon' => 'key', 'group' => 'host', 'order' => 3, 'before' => true, 'isNeeded' => true, 'parts' => ['openssl', 'sodium'], 'gives' => 'Secrets are kept encrypted, and messages to other networks are signed.', 'do' => static function (Word $word): array {
    if (! Host::lacks('openssl')) { return ['good', t((string) $word->gives)]; }
    $how = Host::says('part', ['name' => 'openssl']);
    return ! Host::lacks('sodium') ? ['warn', t('Secrets are kept encrypted. Notices on phones and signed messages to other networks do not work yet.'), $how] : ['bad', t('The network cannot run without this, because it could not keep secrets.'), $how];
}];
