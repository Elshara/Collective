<?php
namespace Collective;

/**
 * Returns what is waiting for somebody who looks after the network: [title, address, icon, how urgent: 1 to 3].
 *
 *     Network::tasks(ada())  →  []
 *     $post = make('post', ['title' => 'Spam'], ada()); Link::add(ben()->id, 'reports', $post->id, 'spam'); make('photo', ['state' => 'waiting']);
 *     array_slice(array_column(Network::tasks(cora()), 0), 0, 2)  →  ['One thing has been reported', 'One thing is waiting for approval']
 */
return function (?Person $person = null): array {
    $person ??= Person::current();
    if (! in_array('moderator', $person->rank(), true)) { return []; }
    $tasks = [];
    $reports = (int) Db::value('SELECT COUNT(DISTINCT l.target) FROM {link} l JOIN {thing} t ON t.id = l.target WHERE l.relation = \'reports\' AND l.value <> \'settled\' AND t.state NOT IN (\'deleted\')');
    if ($reports) { $tasks[] = [Text::count($reports, 'One thing has been reported', '{n} things have been reported'), '/manage/reports', 'flag', 1]; }
    $waiting = (int) Db::value('SELECT COUNT(*) FROM {thing} WHERE state = \'waiting\' AND kind <> \'person\'');
    if ($waiting) { $tasks[] = [Text::count($waiting, 'One thing is waiting for approval', '{n} things are waiting for approval'), '/manage/reports/waiting', 'hourglass', 1]; }
    $people = (int) Db::value('SELECT COUNT(*) FROM {thing} WHERE state = \'waiting\' AND kind = \'person\'');
    if ($people) { $tasks[] = [Text::count($people, 'One person would like to join', '{n} people would like to join'), '/manage/reports/people', 'user-plus', 1]; }
    if (! in_array('administrator', $person->rank(), true)) { return $tasks; }
    foreach (Checkups::all() as $word) {
        [$state, $text] = $word->do() + ['good', ''];
        if ($state !== 'good') { $tasks[] = [$text, '/manage/system', $word->icon, $state === 'bad' ? 1 : 2]; }
    }
    // The first steps of a new network
    if (! Setting::isSet('description') || (string) Setting::get('description') === '') { $tasks[] = [t('Say in one sentence what the network is about'), '/manage/settings', 'pencil', 3]; }
    if ((string) Setting::get('icon') === '') { $tasks[] = [t('Choose an icon for the network'), '/manage/settings', 'image', 3]; }
    if (! Setting::isSet('look')) { $tasks[] = [t('Choose how the network looks'), '/manage/look', 'palette', 3]; }
    if (! Db::value('SELECT id FROM {thing} WHERE kind = \'space\' LIMIT 1')) { $tasks[] = [t('Make the first space'), '/do/publish?kind=space', 'users', 3]; }
    if ((int) Db::value('SELECT COUNT(*) FROM {thing} WHERE kind = \'person\'') < 2) { $tasks[] = [t('Invite somebody'), '/do/invite_friends', 'mail-plus', 3]; }
    usort($tasks, static fn ($a, $b) => $a[3] <=> $b[3]);
    return $tasks;
};
