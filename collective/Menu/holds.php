<?php
namespace Collective;

/**
 * Returns the entries of a menu, or of one inside of it: "file", "file/new", "build/format/event". A menu holds its groups, unless it says something else in its
 * function "holds"; a group holds what the function with its name returns. What is not possible here is not in it. Somebody who may not open a menu gets nothing.
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Person::current(ada());
 *     array_column(Menu::at('/')->holds('file'), 'title')  →  ['New', 'Open', 'Import and export', 'History']
 *     in_array('Text', array_column(Menu::at($post->url())->holds('local/edit'), 'title'), true)  →  true
 *     [Menu::at('/')->holds('build/formats'), Menu::at('/')->holds('nothing'), Menu::at('/')->holds('file/nothing')]  →  [[], [], []]
 */
return fn (Menu $menu, string $branch): array => $menu->tidy($menu->listed($branch));
