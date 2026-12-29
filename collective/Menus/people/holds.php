<?php
namespace Collective;

/**
 * Whom one can meet and write to, what waits for a decision, and the roles.
 *
 *     Person::current(ada());
 *     array_column(array_filter(Menu::at('/')->holds('people'), 'is_array'), 'title')  →  ['People', 'Spaces', 'Discover', 'Messages', 'New conversation', 'Notices', 'Invite others']
 */
return function (Menu $menu): array {
    $person = $menu->person;
    $waiting = array_values(array_filter(Network::tasks($person), static fn ($task) => $task[3] === 1 && str_starts_with($task[1], '/manage/reports')));
    [$notices, $letters] = [Notice::count($person), Chat::unread($person)];
    return [
        'kind:person', 'kind:space', 'page:discover',
        '-', $menu->entry('page:messages', ['is' => $letters ? Text::count($letters, 'one new message', '{n} new messages') : '']), 'do:start_chat',
        $menu->entry('page:notices', ['is' => $notices ? Text::count($notices, 'one new notice', '{n} new notices') : '']),
        '-', 'do:invite_friends', 'do:add_person',
        '-', ['group' => t('What waits for a decision'), 'holds' => array_map(static fn ($task) => ['title' => $task[0], 'icon' => $task[2], 'address' => $task[1]], $waiting)],
        '-', ...$menu->pages('people'),
        ['title' => t('Each role'), 'icon' => 'award', 'branch' => 'people/roles'],
    ];
};
