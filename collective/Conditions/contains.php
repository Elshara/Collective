<?php
namespace Collective;

return ['title' => 'contains', 'order' => 5, 'sql' => "{has} LIKE {wants} ESCAPE '!'", 'like' => 'any', 'pattern' => '%{}%', 'suits' => ['text', 'list'],
    'fits' => static fn ($has, $wants) => (string) $wants !== '' && mb_stripos((string) $has, (string) $wants) !== false];
