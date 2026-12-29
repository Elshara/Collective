<?php
namespace Collective;

/**
 * Returns the entry with which somebody takes back what they have done last. It says what that was.
 *
 *     Person::current(ada());
 *     Menu::at('/')->undo()  →  null
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Action::run('pin', $post, [], ada());
 *     Menu::at('/')->undo()['is']  →  'Pin: Tea'
 */
return function (Menu $menu): ?array {
    $last = History::last($menu->person);
    $row = $last === null ? null : History::of(is_int($last) ? ['id' => $last] : ['via' => $last], 1)[0] ?? null;
    if (! $row) { return null; }
    $what = implode(': ', array_filter([Actions::find((string) $row['action'])?->called('Do'), $row['idea'] ? Idea::get($row['idea'])?->headline(40) : null]));
    return ['title' => t('Undo'), 'is' => $what, 'says' => t('takes back what you have done last')] + Action::entry(Actions::get('undo'), null, ['step' => 'last']);
};
