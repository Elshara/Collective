<?php
namespace Collective;

return ['title' => 'Reading and language', 'about' => 'Light or dark, size of the letters, language, time zone', 'icon' => 'book-open', 'who' => ['member'], 'part' => 'settings', 'level' => 'person', 'group' => 'How it looks', 'order' => 10,
    'show' => static fn (Page $page): Html => Page::choices($page, 'reading')];
