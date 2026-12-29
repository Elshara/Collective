<?php
namespace Collective;

/**
 * Returns what is waiting for somebody who looks after the network: [title, address, icon, how urgent: 1 to 3].
 *
 *     Network::tasks(ada())  →  []
 *     $post = make('post', ['title' => 'Spam'], ada()); Link::add(ben()->id, 'reports', $post->id, 'spam'); make('photo', ['state' => 'waiting']);
 *     array_slice(array_column(Network::tasks(cora()), 0), 0, 2)  →  ['One idea has been reported', 'One idea is waiting for approval']
 *     in_array(['Invite somebody', '/do/invite_friends', 'user-plus', 3], Network::tasks(olivia()), true)  →  false
 */
return function (?Person $person = null): array {
    $person ??= Person::current();
    if (! in_array('moderator', $person->rank(), true)) { return []; }
    $tasks = [];
    ['reports' => $reports, 'ideas' => $waiting, 'people' => $people] = Network::waiting();
    if ($reports) { $tasks[] = [Text::count($reports, 'One idea has been reported', '{n} ideas have been reported'), '/manage/reports', 'flag', 1]; }
    if ($waiting) { $tasks[] = [Text::count($waiting, 'One idea is waiting for approval', '{n} ideas are waiting for approval'), '/manage/reports/waiting', 'hourglass', 1]; }
    if ($people) { $tasks[] = [Text::count($people, 'One person would like to join', '{n} people would like to join'), '/manage/reports/people', 'user-plus', 1]; }
    if (! in_array('administrator', $person->rank(), true)) { return $tasks; }
    foreach (Checkup::all() as $name => [$state, $text]) {
        if ($state !== 'good') { $tasks[] = [$text, '/manage/system', Checkups::get($name)->icon, $state === 'bad' ? 1 : 2]; }
    }
    // What has not been decided about the network yet
    foreach (Network::open($person) as $open) { $tasks[] = [t('{what}: {count}', ['what' => $open['title'], 'count' => Text::count($open['count'], 'one question is open', '{n} questions are open')]), $open['address'], $open['icon'], 3]; }
    usort($tasks, static fn ($a, $b) => $a[3] <=> $b[3]);
    return $tasks;
};
