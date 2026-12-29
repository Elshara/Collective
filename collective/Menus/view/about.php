<?php
return ['title' => 'View', 'about' => 'Go somewhere, look through what there is, and choose how it looks', 'icon' => 'eye', 'order' => 30, 'who' => ['member', 'visitor'],
    'isThere' => static fn (\Collective\Menu $menu): bool => (bool) \Collective\View::places(1), 'doors' => [
    'places' => ['Go to', 'compass', 'The first page, your own, and the pages and spaces that there are'],
    'lists' => ['Browse', 'list', 'Everything of one kind, such as all photos, and the lists that somebody has built'],
    'look' => ['Look', 'paintbrush', 'Light or dark, the size of the letters, your language: only you see it like this'],
]];
