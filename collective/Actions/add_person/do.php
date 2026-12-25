<?php
namespace Collective;

/**
 * Makes an account for somebody.
 *
 *     $eve = Action::run('add_person', null, ['title' => 'Eve', 'email' => 'eve@example.com', 'role' => 'moderator'], cora())->made;
 *     [$eve->name, $eve->role, (int) Db::value('SELECT COUNT(*) FROM {mail_queue}')]  →  ['eve', 'moderator', 1]
 *     Action::run('add_person', null, ['title' => 'Eve', 'email' => 'eve@example.com'], cora())->problems['email'] !== null  →  true
 *     Action::run('add_person', null, ['title' => 'Fay', 'email' => 'fay@example.com'], ada())->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): Thing {
    if (Account::find((string) $values['email'])) { throw new Problem(t('There is an account with this address already.'), 'email'); }
    $made = Account::make(['title' => $values['title'], 'email' => $values['email'], 'password' => bin2hex(random_bytes(20))]);
    if (($values['role'] ?? '') !== '') { $made->role = $values['role']; $made->save(); }
    if (! empty($values['letter'])) {
        $network = (string) Setting::get('name');
        Account::letter((string) $values['email'], t('Your account at {network}', ['network' => $network]), [t('Hello {name},', ['name' => $made->title]), t('{person} has made an account for you at {network}. Please choose a password; then you can sign in with your e-mail address.', ['person' => $person->title, 'network' => $network])], t('Choose a password'), Account::key('new password', $made->name, '/password', 14 * 86400));
    }
    $outcome->go = '/manage/people';
    return $made;
};
