<?php
namespace Collective;

return ['title' => 'is in the last … days', 'order' => 22, 'takes' => 'days', 'sql' => '({has} >= {now} - 86400 * {wants} AND {has} <= {now})', 'suits' => ['time'], 'numeric' => true,
    'fits' => static fn ($has, $wants) => ($time = Time::of($has)) !== null && $time <= time() && $time >= time() - 86400 * (float) $wants];
