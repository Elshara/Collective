<?php
namespace Collective;

/**
 * Leads to what somebody is on in a list, or on a page. What is open already does not have to be opened.
 *
 *     $post = make('post', ['title' => 'Tea'], ben());
 *     Person::current(ada());
 *     array_column(Menu::at('/')->with($post)->holds('local/open'), 'title')  →  ['Here', 'Open in a new tab']
 *     Menu::at($post->url())->holds('local/open')  →  []
 */
return function (Menu $menu): array {
    $there = $menu->part ? $menu->entry("idea:{$menu->part->id}", ['title' => t('Here'), 'icon' => 'arrow-right']) : null;
    return $there ? [$there, 'run:tab'] : [];
};
