<?php
namespace Collective;

return ['title' => 'is', 'order' => 1, 'sql' => '{has} = {wants}', 'suits' => ['text', 'number', 'list', 'yes', 'time'],
    'fits' => static fn ($has, $wants) => is_numeric($has) && is_numeric($wants) ? (float) $has === (float) $wants : mb_strtolower((string) (is_scalar($has) ? $has : '')) === mb_strtolower((string) (is_scalar($wants) ? $wants : ''))];
