<?php
namespace Collective;

return ['title' => 'E-mail', 'icon' => 'mail', 'order' => 1, 'send' => static function (Person $person, array $row): bool {
    $account = $person->account();
    if (! $account || ! $account['email']) { return false; }
    $before = [Person::current(), Text::language()];
    Person::current($person); // in the language and time zone of the person who gets it
    Text::language($person->language ?: (string) Setting::get('language'));
    try {
        $idea = $row['idea'] ? Idea::get((int) ($row['data']['at'] ?? $row['idea'])) : null;
        $lines = array_filter([(string) ($row['data']['why'] ?? ''), $idea && $idea->text !== '' && $idea->id !== $person->id ? Text::excerpt($idea->text, 500) : '']);
        $end = Notice::unsubscribe($person, (string) $row['type']);
        $lines[] = Html::small(Html::a(t('No more e-mails like this'), ['href' => $end, 'style' => 'color:#666']), ' · ', Html::a(t('Choose what you hear about'), ['href' => Request::origin() . '/settings/notices', 'style' => 'color:#666']));
        return Account::letter($account['email'], (string) Notice::text($row), $lines, t('Have a look'), Request::origin() . Notice::url($row), ['unsubscribeUrl' => $end]);
    } finally { Person::current($before[0]); Text::language($before[1]); }
}];
