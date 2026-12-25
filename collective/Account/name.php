<?php
namespace Collective;

/**
 * Returns a name for the address of a person's page that nobody has yet, made from what the person is called.
 *
 *     Account::name('Zoë O\'Hara')  →  'zoeohara'
 *     ada();
 *     Account::name('Ada')  →  'ada2'
 *     Account::name('Admin')  →  'admin2'
 *     Account::name('花')  →  'hua'
 *     Account::name('★')  →  'person2'
 */
return function (string $title): string {
    $name = substr(preg_replace('/[^a-z0-9_]+/', '', strtolower(\Collective_Text::toPlainLetters($title))) ?: 'person', 0, 30);
    for ($n = 1; $n < 10000; $n++) {
        $try = $n === 1 ? $name : $name . ($n < 100 ? $n : random_int(1000, 999999));
        if (! Page::taken($try) && ! Db::value('SELECT id FROM {account} WHERE screen_name = ?', [$try])) { return $try; }
    }
    return 'person' . random_int(100000, 99999999);
};
