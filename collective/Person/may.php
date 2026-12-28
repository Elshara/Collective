<?php
namespace Collective;

/**
 * Returns whether a person may do something, with an idea, with a kind of ideas or in general.
 *
 * Whoever manages the network sets rules for roles: "allow" or "never". The rules of a space add to them for what is in
 * the space. "Never" wins over "allow"; without a rule, it depends on the action who may do it. The owner may do
 * everything, except what concerns only the person who has made something. Besides, people decide who may interact with
 * them and with what they post; see allows.php.
 *
 *     $post = make('post', [], ada());
 *     [ada()->may('edit', $post), ben()->may('edit', $post), cora()->may('edit', $post)]  →  [true, false, true]
 *     [Person::guest()->may('like', $post), ben()->may('like', $post)]  →  [false, true]
 *     Rule::set('member', 'like', 'post', 'never');
 *     [ben()->may('like', $post), cora()->may('like', $post)]  →  [false, true]
 *     Rule::set('member', 'like', 'post', '');
 *     ben()->may('like', $post)  →  true
 */
return function (Person $person, string $action, Idea|string|null $about = null): bool {
    $word = Actions::find($action);
    if (! $word) { return false; }
    if ($word->idea && ! (($button = Idea::get((int) $word->idea)) && $person->sees($button))) { return false; } // somebody has made it for others
    // Changing one field, tagging and so on are ways of editing: they follow the same rule
    if ($word->as) { return $person->may((string) $word->as, $about); }
    $idea = $about instanceof Idea ? $about : null;
    $kind = $idea ? $idea->kind : (string) $about;
    if ($idea && ! Pass::reaches($person, $idea)) { return false; } // a program that is for other things
    if ($idea && $idea->id && ! $word->unseen && ! $person->sees($idea)) { return false; }
    $roles = $person->roles($idea);
    if ($word->only) { return (bool) array_intersect((array) $word->only, $roles); }
    if (in_array('owner', $roles, true)) { return true; }
    // A rule against "members" does not bind moderators: what counts is the highest of the general roles
    $strict = array_diff($roles, array_slice($person->rank(), 0, -1));
    if (Rule::says('never', $strict, $action, $kind)) { return false; }
    $place = Space::around($idea);
    if ($place && ! in_array('administrator', $roles, true) && Rule::says('never', $strict, $action, $kind, (array) $place->rules)) { return false; }
    if ($word->choice && $idea && ! $person->allowed($action, $idea, $roles)) { return false; }
    if ($place && ! $word->isNetwork && Rule::says('allow', $roles, $action, $kind, (array) $place->rules)) { return true; }
    if (Rule::says('allow', $roles, $action, $kind)) { return true; }
    $who = (array) ($kind !== '' ? (Kinds::find($kind)?->who[$action] ?? $word->who) : $word->who);
    return in_array('visitor', $who, true) || (bool) array_intersect($who, $roles);
};
