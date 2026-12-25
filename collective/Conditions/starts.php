<?php
namespace Collective;

return ['title' => 'starts with', 'order' => 7, 'sql' => "{has} LIKE {wants} ESCAPE '!'", 'pattern' => '{}%', 'suits' => ['text'],
    'fits' => static fn ($has, $wants) => (string) $wants !== '' && mb_stripos((string) $has, (string) $wants) === 0];
