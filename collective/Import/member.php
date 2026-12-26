<?php
namespace Collective;

/**
 * Makes an account of a record about a person. Administrators can invite many people at once in this way. Returns what has
 * happened: made, same or left.
 *
 *     $import = make('import', ['options' => ['letters' => true]], cora());
 *     [$import->member(['email' => 'Eve@example.com', 'title' => 'Eve', 'values' => ['city' => 'Paris']]), $import->member(['email' => 'ada@example.com', 'title' => 'Ada']), $import->member(['title' => 'Nobody'])]  →  ['made', 'same', 'left']
 *     [Thing::called('person', 'eve')->city, (int) Db::value('SELECT COUNT(*) FROM {mail_queue}')]  →  ['Paris', 1]
 *     make('import', [], ada())->member(['email' => 'fay@example.com', 'title' => 'Fay'])  →  throws
 */
return function (Import $import, array $record): string {
    $author = $import->author();
    if (! $author->may('add_person')) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    $email = mb_strtolower(trim((string) ($record['email'] ?? $record['person']['email'] ?? '')));
    $title = Input::clean((string) ($record['title'] ?? '')) ?: (string) strstr($email, '@', true);
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) { $import->remark($title, t('Without an e-mail address, nobody can sign in.')); return 'left'; }
    if (Account::find($email)) { return 'same'; }
    $fields = Field::asked('person');
    $values = [];
    foreach ((array) ($record['values'] ?? []) as $name => $value) {
        if (! isset($fields[$name]) || $value === '' || $value === null) { continue; }
        try { $values[$name] = $fields[$name]->type()->is('files') ? $import->file(['source' => (string) (is_array($value) ? reset($value) : $value)]) : $fields[$name]->read($value); } catch (Problem $problem) { $import->remark($title, $problem->getMessage()); }
    }
    foreach ((array) ($record['files'] ?? []) as $file) { if (($file['field'] ?? '') === 'avatar') { $values['avatar'] ??= $import->file($file); } }
    if (trim((string) ($record['text'] ?? '')) !== '') { $values['text'] = $import->text($record); }
    $made = Account::make(array_filter($values) + ['email' => $email, 'title' => $title, 'name' => (string) ($record['name'] ?? ''), 'password' => bin2hex(random_bytes(20))]);
    $made->came = $import->id;
    $made->save();
    if (! empty($import->options['letters'])) {
        $network = (string) Setting::get('name');
        Account::letter($email, t('Your account at {network}', ['network' => $network]), [t('Hello {name},', ['name' => $made->title]), t('{person} has made an account for you at {network}. Please choose a password; then you can sign in with your e-mail address.', ['person' => $author->title, 'network' => $network])], t('Choose a password'), Account::key('new password', $made->name, '/password', 14 * 86400));
    }
    return 'made';
};
