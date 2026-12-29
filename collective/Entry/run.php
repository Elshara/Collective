<?php
namespace Collective;

/**
 * A work of the browser: "run:print". Without scripts, it is not offered. Scripts/run.js does it.
 *
 *     [Entry::run(Menu::at('/'), 'print')['title'], Entry::run(Menu::at('/'), 'dance')]  →  ['Print', null]
 */
return function (Menu $menu, string $name): ?array {
    $works = [
        'print' => [t('Print'), 'printer', t('or keep it as a PDF')],
        'copy' => [t('Copy the address'), 'link', ''],
        'find' => [t('Find a function'), 'search', t('by its words, wherever it is')],
        'keys' => [t('Keys'), 'keyboard', t('what can be done with them')],
        'full' => [t('Fill the screen'), 'maximize', ''],
    ];
    return isset($works[$name]) ? ['title' => $works[$name][0], 'icon' => $works[$name][1], 'says' => $works[$name][2], 'runs' => $name] : null;
};
