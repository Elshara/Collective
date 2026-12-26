<?php
namespace Collective;

/**
 * Returns whether somebody without an account may begin something here and join on the way: everybody can see it, every
 * member may do it, and anybody can become a member.
 *
 *     $post = make('post', [], ada()); $guest = Person::guest();
 *     [Action::begins(Actions::get('reply'), $post, $guest), Action::begins(Actions::get('edit'), $post, $guest), Action::begins(Actions::get('reply'), make('post', ['audience' => 'members']), $guest)]  →  [true, false, false]
 *     [Action::begins(Actions::get('publish'), 'post', $guest), Action::begins(Actions::get('publish'), 'post', ben())]  →  [true, false]
 *     Setting::set('joining', 'nobody');
 *     Action::begins(Actions::get('reply'), $post, $guest)  →  false
 */
return function (Word $action, Idea|string|null $about = null, ?Person $person = null): bool {
    $person ??= Person::current();
    if ($person->id || $action->isDangerous || $action->confirm || ! in_array(Setting::get('joining'), ['everyone', 'ask'], true) || Setting::get('privacy') === 'members') { return false; }
    return $about instanceof Idea ? $person->sees($about) && Action::fits($action, $about, Person::newcomer()) : Person::newcomer()->may($action->name, $about);
};
