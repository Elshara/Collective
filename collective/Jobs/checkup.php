<?php
namespace Collective;

return ['title' => 'Checks the host and the network, and tells the owner what has changed', 'every' => 86400, 'do' => static function (array $data): void { Checkup::watch(); }];
