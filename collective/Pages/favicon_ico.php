<?php
namespace Collective;

/** The icon at the place where old programs look for it. The format may contain a PNG picture as it is. */
return ['title' => 'Icon', 'at' => 'favicon.ico', 'isData' => true, 'open' => true, 'starts' => false, 'keep' => 86400, 'type' => 'image/x-icon', 'show' => static function (Page $page): string {
    $png = Picture::icon(48);
    return pack('vvv', 0, 1, 1) . pack('CCCCvvVV', 48, 48, 0, 0, 1, 32, strlen($png), 22) . $png;
}];
