<?php
namespace Collective;

/**
 * Makes an account, and signs the person in. Programs that fill in forms are caught by a field that people do not see,
 * and by being too fast.
 *
 *     $sent_at = Trap::stamp(time() - 20);
 *     $outcome = Action::run('sign_up', null, ['title' => 'Eve', 'email' => 'eve@example.com', 'password' => 'violets and roses', 'sent_at' => $sent_at]);
 *     [$outcome->isGood(), Person::of('eve')->title]  →  [true, 'Eve']
 *     Action::run('sign_up', null, ['title' => 'Bot', 'email' => 'bot@example.com', 'password' => 'violets and roses', 'sent_at' => $sent_at, 'website_url' => 'http://spam.example'])->isGood()  →  false
 *     $post = make('post', [], ada()); $begun = static function () use ($post) { Person::current(Person::guest()); $wizard = Wizard::of(Actions::get('reply'), [$post]); $wizard->sent = ['text' => 'Hello!']; return $wizard->keep()->code; };
 *     $outcome = Action::run('sign_up', null, ['title' => 'Gus', 'email' => 'gus@example.com', 'password' => 'violets and roses', 'sent_at' => $sent_at, 'begun' => $begun()], Person::guest());
 *     [str_starts_with($outcome->go, $post->url()), Person::of('gus')->id === (int) Db::value("SELECT person FROM {idea} WHERE kind = 'comment' ORDER BY id DESC LIMIT 1")]  →  [true, true]
 *     Setting::set('joining', 'ask');
 *     Action::run('sign_up', null, ['title' => 'Hal', 'email' => 'hal@example.com', 'password' => 'violets and roses', 'sent_at' => $sent_at, 'begun' => $begun(), 'hello' => 'Hi'], Person::guest());
 *     Action::run('approve', Person::of('hal'), [], cora());
 *     [Person::of('hal')->begun, Person::of('hal')->id === (int) Db::value("SELECT person FROM {idea} WHERE kind = 'comment' ORDER BY id DESC LIMIT 1")]  →  [null, true]
 *     Setting::set('joining', 'nobody');
 *     Action::run('sign_up', null, ['title' => 'Fay', 'email' => 'fay@example.com', 'password' => 'violets and roses', 'sent_at' => $sent_at])->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): ?Idea {
    if ($person->id) { $outcome->go = '/'; return null; }
    $invitation = is_string($values['invitation'] ?? null) && $values['invitation'] !== '' ? Invitation::read($values['invitation']) : null;
    $joining = (string) Setting::get('joining');
    if ($joining === 'nobody' || $joining === 'invited' && ! $invitation) { throw new Problem($joining === 'nobody' ? t('Nobody can join at the moment.') : t('You need an invitation to join.'), '', 403); }
    Trap::check($values);
    $address = Request::address();
    if (Session::tooMany('sign-up', $address, 10, 86400)) { throw new Problem(t('Many people have joined from your address today. Please try again tomorrow.'), '', 429); }
    $account = array_intersect_key($values, Field::asked('person') + ['email' => 0, 'password' => 0, 'title' => 0]);
    $mustWait = $joining === 'ask' && ! $invitation;
    $made = Account::make($account + ['state' => $mustWait ? 'waiting' : 'public']);
    Session::recordAttempt('sign-up', $address);
    if (! empty($values['hello'])) { $made->hello = (string) $values['hello']; $made->save(); }
    Session::start($made->name);
    Person::current(false);
    Account::letter((string) $values['email'], t('Welcome to {network}', ['network' => (string) Setting::get('name')]), [t('Hello {name},', ['name' => $made->title]), t('please confirm that this is your address. Then you can get a new password if you ever forget yours.')], t('Confirm the address'), Account::key('confirm address', $made->name, '/settings/account', 7 * 86400, (string) $values['email']));
    if ($invitation) { Invitation::accept($invitation, $made); }
    $outcome->message = $mustWait ? t('Thank you. You can take part as soon as somebody has let you in.') : t('Welcome, {name}.', ['name' => $made->title]);
    $outcome->go = ! empty($values['go']) ? Page::back((string) $values['go']) : '/welcome';
    Person::current($made);
    // What somebody has begun before joining is done now, or as soon as somebody has let them in
    $begun = Action::begun($values['begun'] ?? null);
    if ($begun && $mustWait) { $made->begun = $begun; $made->save(); $outcome->message = t('Thank you. It appears as soon as somebody has let you in.'); }
    elseif ($begun) { Action::resume($begun, $made, $outcome); }
    return $made;
};
