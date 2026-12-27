<?php
namespace Collective;

/**
 * Makes a new idea.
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
 *     [Action::run('publish', null, ['place' => $folder->id] + $bookmark, ada())->go, Action::run('publish', null, ['kind' => 'album', 'title' => 'New', 'place' => $folder->id], ada())->go === $folder->url()]  →  [$folder->url(), false]
 *     Rule::set('member', 'publish_directly', 'post', 'never');
 *     Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello'], ada())->made->state  →  'waiting'
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): Idea {
    $kind = Kinds::get((string) ($values['kind'] ?? 'post'));
    // What this network does not have can only be posted by those who may take it from the shelf
    if (in_array($kind->group, ['content', 'moment'], true) && ! Kind::isOn($kind) && ! Kind::take($kind, $person)) { throw new Problem(t('There is no such kind of content.'), '', 403); }
    $idea = Idea::make($kind->name, [], $person);
    $state = (string) ($values['state'] ?? 'public');
    $when = (int) ($values['published'] ?? 0);
    unset($values['state'], $values['published']);
    Idea::publish($idea->set($values), $person, $outcome, false, $state, $when);
    // Whoever adds something to an album wants to see it there; a new album wants to be filled
    $holder = $idea->place && ! $idea->word()->holds ? Idea::get($idea->place) : null;
    $outcome->go = $idea->state === 'public' && $idea->word()->can('goes') ? $idea->word()->goes($idea) : ($holder && ! $holder instanceof Space && ! $holder instanceof Person ? $holder : $idea)->url();
    return $idea;
};
