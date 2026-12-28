<?php
namespace Collective;

return ['title' => 'Settings', 'icon' => 'settings', 'door' => 6, 'who' => ['member'], 'part' => 'settings', 'group' => '', 'order' => 1, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    return Page::overview($page, 'settings');
}];
