<?php
namespace Collective;

// Visitors have it as soon as there is a place that has been opened for them
return ['title' => 'View', 'about' => 'Go somewhere, and choose how things are shown', 'icon' => 'eye', 'order' => 30, 'who' => ['member', 'visitor'],
    'isThere' => static fn (Menu $menu): bool => (bool) View::places(1)];
