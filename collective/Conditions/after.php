<?php
namespace Collective;

return ['title' => 'is after', 'order' => 21, 'takes' => 'time', 'sql' => '{has} > {wants}', 'suits' => ['time'], 'numeric' => true,
    'fits' => static fn ($has, $wants) => ($a = Time::of($has)) !== null && ($b = Time::of($wants)) !== null && $a > $b];
