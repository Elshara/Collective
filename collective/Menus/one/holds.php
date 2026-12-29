<?php
namespace Collective;

/**
 * Everything that can be done with one idea, whether it is open or stands in a list: this is what the button "More" shows, and the right button of the mouse.
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Person::current(ada());
 *     $titles = array_column(array_filter(Menu::at($post->url())->holds('one'), 'is_array'), 'title');
 *     [$titles[0], in_array('Pin', $titles), in_array('Delete', $titles), in_array('Copy the address', $titles)]  →  ['Open', true, true, true]
 *     Person::current(ben());
 *     $titles = array_column(array_filter(Menu::at($post->url())->holds('one'), 'is_array'), 'title');
 *     [in_array('Follow', $titles), in_array('Report', $titles), in_array('Delete', $titles)]  →  [true, true, false]
 */
return function (Menu $menu): array {
    $idea = $menu->part ?? $menu->idea;
    if (! $idea) { return []; }
    return [
        $menu->part ? null : $menu->entry("idea:$idea->id", ['title' => t('Open'), 'icon' => 'arrow-right']),
        $menu->part ? $menu->entry('deed:edit') : 'menu:edit/values',
        $menu->part && $idea->place === $menu->idea?->id ? 'deed:edit?step=width' : null,
        '-', ...$menu->buttons(), ...$menu->deeds(['use', 'make', 'members', 'people', 'react']),
        '-', ...$menu->deeds(['manage'], ['edit', 'delete']),
        '-', ['title' => t('Copy the address'), 'icon' => 'link', 'runs' => 'copy', 'with' => Request::origin() . $idea->url()],
        $menu->past(),
        $menu->entry('at:/same?about={idea}', ['title' => t('The same in a terminal or a program'), 'icon' => 'code']),
        '-', ...$menu->deeds(['moderate', 'safety']), 'deed:delete',
    ];
};
