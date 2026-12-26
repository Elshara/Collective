<?php
namespace Collective;

/**
 * Sends one e-mail with all notices that a person wants to hear about once a day. Returns how many are in it.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Action::run('like', $post, [], ben()); Action::run('follow', ada(), [], ben());
 *     Notice::digest(ada())  →  2
 *     Db::value('SELECT subject FROM {mail_queue} ORDER BY id DESC LIMIT 1')  →  '2 pieces of news for you'
 *     Notice::digest(ada())  →  0
 */
return function (Person $person): int {
    $account = $person->account();
    $rows = [];
    foreach (Notice::of($person, 60, 0, true) as $row) { if (! (int) $row['sent'] && Notice::wants($person, $row['type'])['mail'] === 'daily') { $rows[] = $row; } }
    if (! $rows) { return 0; }
    $ids = array_column($rows, 'id');
    Db::exec('UPDATE {notice} SET sent = ? WHERE id IN (' . Db::marks($ids) . ')', array_merge([time()], $ids));
    if (! $account || ! $account['email']) { return 0; }
    $before = [Person::current(), Text::language()];
    Person::current($person);
    Text::language($person->language ?: (string) Setting::get('language'));
    try {
        $end = Notice::unsubscribe($person, 'daily');
        $lines = array_map(static fn ($row) => Html::a((string) Notice::text($row), ['href' => Request::origin() . Notice::url($row), 'style' => 'color:inherit']), array_slice($rows, 0, 25));
        if (count($rows) > 25) { $lines[] = Text::count(count($rows) - 25, 'And one more', 'And {n} more'); }
        $lines[] = Html::small(Html::a(t('No daily e-mails'), ['href' => $end, 'style' => 'color:#666']), ' · ', Html::a(t('Choose what you hear about'), ['href' => Request::origin() . '/settings/notices', 'style' => 'color:#666']));
        Account::letter($account['email'], Text::count(count($rows), 'One piece of news for you', '{n} pieces of news for you'), $lines, t('Have a look'), Request::origin() . '/notices', ['unsubscribeUrl' => $end]);
    } finally { Person::current($before[0]); Text::language($before[1]); }
    return count($rows);
};
