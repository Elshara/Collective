<?php
namespace Collective;

/**
 * What is attached to an idea already. An album can hold thousands of ideas: there, more are only added.
 *
 *     Person::current(ada()); $post = make('post', [], ada()); $own = make('album', ['place' => $post->id], ada()); $other = make('folder', [], ada()); $post->add($other);
 *     Actions::get('attach')->before([$post], []) === ['what' => ["$own->id", "$other->id"], 'was' => "$own->id,$other->id"]  →  true
 *     Actions::get('attach')->before([$own], [])  →  []
 */
return function (array $ideas, array $values): array {
    $idea = reset($ideas);
    if (! $idea || $idea->word()->attaches) { return []; }
    $person = Person::current();
    $in = array_keys(array_filter(Idea::many($idea->held()), static fn ($one) => $one->word()->attaches && $person->sees($one) && Action::fits(Actions::get('take_out'), $one, $person, ['in' => $idea->id])));
    return ['what' => array_map('strval', $in), 'was' => implode(',', $in)];
};
