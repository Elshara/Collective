<?php
namespace Collective;

/**
 * Says what a draft still needs before others can see it.
 *
 *     $event = Idea::make('event', ['title' => 'Picnic'], ada())->set([]); $event->state = 'draft'; $event->save();
 *     Actions::get('release')->fits($event, ada(), [])  →  'Something is still missing: When?'
 *     Actions::get('release')->fits(make('post', ['state' => 'draft'], ada()), ada(), [])  →  true
 */
return function (Idea $idea, Person $person, array $values): bool|string {
    $missing = $idea->state === 'draft' ? Talk::missing($idea) : [];
    return $missing ? t('Something is still missing: {list}', ['list' => implode(', ', array_map(static fn ($field) => t((string) $field->title), $missing))]) : true;
};
