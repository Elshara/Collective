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
 *     $album = make('album', ['title' => 'Summer', 'audience' => 'friends'], ada()); $bookmark = ['kind' => 'bookmark', 'web' => 'https://a.example', 'title' => 'A'];
 *     Action::run('publish', null, ['place' => $album->id] + $bookmark, ada())->problems['place']  →  '“Summer” does not take this.'
 *     $folder = make('folder', ['title' => 'Links', 'audience' => 'friends'], ada());
 *     [Action::run('publish', null, ['place' => $folder->id] + $bookmark, ada())->made->audience, Action::run('publish', null, ['place' => $folder->id, 'audience' => 'everyone'] + $bookmark, ada())->made->audience]  →  ['friends', 'everyone']
 *     Action::run('publish', null, ['audience' => 'place'] + $bookmark, ada())->problems  →  ['audience' => 'It is not in a space.']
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
    $holder = $thing->place ? Thing::get($thing->place) : null;
    if ($holder && ! $person->may('fill', $holder)) { throw new Problem(t('You cannot post here.'), 'place', 403); }
    if ($holder && ! $holder->takes($thing->kind)) { throw new Problem(t('“{place}” does not take this.', ['place' => $holder->headline(60)]), 'place'); }
    if ($thing->audience === 'place' && ! Space::around($holder)) { throw new Problem(t('It is not in a space.'), 'audience'); }
    $thing->state = $state === 'draft' ? 'draft' : ($when > time() ? 'scheduled' : 'public');
    if ($when && ($when > time() || in_array('moderator', $person->rank(), true))) { $thing->published = $when; }
    if ($thing->state !== 'draft' && ! $person->may('publish_directly', $thing)) { $thing->state = 'waiting'; $outcome->message = t('Thank you. It appears as soon as somebody has looked at it.'); }
    $thing->save();
    if ($thing->state !== 'draft') { $thing->mentions(); }
    if ($thing->state === 'public' && $holder && ! $holder instanceof Space) { $holder->liven(); }
    $outcome->go = $thing->url();
    return $thing;
};
