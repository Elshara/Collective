<?php
namespace Collective;

/**
 * Returns where a menu stands today that somebody has put into a toolbar when it stood elsewhere. All other names stay as they are.
 *
 *     [Menu::moved('menu:edit'), Menu::moved('menu:edit/part/5'), Menu::moved('menu:actions/buttons')]  →  ['menu:local/edit', 'menu:local/part/5', 'menu:build/things/action']
 *     [Menu::moved('menu:format/one/recipe'), Menu::moved('menu:file/example'), Menu::moved('menu:file/example/forum')]  →  ['menu:build/format/recipe', 'menu:build/examples', 'menu:build/example/forum']
 *     [Menu::moved('menu:file/new'), Menu::moved('page:search'), Menu::moved('-')]  →  ['menu:file/new', 'page:search', '-']
 *
 * Whoever has built with a menu finds one there that exists:
 *
 *     Person::current(olivia()); $menu = Menu::at(make('post')->url());
 *     $names = ['add', 'one', 'edit', 'edit/parts', 'edit/values', 'insert', 'actions', 'actions/buttons', 'format', 'format/others', 'format/one/post', 'format/questions/post', 'format/buttons/post', 'view/toolbars', 'file/question', 'file/example', 'file/example/forum', 'settings/you', 'settings/all', 'settings/mail', 'settings/page/network', 'settings/page/safety', 'settings/page/money', 'settings/page/connections'];
 *     array_values(array_filter($names, static fn ($name) => ! $menu->entry(Menu::moved("menu:$name")) || Menu::moved("menu:$name") === "menu:$name"))  →  []
 */
return function (string $what): string {
    if (! str_starts_with($what, 'menu:')) { return $what; }
    $moved = [
        'add' => 'file/new', 'one' => 'local', 'file/question' => 'build/formats', 'file/example' => 'build/examples', 'view/toolbars' => 'build/things/toolbar',
        'edit' => 'local/edit', 'edit/values' => 'local/edit', 'edit/parts' => 'local/parts', 'insert' => 'local/insert', 'actions' => 'local/act', 'actions/buttons' => 'build/things/action',
        'format' => 'build/formats', 'format/others' => 'build/formats',
        'settings/you' => 'settings/mine', 'settings/all' => 'settings/network', 'settings/mail' => 'settings/server', 'settings/page/network' => 'settings/network', 'settings/page/safety' => 'settings/network', 'settings/page/money' => 'settings/money', 'settings/page/connections' => 'settings/connections',
    ];
    $name = substr($what, 5);
    $parts = ['~^edit/part/~' => 'local/part/', '~^file/example/~' => 'build/example/', '~^format/(one|buttons)/~' => 'build/format/', '~^format/questions/~' => 'build/questions/'];
    return 'menu:' . ($moved[$name] ?? preg_replace(array_keys($parts), $parts, $name));
};
