<?php
namespace Collective;

return ['title' => 'is before', 'order' => 20, 'takes' => 'time', 'sql' => '{has} < {wants}', 'suits' => ['time'], 'numeric' => true,
    'fits' => static fn ($has, $wants) => ($a = Time::of($has)) !== null && ($b = Time::of($wants)) !== null && $a < $b];
