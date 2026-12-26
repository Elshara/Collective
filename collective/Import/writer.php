<?php
namespace Collective;

/**
 * Returns the person under whose name something is taken over, or null if it is left out. Members import only what is theirs;
 * administrators choose what becomes of the things of others.
 *
 *     $import = make('import', ['site' => 'old.example', 'options' => ['mine' => ['ada l.']]], ada());
 *     [$import->writer(null)->name, $import->writer(['title' => 'Ada L.'])->name, $import->writer(['title' => 'Ben']), $import->writer(['title' => 'X', 'isMe' => true])->name]  →  ['ada', 'ada', null, 'ada']
 *     $import = make('import', ['site' => 'old.example', 'options' => ['others' => 'members']], cora());
 *     [$import->writer(['title' => 'Benjamin', 'email' => 'ben@example.com'])->name, $import->writer(['title' => 'Eve', 'email' => 'eve@example.com'])->name]  →  ['ben', 'eve@old.example']
 *     $import = make('import', ['options' => ['others' => 'accounts']], cora());
 *     [$import->writer(['title' => 'Fay F.', 'email' => 'fay@example.com'])->name, Account::find('fay@example.com')['screen_name']]  →  ['fayf', 'fayf']
 */
return function (Import $import, ?array $person): ?Person {
    $who = Import::who($person);
    $options = (array) $import->options;
    if ($who === '' || ! empty($person['isMe']) || in_array($who, (array) ($options['mine'] ?? []), true)) { return $import->author(); }
    if (array_key_exists($who, $import->writers)) { return $import->writers[$who]; }
    $isForAll = in_array('administrator', $import->author()->rank(), true);
    if ($isForAll && isset($person['id']) && ($known = $import->earlier("person $person[id]")) instanceof Person) { return $import->writers[$who] = $known; }
    $way = $isForAll ? (string) ($options['others'] ?? 'leave') : 'leave';
    if ($way === 'leave') { return $import->writers[$who] = null; }
    if ($way === 'mine') { return $import->writers[$who] = $import->author(); }
    $email = filter_var(mb_strtolower(trim((string) ($person['email'] ?? ''))), FILTER_VALIDATE_EMAIL) ?: '';
    $account = $email !== '' && in_array($way, ['members', 'accounts'], true) ? Account::find($email) : null;
    if ($account) { return $import->writers[$who] = Person::of($account['screen_name']); }
    if ($email !== '' && $way === 'accounts') {
        $made = Account::make(['email' => $email, 'title' => (string) ($person['title'] ?? $person['name'] ?? $email), 'password' => bin2hex(random_bytes(20))]);
        $made->came = $import->id;
        $import->count('people');
        return $import->writers[$who] = $made->save();
    }
    return $import->writers[$who] = Person::remote((string) ($import->site ?: Formats::get((string) $import->format)->name), $person + ['came' => $import->id]);
};
