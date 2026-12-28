<?php
namespace Collective;

/**
 * Attaches albums, folders, projects or collections to an idea. What exists already stays where it is, and the idea points
 * to it; what is new lives in it, and waits to be filled.
 *
 *     $post = make('post', ['title' => 'Our trip'], ada()); $plans = make('folder', ['title' => 'Plans'], ada());
 *     $outcome = Action::run('attach', $post, ['new' => 'Photos', 'as' => 'album'], ada());
 *     $album = Idea::written('Photos');
 *     [$album->kind, $album->place === $post->id, $outcome->go === $album->url(), $outcome->message]  →  ['album', true, true, 'Attached: “Photos”.']
 *     $outcome = Action::run('attach', $post, ['what' => [$plans->id]], ada());
 *     [$outcome->go, $plans->place, count($post->held())]  →  [null, 0, 2]
 *     Action::run('attach', $post, ['what' => [], 'was' => "$album->id,$plans->id"], ada())->message  →  'No longer attached: “Photos” and “Plans”.'
 *     [$post->held(), $album->refresh()->place]  →  [[], 0]
 *
 * To an album, the photos are added that somebody has chosen.
 *
 *     $photo = make('photo', ['title' => 'Bees'], ben());
 *     Action::run('attach', $album, ['what' => "Bees #$photo->id"], ada());
 *     $album->held() === [$photo->id]  →  true
 *
 * On a page they stand in the order in which somebody has named them.
 *
 *     $page = make('page', ['title' => 'Welcome', 'text' => ''], olivia()); Action::run('attach', $page, ['what' => "#$post->id, #$photo->id, @ada"], olivia());
 *     $page->held() === [$post->id, $photo->id, ada()->id]  →  true
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $chosen = array_map('intval', (array) ($values['what'] ?? []));
    $was = array_filter(array_map('intval', explode(',', (string) ($values['was'] ?? ''))));
    $name = trim((string) ($values['new'] ?? ''));
    if (! $chosen && ! $was && $name === '') { throw new Problem(t('Please choose something, or give something new a name.'), $idea->word()->refers ? 'what' : 'new'); }
    $added = array_filter(Idea::many(array_diff($chosen, $was)), static fn ($one) => $person->sees($one) && $idea->add($one));
    // They stand in the order in which somebody has named them
    if (count($added) > 1 && count($ids = $idea->held()) <= 200) { $idea->order([...array_diff($ids, array_keys($added)), ...array_keys($added)]); }
    $gone = array_filter(Idea::many(array_diff($was, $chosen)), static fn ($one) => Action::fits(Actions::get('take_out'), $one, $person, ['in' => $idea->id]) && $idea->takeOut($one) !== null);
    if ($name !== '') { $added[] = $new = $person->shelfCalled((string) $values['as'], $name, $idea); $outcome->go = $new->url(); }
    if ($added && ! $idea instanceof Space && ! $idea instanceof Person) { $idea->receive(); }
    $isFilled = $idea->word()->attaches || $idea->word()->refers || $idea instanceof Person || $idea instanceof Space;
    $outcome->message = implode(' ', array_filter([$added ? t($isFilled ? 'Added: {titles}.' : 'Attached: {titles}.', ['titles' => Text::titles($added)]) : '', $gone ? t('No longer attached: {titles}.', ['titles' => Text::titles($gone)]) : ''])) ?: t('Nothing has changed.');
};
