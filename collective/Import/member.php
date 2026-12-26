<?php
namespace Collective;

/**
 * Makes an account for somebody in the archive. Whoever has one here already is recognised by the e-mail address, and
 * somebody without an address stays known by name, as a person of the old place.
 *
 *     $import = Thing::make('import', ['format' => 'json', 'site' => 'old.example', 'options' => []], cora())->save();
 *     $import->member(['id' => 5, 'title' => 'Dina', 'name' => 'dina', 'email' => 'dina@example.com', 'values' => ['pronouns' => 'she/her'], 'published' => 86400])  →  'made'
 *     $dina = Thing::called('person', 'dina');
 *     [$dina->title, $dina->pronouns, $dina->published, $import->earlier('person 5')->id === $dina->id]  →  ['Dina', 'she/her', 86400, true]
 *     $import->member(['id' => 6, 'title' => 'Dina again', 'email' => 'dina@example.com'])  →  'same'
 *     $import->member(['id' => 7, 'title' => 'Emil', 'name' => 'emil', 'url' => 'https://old.example/@emil'])  →  'made'
 *     [$import->earlier('person 6')->id === $dina->id, $import->earlier('person 7')->name]  →  [true, 'emil@old.example']
 */
return function (Import $import, array $record): string {
    $author = $import->author();
    if (! $author->may('add_person')) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    $email = mb_strtolower(trim((string) ($record['email'] ?? $record['person']['email'] ?? '')));
    $title = Input::clean((string) ($record['title'] ?? '')) ?: (string) strstr($email, '@', true);
    $id = (string) ($record['id'] ?? '');
    // The keys by which the person's things, and links to the old profile, find them
    $know = static function (Person $person) use ($import, $record, $id): void {
        $keys = $id === '' ? [] : [$import->key("person $id"), ...($import->format === 'json' ? [$import->key($id)] : [])];
        if (preg_match('~^https?://[^/]+(/.+)$~', (string) ($record['url'] ?? ''), $match)) { array_push($keys, Import::was($match[0]), Import::was($match[1])); }
        $person->was = array_values(array_unique([...$keys, ...(array) $person->was]));
    };
    if ($id !== '' && ($known = $import->earlier("person $id")) && ($import->options['again'] ?? 'skip') !== 'replace') { return 'same'; }
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if ($import->format !== 'json' || ($record['name'] ?? '') === '') { $import->remark($title, t('Without an e-mail address, nobody can sign in.')); return 'left'; }
        $origin = (string) ($record['origin'] ?? '') ?: (string) ($import->site ?: 'elsewhere');
        $person = Person::remote($origin, ['name' => preg_replace('/@.*$/', '', (string) $record['name']), 'title' => $title, 'url' => $record['url'] ?? '', 'came' => $import->id]);
        $know($person);
        $person->set(array_diff_key($import->portrait($record), ['web' => 0]));
        $person->save();
        return 'made';
    }
    if ($account = Account::find($email)) {
        $person = Person::of($account['screen_name']);
        $know($person);
        if (($import->options['again'] ?? 'skip') === 'replace') { $person->set(['title' => $title] + $import->portrait($record)); $import->more($person, (array) ($record['more'] ?? [])); }
        $person->save();
        return ($import->options['again'] ?? 'skip') === 'replace' ? 'replaced' : 'same';
    }
    $made = Account::make($import->portrait($record) + ['email' => $email, 'title' => $title, 'name' => (string) ($record['name'] ?? ''), 'password' => bin2hex(random_bytes(20))]);
    $made->came = $import->id;
    $know($made);
    $import->more($made, (array) ($record['more'] ?? []));
    if ($since = (int) ($record['published'] ?? 0)) { $made->published = min($since, time()); $made->created = $made->published; Db::update('account', ['created' => $made->published], ['screen_name' => $made->name]); }
    // Whoever was not allowed in, or not yet, is not let in by moving
    if (in_array($record['state'] ?? '', ['hidden', 'waiting'], true)) { $made->state = $record['state']; }
    if (isset($record['audience'])) { $made->audience = in_array($record['audience'], ['everyone', 'members', 'followers', 'friends', 'me'], true) ? $record['audience'] : 'me'; }
    $made->save();
    if (! empty($import->options['letters']) && $made->state === 'public') {
        $network = (string) Setting::get('name');
        Account::letter($email, t('Your account at {network}', ['network' => $network]), [t('Hello {name},', ['name' => $made->title]), t('{person} has made an account for you at {network}. Please choose a password; then you can sign in with your e-mail address.', ['person' => $author->title, 'network' => $network])], t('Choose a password'), Account::key('new password', $made->name, '/password', 14 * 86400));
    }
    return 'made';
};
