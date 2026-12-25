<?php
namespace Collective;

return ['title' => 'is one of', 'order' => 3, 'takes' => 'values', 'sql' => '{has} IN ({wants})', 'suits' => ['text', 'number', 'list'],
    'fits' => static fn ($has, $wants) => in_array(mb_strtolower((string) (is_scalar($has) ? $has : '')), array_map(static fn ($one) => mb_strtolower(trim((string) $one)), is_array($wants) ? $wants : explode(',', (string) $wants)), true)];
