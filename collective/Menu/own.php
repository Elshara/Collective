<?php
namespace Collective;

/**
 * Returns what belongs to whoever is signed in, as entries for the menu: what they have done last, to take it back; who they are here;
 * what they have made, and what has come for them. What is empty is not there.
 *
 *     Person::current(ada());
 *     array_column(Menu::own(), 'address')  →  ['/do/shape_me', '/settings', '/do/sign_out']
 *     Action::run('publish', null, ['kind' => 'post', 'text' => 'Roses'], ada());
 *     array_column(Menu::own(), 'address')  →  ['/do/undo', '/do/shape_me', '/me', '/me?tab=history', '/settings', '/do/sign_out']
 */
return function (): array {
    $person = Person::current();
    if (! $person->id) { return []; }
    $last = History::last($person);
    $row = $last === null ? null : History::of(is_int($last) ? ['id' => $last] : ['via' => $last], 1)[0] ?? null;
    $made = (new Find(['person' => $person->id, 'loose' => true, 'states' => ['public', 'draft', 'waiting', 'scheduled', 'hidden']], $person))->count();
    [$notices, $letters] = [Notice::count($person), Chat::unread($person)];
    $hasNotices = $notices || Db::value('SELECT 1 FROM {notice} WHERE person = ? LIMIT 1', [$person->id]);
    $hasLetters = $letters || Db::value('SELECT 1 FROM {link} i JOIN {idea} c ON c.id = i.source AND c.kind = \'chat\' WHERE i.target = ? AND i.relation = \'invites\' LIMIT 1', [$person->id]);
    $what = $row ? implode(': ', array_filter([Actions::find((string) $row['action'])?->called('Do'), $row['idea'] ? Idea::get($row['idea'])?->headline(50) : null])) : '';
    return array_values(array_filter([
        $row ? ['title' => t('Take back what I have done last'), 'address' => '/do/undo', 'icon' => 'undo', 'says' => $what, 'sends' => ['step' => 'last']] : null,
        ['title' => t('You'), 'address' => '/do/shape_me', 'icon' => 'user', 'says' => t('who you are here, and how you like to read'), 'asks' => true],
        $made ? ['title' => t('Everything of mine'), 'address' => '/me', 'icon' => 'layers', 'says' => Text::number($made)] : null,
        ($kept = count(View::own($person))) ? ['title' => t('How I see things'), 'address' => '/me?tab=views', 'icon' => 'eye', 'says' => Text::number($kept)] : null,
        $hasNotices ? ['title' => t('Notices'), 'address' => '/notices', 'icon' => 'bell', 'says' => $notices ? Text::count($notices, 'one new notice', '{n} new notices') : ''] : null,
        $hasLetters ? ['title' => t('Messages'), 'address' => '/messages', 'icon' => 'mail', 'says' => $letters ? Text::count($letters, 'one new message', '{n} new messages') : ''] : null,
        History::of(['person' => $person->id], 1) ? ['title' => t('What I have done'), 'address' => '/me?tab=history', 'icon' => 'history'] : null,
        ['title' => t('My settings'), 'address' => '/settings', 'icon' => 'settings'],
        ['title' => t('Sign out'), 'address' => '/do/sign_out', 'icon' => 'log-out', 'sends' => []],
    ]));
};
