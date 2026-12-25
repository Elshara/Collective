<?php
namespace Collective;

return ['title' => 'E-mail', 'icon' => 'mail', 'order' => 1, 'send' => static function (Person $person, array $row): bool {
    $account = $person->account();
    if (! $account || ! $account['email']) { return false; }
    $before = Person::current();
    Person::current($person); // in the language and time zone of the person who gets it
    try {
        $thing = $row['thing'] ? Thing::get((int) ($row['data']['at'] ?? $row['thing'])) : null;
        $lines = array_filter([(string) Notice::text($row), $row['data']['why'] ?? '', $thing && $thing->text !== '' && $thing->id !== $person->id ? Text::excerpt($thing->text, 500) : '', Request::origin() . Notice::url($row), t('Choose what you hear about: {address}', ['address' => Request::origin() . '/settings/notices'])]);
        return (bool) Mailer::send($account['email'], (string) Notice::text($row), implode("\n\n", $lines), ['list' => 'notices']);
    } finally { Person::current($before); }
}];
