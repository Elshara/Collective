<?php
namespace Collective;

/**
 * Returns all roles that a person has, in general and for one idea: the author of a post is its "author", a member of
 * the space it is in an "insider", and so on. Permissions are given to roles.
 *
 *     $post = make('post', [], ada());
 *     in_array('author', ada()->roles($post))  →  true
 *     in_array('author', ben()->roles($post))  →  false
 *     Link::add(ben()->id, 'follows', ada()->id);
 *     in_array('follower', ben()->roles($post))  →  true
 *     in_array('friend', ben()->roles($post))  →  false
 */
return function (Person $person, ?Idea $about = null): array {
    $key = $person->id . '/' . ($about ? "$about->person $about->place $about->circle $about->gate $about->parent $about->audience $about->state " . ($about->id ?: 'new ' . spl_object_id($about)) : '');
    if ($known = Person::rememberedRoles($key)) { return $known; }
    $roles = $person->rank();
    foreach ((array) $person->groups as $name) { if (Roles::exists($name)) { $roles[] = $name; } }
    foreach ($about ? Roles::all() : [] as $name => $role) {
        if ($role->can('fits') && $role->fits($person, $about)) { $roles[] = $name; }
    }
    return Person::rememberedRoles($key, array_values(array_unique($roles)));
};
