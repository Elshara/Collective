<?php
namespace Collective;

/**
 * Invites people to a space or an event, or shows them something. Whoever is invited may see it.
 *
 *     $post = make('post', ['audience' => 'me'], ada()); Action::run('invite', $post, ['people' => '@ben'], ada());
 *     ben()->sees($post)  →  true
 */
return function (Idea $idea, array $values, Person $person): void {
    foreach ((array) $values['people'] as $id) {
        $guest = Idea::get((int) $id);
        if ($guest && ! Link::exists($guest->id, 'blocks', $person->id) && $person->allowed('invite', $guest)) { Link::add($idea->id, 'invites', $guest->id, '', null, array_filter(['by' => $person->id, 'text' => $values['text'] ?? null])); }
    }
};
