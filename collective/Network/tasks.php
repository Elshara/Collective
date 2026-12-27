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
    $reports = (int) Db::value('SELECT COUNT(DISTINCT l.target) FROM {link} l JOIN {idea} t ON t.id = l.target WHERE l.relation = \'reports\' AND l.value <> \'settled\' AND t.state NOT IN (\'deleted\')');
    if ($reports) { $tasks[] = [Text::count($reports, 'One idea has been reported', '{n} ideas have been reported'), '/manage/reports', 'flag', 1]; }
    $waiting = (int) Db::value('SELECT COUNT(*) FROM {idea} WHERE state = \'waiting\' AND kind <> \'person\'');
    if ($waiting) { $tasks[] = [Text::count($waiting, 'One idea is waiting for approval', '{n} ideas are waiting for approval'), '/manage/reports/waiting', 'hourglass', 1]; }
    $people = (int) Db::value('SELECT COUNT(*) FROM {idea} WHERE state = \'waiting\' AND kind = \'person\'');
    if ($people) { $tasks[] = [Text::count($people, 'One person would like to join', '{n} people would like to join'), '/manage/reports/people', 'user-plus', 1]; }
    if (! in_array('administrator', $person->rank(), true)) { return $tasks; }
    foreach (Checkup::all() as $name => [$state, $text]) {
        if ($state !== 'good') { $tasks[] = [$text, '/manage/system', Checkups::get($name)->icon, $state === 'bad' ? 1 : 2]; }
    }
    // What has not been decided about the network yet
    if ($person->may('shape_network') && ($open = count(array_filter(Actions::get('shape_network')->open([], []), static fn ($isSet) => ! $isSet)))) { $tasks[] = [Text::count($open, 'One question about the network is open', '{n} questions about the network are open'), '/do/shape_network', 'home', 3]; }
    usort($tasks, static fn ($a, $b) => $a[3] <=> $b[3]);
    return $tasks;
};
