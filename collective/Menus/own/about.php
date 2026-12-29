<?php
namespace Collective;

// What somebody has put together, see Toolbar. It is no menu of its own: each toolbar opens where it stands, or inside of another one
$toolbar = static fn (string $rest): ?Idea => ($one = Idea::get((int) $rest)) && $one->kind === 'toolbar' && Person::current()->sees($one) ? $one : null;
return ['title' => 'Your own', 'about' => 'What you have put together yourself', 'icon' => 'panel-top', 'order' => 91, 'isInner' => true, 'who' => ['member', 'visitor'], 'doors' => [
    'menu' => static fn (string $rest): ?array => ($one = $toolbar($rest)) ? [$one->headline(60), (string) ($one->icon ?: 'panel-top'), ''] : null,
    'change' => static fn (string $rest): ?array => ($one = $toolbar($rest)) && Person::current()->may('edit', $one) ? [t('Change “{title}”', ['title' => $one->headline(60)]), 'settings', t('What stands in it, its name, its place')] : null,
    'keys' => ['Keys', 'keyboard', 'Every function that has a key'],
    'what' => static fn (string $rest, Menu $menu): ?array => ($entry = $menu->what === '' ? null : $menu->entry($menu->what)) ? [$entry['title'], $entry['icon'] ?? '', $entry['says'] ?? ''] : null,
    'into' => static fn (string $rest, Menu $menu): ?array => Person::current()->id && ($what = $menu->what ?: $menu->thing()) !== '' && ($title = $menu->means($what)) !== null ? [t('Put “{title}” into a toolbar', ['title' => $title]), 'panel-top', t('Then it is one step away from everywhere')] : null,
    'put' => static fn (string $rest, Menu $menu): ?array => Person::current()->id && $menu->what !== '' && ($title = $menu->means($menu->what)) !== null ? [$title, 'panel-top', t('What it does, and where it can be put')] : null,
]];
