<?php
namespace Collective;

/**
 * Tells whether somebody named in a file is probably this person: the same e-mail address or name, or a part of the name
 * in common. It only decides what is ticked beforehand.
 *
 *     $is = fn (string $title, string $name = '', string $email = '') => Import::resembles(ada(), ['title' => $title, 'name' => $name, 'email' => $email]);
 *     [$is('Ada Lovewell'), $is('A. L.', 'ADA'), $is('Somebody', '', 'ada@example.com'), $is('Adam'), $is('Ben'), $is('')]  →  [true, true, true, false, false, false]
 */
return static function (Person $person, array $one): bool {
    $mail = mb_strtolower(trim((string) ($one['email'] ?? '')));
    if ($mail !== '' && $mail === mb_strtolower((string) Db::value('SELECT email FROM {account} WHERE screen_name = ?', [$person->name]))) { return true; }
    $words = static fn (string ...$names): array => array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(implode(' ', $names)), -1, PREG_SPLIT_NO_EMPTY), static fn ($word) => mb_strlen($word) > 2);
    return (bool) array_intersect($words($person->title, $person->name), $words((string) ($one['title'] ?? ''), preg_replace('/@.*$/', '', (string) ($one['name'] ?? ''))));
};
