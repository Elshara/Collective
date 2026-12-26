<?php
namespace Collective;

/**
 * Makes a new thing.
 *
 *     $made = Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello', 'state' => 'draft'], ada())->made;
 *     [$made->state, $made->published]  →  ['draft', 0]
 *     Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello', 'published' => '+2 days'], ada())->made->state  →  'scheduled'
 *     $space = make('space', ['title' => 'Closed', 'joining' => 'invite', 'offers' => ['post']], ben());
 *     Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello', 'place' => $space->id], ada())->problems['place'] !== ''  →  true
 *     Rule::set('member', 'publish_directly', 'post', 'never');
 *     Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello'], ada())->made->state  →  'waiting'
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): Thing {
    $thing = Thing::make((string) ($values['kind'] ?? 'post'), [], $person);
    $state = $values['state'] ?? 'public';
    $when = (int) ($values['published'] ?? 0);
    unset($values['state'], $values['published']);
    $thing->set($values);
    if (! $person->may('publish', $thing)) { throw new Problem($person->id ? t('You are not allowed to post this.') : t('Please sign in first.'), '', $person->id ? 403 : 401); }
    if ($thing->place && ! $person->may('fill', Thing::get($thing->place))) { throw new Problem(t('You cannot post here.'), 'place', 403); }
    $thing->state = $state === 'draft' ? 'draft' : ($when > time() ? 'scheduled' : 'public');
    if ($when && ($when > time() || in_array('moderator', $person->rank(), true))) { $thing->published = $when; }
    if ($thing->state !== 'draft' && ! $person->may('publish_directly', $thing)) { $thing->state = 'waiting'; $outcome->message = t('Thank you. It appears as soon as somebody has looked at it.'); }
    $thing->save();
    if ($thing->state !== 'draft') { $thing->mentions(); }
    if ($thing->state === 'public' && $thing->place && ($holder = Thing::get($thing->place))?->word()->holds) { $holder->liven(); }
    $outcome->go = $thing->url();
    return $thing;
};
