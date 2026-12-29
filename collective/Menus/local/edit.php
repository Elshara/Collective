<?php
namespace Collective;

/**
 * Everything about an idea that can be changed: all of it step by step, or one value alone. Yes and no, and a few answers to choose from, are changed right in the
 * menu; everything else asks its question. What is needed rarely is behind "Rarely needed", and what stands on a page has a menu of its own.
 *
 *     $post = make('post', ['title' => 'Tea', 'text' => 'It is hot.'], ada());
 *     Person::current(ada());
 *     array_column(array_filter(Menu::at($post->url())->holds('local/edit'), 'is_array'), 'title')  →  ['Step by step', 'Text', 'Pictures, videos and files', 'Tags', 'Who can see it?', 'Rarely needed']
 *     Person::current(ben());
 *     Menu::at($post->url())->holds('local/edit')  →  []
 *
 * Where something stands is changed by moving it: that is in "Organise".
 *
 *     Person::current(ada());
 *     in_array('place', array_map(fn ($one) => substr($one['key'], -5), Menu::at($post->url())->holds('local/edit')[6]['holds']), true)  →  false
 */
return function (Menu $menu): array {
    $idea = $menu->part ?? $menu->idea;
    if (! $idea || ! Action::fits(Actions::get('edit'), $idea, $menu->person)) { return []; }
    $values = array_diff_key(Action::values(Actions::get('edit'), $idea), $menu->entry('deed:move') ? ['place' => 0] : []);
    $rare = array_filter($values, static fn ($one) => ! empty($one['isRare']));
    return [
        $menu->entry('deed:edit', ['title' => t('Step by step'), 'icon' => 'list-ordered']), '-',
        ...array_values(array_diff_key($values, $rare)), ['title' => t('Rarely needed'), 'icon' => 'more', 'holds' => array_values($rare)],
        '-', 'deed:set_own_look', 'menu:local/parts',
    ];
};
