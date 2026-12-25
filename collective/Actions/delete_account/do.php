<?php
namespace Collective;

/**
 * Deletes an account with everything that belongs to it, or keeps the posts without a name. The owner of the network has to
 * hand it over first.
 *
 *     $eve = Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve']); $post = make('post', [], $eve);
 *     Action::run('delete_account', null, ['password' => 'violets and roses', 'posts' => 'keep', 'sure' => '1'], $eve)->isGood()  →  true
 *     [Account::find('eve'), Thing::called('person', 'eve'), Thing::get($post->id)->person]  →  [null, null, 0]
 *     $fay = Account::make(['email' => 'fay@example.com', 'password' => 'violets and roses', 'title' => 'Fay']); $post = make('post', [], $fay);
 *     Action::run('delete_account', null, ['password' => 'violets and roses', 'posts' => 'erase', 'sure' => '1'], $fay);
 *     Thing::get($post->id)  →  null
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    Account::prove($person, (string) $values['password']);
    if (in_array('owner', $person->rank(), true)) { throw new Problem(t('The network belongs to you. Please hand it over to somebody else first.'), '', 409); }
    Account::erase($person, $values['posts'] !== 'keep');
    Session::end();
    Person::current(false);
    $outcome->go = '/';
};
