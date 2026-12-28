<?php
namespace Collective;

/**
 * Returns whether somebody without an account may begin something here and join on the way: the format says so, everybody can see it,
 * every member may do it, and anybody can become a member. By itself, no format says so: visitors look, or they join.
 *
 *     $post = make('post', [], ada()); $guest = Person::guest();
 *     [Action::begins(Actions::get('reply'), $post, $guest), Action::begins(Actions::get('publish'), 'post', $guest)]  →  [false, false]
 *     welcomes('post', 'reply');
 *     [Action::begins(Actions::get('reply'), $post, $guest), Action::begins(Actions::get('publish'), 'post', $guest), Action::begins(Actions::get('edit'), $post, $guest), Action::begins(Actions::get('reply'), make('post', ['audience' => 'members']), $guest)]  →  [true, false, false, false]
 *     welcomes('post', 'reply', 'publish');
 *     [Action::begins(Actions::get('publish'), 'post', $guest), Action::begins(Actions::get('publish'), 'post', ben())]  →  [true, false]
 *
 * What is said to a comment follows what the comment stands under.
 *
 *     Action::begins(Actions::get('reply'), make('comment', ['parent' => $post->id, 'text' => '<p>Yes</p>'], ben()), $guest)  →  true
 *     Setting::set('joining', 'nobody');
 *     Action::begins(Actions::get('reply'), $post, $guest)  →  false
 */
return function (Word $action, Idea|string|null $about = null, ?Person $person = null): bool {
    $person ??= Person::current();
    if ($person->id || $action->isDangerous || $action->confirm || ! in_array(Setting::get('joining'), ['everyone', 'ask'], true) || Setting::get('privacy') === 'members') { return false; }
    $of = $about instanceof Idea && $about->kind === 'comment' ? Idea::get((int) ($about->root ?: $about->parent)) ?? $about : $about;
    $kind = Kinds::find($of instanceof Idea ? $of->kind : (string) $of);
    if (! $action->begins || ! in_array($action->name, (array) $kind?->guests, true)) { return false; }
    return $about instanceof Idea ? $person->sees($about) && Action::fits($action, $about, Person::newcomer()) : Person::newcomer()->may($action->name, $about);
};
