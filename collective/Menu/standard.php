<?php
namespace Collective;

/**
 * Returns the menus at the top into which somebody can put what they have built, as words, in their order. The local menu is about the thing that one is on, so what stands
 * there is said by the things themselves.
 *
 *     array_keys(Menu::standard())  →  ['file', 'view', 'build', 'people', 'settings', 'help']
 */
return static function (): array {
    $menus = array_filter(Menus::all(), static fn ($menu) => $menu->name !== 'any' && ! $menu->isInner && ! $menu->isLocal && in_array('member', (array) $menu->who, true));
    uasort($menus, static fn ($a, $b) => $a->order <=> $b->order);
    return $menus;
};
