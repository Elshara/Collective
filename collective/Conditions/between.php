<?php
namespace Collective;

return ['title' => 'is between', 'order' => 12, 'takes' => 'two', 'sql' => '{has} BETWEEN {wants} AND {wants}', 'suits' => ['number', 'time'], 'numeric' => true,
    'fits' => static function ($has, $wants) {
        [$least, $most] = array_values((array) $wants) + [null, null];
        $of = static fn ($x) => is_numeric($x) ? (float) $x : (is_string($x) && ($time = Time::read($x)) !== null ? (float) $time : null);
        return $of($has) !== null && $of($least) !== null && $of($most) !== null && $of($has) >= $of($least) && $of($has) <= $of($most);
    }];
