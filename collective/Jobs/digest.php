<?php
namespace Collective;

/** Everybody gets the e-mail in the morning, where they live, and at most once a day. */
return ['title' => 'Sends one e-mail a day with what is new', 'every' => 3600, 'do' => static function (array $data): void {
    $now = (int) ($data['now'] ?? time());
    $before = Person::current();
    foreach (Db::column('SELECT DISTINCT person FROM {notice} WHERE seen = 0 AND sent = 0 AND created > ? ORDER BY person LIMIT 5000', [$now - 3 * 86400]) as $id) {
        $person = Thing::get((int) $id);
        if (! $person instanceof Person || $person->state !== 'public' || (int) $person->digest > $now - 20 * 3600) { continue; }
        Person::current($person);
        if ((int) Time::date($now, 'G') < 7) { continue; }
        if (Notice::digest($person)) { Thing::keep($person, 'digest', $now); }
    }
    Person::current($before);
}];
