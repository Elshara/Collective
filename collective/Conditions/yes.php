<?php
namespace Collective;

return ['title' => 'yes', 'order' => 32, 'takes' => '', 'sql' => '{has} = 1', 'numeric' => true, 'suits' => ['yes'], 'fits' => static fn ($has) => (bool) $has && $has !== '0'];
