<?php
namespace Collective;

/**
 * A work of the browser: "run:print". Without scripts, it is not offered. Scripts/run.js does it.
 *
 *     [Entry::run(Menu::at('/'), 'print')['title'], Entry::run(Menu::at('/'), 'dance')]  →  ['Print', null]
 *
 * An address is that of what is meant: the idea on which somebody is, or the page.
 *
 *     $post = make('post', ['title' => 'Tea']);
 *     [str_ends_with(Entry::run(Menu::at('/posts')->with($post), 'copy')['with'], $post->url()), str_ends_with(Entry::run(Menu::at('/posts'), 'copy')['with'], '/posts')]  →  [true, true]
 */
return function (Menu $menu, string $name): ?array {
    $works = [
        'print' => [t('Print'), 'printer', t('or keep it as a PDF')],
        'copy' => [t('Copy the address'), 'link', ''],
        'tab' => [t('Open in a new tab'), 'external-link', ''],
        'find' => [t('Find a function'), 'search', t('by its words, wherever it is')],
        'keys' => [t('Keys'), 'keyboard', t('what can be done with them')],
        'full' => [t('Fill the screen'), 'maximize', ''],
        'native' => [t('The menu of the browser'), 'app-window', t('press the key for menus once more after this, or the right button')],
    ];
    if (! isset($works[$name])) { return null; }
    $meant = $menu->part ?? $menu->idea;
    $with = in_array($name, ['copy', 'tab'], true) ? ['with' => Request::origin() . ($meant ? $meant->url() : ($menu->of ?: '/'))] : [];
    return ['title' => $works[$name][0], 'icon' => $works[$name][1], 'says' => $works[$name][2], 'runs' => $name] + $with;
};
