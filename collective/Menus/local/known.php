<?php
namespace Collective;

/**
 * What is known about the thing that somebody is on: its details, what has happened to it, and the same for a terminal or a program. By keyboard, this is also the way
 * to the menu of the browser.
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Person::current(ada());
 *     array_column(Menu::at($post->url())->holds('local/known'), 'title')  →  ['Details', 'What has happened to it', 'The same in a terminal or a program', 'The menu of the browser']
 *     Person::current(ben());
 *     in_array('What has happened to it', array_column(Menu::at($post->url())->holds('local/known'), 'title'), true)  →  false
 */
return function (Menu $menu): array {
    $isMeant = (bool) ($menu->part ?? $menu->idea);
    $of = static fn (string $page): string => $isMeant ? "at:/$page?about={idea}" : "at:/$page" . ($menu->of === '' ? '' : '?of=' . rawurlencode($menu->of));
    return [
        $isMeant || $menu->list ? $menu->entry($of('details'), ['title' => t('Details'), 'icon' => 'info']) : null,
        $isMeant && $menu->person->may('look_back', $menu->part ?? $menu->idea) ? 'at:/history?idea={idea}' : null,
        $menu->entry($of('same'), ['icon' => 'code']),
        'run:native',
    ];
};
