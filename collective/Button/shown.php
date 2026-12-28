<?php
namespace Collective;

/**
 * Returns the buttons of its format as they are shown on an idea, for the current person: only those that lead somewhere or do something.
 *
 *     make('action', ['title' => 'Tried', 'does' => 'keep', 'kinds' => ['post']], olivia());
 *     make('action', ['title' => 'Messages', 'does' => 'open', 'opens' => 'page:messages', 'kinds' => ['post']], olivia());
 *     make('action', ['title' => 'More of them', 'does' => 'open', 'opens' => 'kind:post', 'kinds' => ['post']], olivia());
 *     $post = make('post', [], ada());
 *     $count = static function (Person $person) use ($post) { Person::current($person); return count(Button::shown($post)); };
 *     [$count(ben()), $count(Person::guest())]  →  [3, 1]
 */
return function (Idea $on): array {
    return array_values(array_filter(array_map(static fn ($button) => Button::show($button, $on), Button::on($on)), static fn ($shown) => ! $shown->isEmpty()));
};
