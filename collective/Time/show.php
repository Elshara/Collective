<?php
namespace Collective;

/**
 * Shows a time in words; the exact time appears when somebody points at it, and programs can read it.
 *
 *     Time::show(0, 60)  →  '<time datetime="1970-01-01T00:00:00Z" title="1 January 1970, 00:00">a minute ago</time>'
 */
return function (int $time, ?int $now = null): Html {
    return Html::time(['datetime' => Time::iso($time), 'title' => Time::date($time)], Time::ago($time, $now));
};
