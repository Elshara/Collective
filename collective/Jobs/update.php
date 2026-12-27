<?php
namespace Collective;

return ['title' => 'Looks for a new version of the program', 'every' => 300, 'do' => static function (array $data): void { Version::look($data['now'] ?? null); }];
