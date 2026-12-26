<?php
namespace Collective;

return ['title' => 'Secure connection', 'icon' => 'shield-check', 'order' => 12, 'do' => static fn (): array => Request::isSecure() ? ['good', t('Everything travels encrypted (https).')]
    : ['warn', t('The network does not use https. Passwords can be read on the way, search engines rank it lower, and the app and notices on phones do not work yet.'), Host::says('certificate'), ['/do/secure', t('Switch to https')]]];
