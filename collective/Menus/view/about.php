<?php
namespace Collective;

// Visitors have it as soon as there is a place that has been opened for them
return ['title' => 'View', 'about' => 'Go somewhere, and choose how things are shown', 'icon' => 'eye', 'order' => 30, 'who' => ['member', 'visitor'],
    'doors' => ['places' => ['Go to', 'compass', 'the pages and lists that there are'], 'toolbars' => ['Toolbars', 'panel-top', 'rows and menus that you have put together yourself']],
    'isThere' => static fn (Menu $menu): bool => (bool) View::places(1)];
