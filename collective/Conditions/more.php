<?php
namespace Collective;

return ['title' => 'is more than', 'order' => 10, 'takes' => 'number', 'sql' => '{has} > {wants}', 'suits' => ['number'], 'numeric' => true, 'fits' => static fn ($has, $wants) => is_numeric($has) && is_numeric($wants) && $has > $wants];
