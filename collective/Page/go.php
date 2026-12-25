<?php
namespace Collective;

/**
 * Sends the person on to another page. Pages return what this returns: nothing.
 *
 *     $page = Page::find('/');
 *     $page->go('/photos', 301)  →  null
 *     [$page->goes, $page->status]  →  ['/photos', 301]
 */
return function (Page $page, string $address, int $status = 303): mixed {
    $page->goes = $address;
    $page->status = $status;
    return null;
};
