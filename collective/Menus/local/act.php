<?php
namespace Collective;

/**
 * What can be done with an idea, a person or a space: first the buttons that somebody has made for it, then what the program can do.
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Person::current(ben());
 *     $all = array_column(Menu::at($post->url())->holds('local/act'), 'title');
 *     [in_array('Like', $all, true), in_array('Comment', $all, true), in_array('Share', $all, true), in_array('Report', $all, true)]  →  [true, true, false, false]
 *     Menu::at('/photos')->holds('local/act')  →  []
 */
return fn (Menu $menu): array => [...$menu->buttons(), '-', ...$menu->deeds(['use', 'make', 'members'], ['share', 'invite', 'attach']), '-', ...$menu->deeds(['react'], ['share'])];
