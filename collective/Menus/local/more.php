<?php
namespace Collective;

/** Everything that can be done with what one is on, for those who want to see only their shortcuts at first. */
return function (Menu $menu): array {
    $shortcuts = array_merge(...array_map(static fn ($one) => Toolbar::entries($one, $menu), Toolbar::at($menu, 'local')));
    return $menu->without($menu->groups('local'), array_map($menu->key(...), array_filter($shortcuts, 'is_array')));
};
