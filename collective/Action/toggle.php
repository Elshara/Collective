<?php
namespace Collective;

/**
 * Makes or cuts a connection between the person and a thing: likes, saves, follows. The second click takes it back,
 * unless another value is given, such as another emoji.
 *
 *     $post = make('post', [], ben()); Person::current(ada()); $like = Actions::get('like');
 *     Action::toggle($like, $post, ['value' => '👍'], ada());
 *     [$post->reactions, Link::value(ada()->id, 'likes', $post->id)]  →  [1, '👍']
 *     Action::toggle($like, $post, ['value' => '🎉'], ada());
 *     [$post->reactions, Link::value(ada()->id, 'likes', $post->id)]  →  [1, '🎉']
 *     Action::toggle($like, $post, ['value' => '🎉'], ada());
 *     $post->reactions  →  0
 *     Action::toggle($like, $post, ['state' => 'on'], ada()); Action::toggle($like, $post, ['state' => 'on'], ada());
 *     $post->reactions  →  1
 */
return function (Word $action, Thing $thing, array $values, Person $person): void {
    $relation = (string) $action->relation;
    $had = Link::value($person->id, $relation, $thing->id);
    $value = (string) ($values['value'] ?? $action->value ?? '');
    $isOn = match ($values['state'] ?? '') { 'on' => true, 'off' => false, default => $had === null || $value !== '' && $value !== $had };
    if ($isOn) { Link::add($person->id, $relation, $thing->id, $value); } else { Link::remove($person->id, $relation, $thing->id); }
    Thing::recount($thing);
};
