<?php
namespace Collective;

return ['title' => 'Reading and language', 'about' => 'Light or dark, size of the letters, language, time zone', 'menu' => 'view/look', 'icon' => 'book-open', 'who' => ['member'], 'part' => 'settings', 'group' => 'How it looks', 'order' => 10,
    'show' => static fn (Page $page): Html => Page::choices($page, 'reading')];
