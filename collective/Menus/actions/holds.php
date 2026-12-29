<?php
namespace Collective;

/**
 * What can be done with what is open: the buttons that somebody has built come first. Below stand the buttons of the network, and what connects it with others.
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Person::current(ben());
 *     $actions = Menu::at($post->url())->holds('actions');
 *     [$actions[0]['group'], in_array('Follow', array_column($actions[0]['holds'], 'title'))]  →  ['Tea', true]
 *     Menu::at('/posts')->holds('actions')[0]['isOff']  →  true
 */
return function (Menu $menu): array {
    $idea = $menu->part ?? $menu->idea;
    $deeds = $idea ? [...$menu->buttons(), '-', ...$menu->deeds(['use', 'react']), '-', ...$menu->deeds(['members', 'people', 'make']), '-', ...$menu->deeds(['moderate', 'safety'])] : [];
    $kind = $menu->kind();
    return [
        array_filter($deeds, 'is_array') ? ['group' => $idea->headline(40), 'holds' => $deeds] : ['title' => t('Nothing is open with which something could be done'), 'icon' => 'info', 'says' => t('Open an idea, a person or a space: then everything that you can do with it stands here.'), 'isOff' => true],
        '-', $menu->person->may('shape') ? $menu->entry('add:action' . ($kind ? "?kinds=$kind->name" : ''), ['title' => t('New button'), 'says' => t('something of your own that people can press')]) : null,
        ['title' => t('Buttons'), 'icon' => 'mouse-pointer-click', 'branch' => 'actions/buttons'],
        '-', ...$menu->pages('actions'),
        $menu->entry('at:/same' . ($idea ? "?about=$idea->id" : ($menu->of !== '' ? '?of=' . rawurlencode($menu->of) : '')), ['title' => t('The same in a terminal or a program'), 'icon' => 'code']),
    ];
};
