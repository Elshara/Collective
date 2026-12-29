<?php
namespace Collective;

return ['title' => 'Local', 'about' => 'What can be done with the one thing that you are on. The key for menus, Shift with F10, the right button or a resting finger open the same, right there', 'icon' => 'mouse-pointer', 'order' => 20, 'who' => ['member', 'visitor'], 'isLocal' => true,
    'isThere' => static fn (Menu $menu): bool => $menu->isLocal(), 'doors' => [
    'open' => ['Go to it', 'arrow-right', 'Here, or in a tab of its own'],
    'edit' => ['Edit', 'pencil', 'Everything about it that can be changed, value by value'],
    'insert' => ['Insert', 'plus-square', 'What can stand on it, or in it'],
    'act' => ['Actions', 'zap', 'What can be done with it: its own buttons, and what everybody can do'],
    'share' => ['Share', 'share', 'Pass it on, invite somebody, copy its address, take it along'],
    'organise' => ['Organise', 'folder-tree', 'Where it stands, what becomes of it, and who looks after it with you'],
    'moderate' => ['Moderate', 'gavel', 'What those decide who look after the network'],
    'safety' => ['Safety', 'shield', 'Do not see it any more, or tell those who look after the network about it'],
    'list' => ['This list', 'list-filter', 'As what it is shown, in which order, only some of it, and many at once'],
    'page' => ['This page', 'layout', 'Its parts, and what it belongs to'],
    'known' => ['Information', 'info', 'Who, when, where and for whom; what has happened to it; the same for programs'],
    'more' => static fn (): array => [t('Everything else'), 'more', t('What can be done here besides your shortcuts')],
    'parts' => static fn (): array => [t('What stands on it'), 'layers', t('Each part with a menu of its own, also those that cannot be seen')],
    'part' => static fn (string $id, Menu $menu): ?array => ($part = Idea::get((int) $id)) && $menu->person->sees($part) ? [$part->headline(50), (string) $part->word()->icon] : null,
]];
