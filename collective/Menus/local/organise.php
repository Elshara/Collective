<?php
namespace Collective;

/**
 * Where something stands, what becomes of it, and who looks after it: all that those can do who have made it, or who look after the network. Deleting stands at the
 * end. In a list, several can be changed at once: that is in "This list".
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Person::current(ada());
 *     $all = array_column(array_filter(Menu::at($post->url())->holds('local/organise'), 'is_array'), 'title');
 *     [in_array('Copy', $all, true), in_array('Edit', $all, true), in_array('Change a field', $all, true), end($all)]  →  [true, false, false, 'Delete']
 *     Person::current(ben());
 *     array_column(Menu::at($post->url())->holds('local/organise'), 'title')  →  ['Put it into a toolbar']
 */
return function (Menu $menu): array {
    $own = $menu->person->id && $menu->thing() !== '' ? ['isLater' => true] + (array) $menu->entry('menu:own/into', ['title' => t('Put it into a toolbar'), 'key' => '']) : null;
    return ['deed:arrange', ...$menu->deeds(['manage', 'account'], ['arrange', 'edit', 'change', 'tag', 'set_own_look', 'put_in', 'delete']), isset($own['branch']) ? $own : null, '-', 'deed:delete'];
};
