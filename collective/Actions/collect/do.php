<?php
namespace Collective;

/**
 * Lets the albums, folders, projects and collections that somebody has ticked point to an idea, which stays where it is. A
 * new name makes a new one.
 *
 *     $post = make('post', [], ben());
 *     $outcome = Action::run('collect', $post, ['new' => 'Best roses', 'as' => 'collection'], ada());
 *     $list = Idea::written('Best roses');
 *     [$list->kind, $list->held() === [$post->id], $outcome->message, $outcome->see === $list]  →  ['collection', true, 'Added to “Best roses”.', true]
 *     Action::run('collect', make('post'), [], ada())->problems  →  ['new' => 'Please choose something, or give something new a name.']
 *
 * What is ticked no longer is taken out. "was" says what was ticked before; without it, nothing is taken out.
 *
 *     $album = make('album', ['title' => 'Summer'], ada()); $photo = make('photo', ['place' => $album->id], ada());
 *     Action::run('collect', $photo, ['into' => [$list->id]], ada());
 *     [$photo->place === $album->id, $list->held() === [$post->id, $photo->id]]  →  [true, true]
 *     Action::run('collect', $photo, ['into' => [], 'was' => "$album->id,$list->id"], ada())->message  →  'Taken out of “Summer” and “Best roses”.'
 *     [$photo->place, $list->held() === [$post->id]]  →  [0, true]
 *
 * Where it lives can change in the same way: it moves from one album into the other.
 *
 *     $winter = make('album', ['title' => 'Winter'], ada()); $photo->putInto($album);
 *     Action::run('collect', $photo, ['into' => [$winter->id], 'was' => (string) $album->id], ada());
 *     [$photo->place === $winter->id, $album->held(), $winter->held() === [$photo->id]]  →  [true, [], true]
 *     Action::run('collect', $photo, ['into' => [make('album', [], ben())->id]], ada())->problems  →  ['into' => 'Please choose one of the answers.']
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $chosen = array_map('intval', (array) ($values['into'] ?? []));
    $was = array_filter(array_map('intval', explode(',', (string) ($values['was'] ?? ''))));
    $name = trim((string) ($values['new'] ?? ''));
    if (! $chosen && ! $was && $name === '') { throw new Problem(t('Please choose something, or give something new a name.'), 'new'); }
    if ($name !== '') { $chosen[] = $person->shelfCalled((string) $values['as'], $name)->id; }
    $take = Actions::get('take_out');
    $leaves = array_filter(Idea::many(array_diff($was, $chosen)), static fn ($one) => Action::fits($take, $idea, $person, ['in' => $one->id]));
    $added = $gone = [];
    foreach (Idea::many(array_diff($chosen, $was)) as $one) {
        if (! $person->may('fill', $one)) { throw new Problem(t('You cannot post in “{place}”.', ['place' => $one->headline(60)]), 'into'); }
        // It moves from one album to another; a collection only points to it
        if (isset($leaves[$idea->place]) && $one->takes($idea->kind) && ! $one->word()->refers) { $gone[] = $leaves[$idea->place]; unset($leaves[$idea->place]); $idea->putInto($one); }
        elseif (! $one->add($idea)) { continue; }
        $added[] = $one->liven();
    }
    $note = '';
    foreach ($leaves as $one) { if (($said = $one->takeOut($idea)) !== null) { $gone[] = $one; $note = $said ?: $note; } }
    $outcome->message = implode(' ', array_filter([$added ? t('Added to {titles}.', ['titles' => Text::titles($added)]) : '', $gone ? t('Taken out of {titles}.', ['titles' => Text::titles($gone)]) : '', $note])) ?: t('Nothing has changed.');
    $outcome->see = count($added) === 1 ? $added[0] : null;
};
