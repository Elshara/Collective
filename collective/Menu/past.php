<?php
namespace Collective;

/**
 * Returns the entry that shows how what is open has come about, for those who look after it.
 *
 *     $post = make('post');
 *     Person::current(ada());
 *     Menu::at($post->url())->past()['address']  →  "/history?idea=$post->id"
 *     Person::current(ben());
 *     Menu::at($post->url())->past()  →  null
 */
return function (Menu $menu): ?array {
    $idea = $menu->part ?? $menu->idea;
    return $idea && $menu->person->may('look_back', $idea) ? $menu->entry("at:/history?idea=$idea->id", ['title' => t('What has happened to it'), 'icon' => 'history']) : null;
};
