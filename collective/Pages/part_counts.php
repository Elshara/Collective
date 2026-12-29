<?php
namespace Collective;

/** What is new for me, for the numbers in the menus. */
return ['title' => 'New for me', 'isData' => true, 'who' => ['member'], 'show' => static function (Page $page): array {
    $new = Person::current()->waits();
    return $new + ['all' => array_sum($new)];
}];
