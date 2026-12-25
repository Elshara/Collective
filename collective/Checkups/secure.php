<?php
namespace Collective;

return ['title' => 'Secure connection', 'icon' => 'lock', 'order' => 6, 'do' => static fn (): array => Request::isSecure() ? ['good', 'HTTPS'] : ['warn', t('The network does not use HTTPS. Your host offers certificates, mostly for free. Without it, passwords can be read on the way, and the app and notices on phones do not work.')]];
