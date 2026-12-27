<?php
namespace Collective;

/**
 * Gives an idea values back that it had before a step. $left are the values with which the step has left it: what somebody
 * has changed since stays as it is, except for the fields in $free. Returns why something stays, or ''.
 *
 *     $post = make('post', ['title' => 'New', 'text' => '<p>x</p>'], ada()); Person::current(ada());
 *     Step::give($post, ['title' => 'Old'], ['title' => 'New'], ada())  →  ''
 *     $post->title  →  'Old'
 *     Step::give($post, ['title' => 'Older'], ['title' => 'Something else'], ada())  →  'It has been changed since.'
 *     Step::give($post, ['title' => 'Older'], ['title' => 'Something else'], ada(), ['title'])  →  ''
 *     $post->title  →  'Older'
 *
 * It can only go back to a place where the person may put something.
 *
 *     $album = make('album', ['title' => 'Summer'], ben()); $photo = make('photo', [], ada());
 *     Step::give($photo, ['place' => $album->id], ['place' => 0], ada())  →  'You cannot post in “Summer”.'
 *     [Step::give($photo, ['place' => $album->id, 'position' => 3], ['place' => 0, 'position' => null], ben()), $photo->place === $album->id, $photo->position]  →  ['', true, 3]
 */
return function (Idea $idea, array $was, array $left, Person $person, array $free = []): string {
    $is = Idea::copyOf($idea);
    $why = '';
    // What it is and where it is come first: the rest depends on that
    $was = array_intersect_key($was, ['kind' => 1]) + array_intersect_key($was, ['place' => 1]) + $was;
    // An answer is where the conversation is
    if ($was['parent'] ?? $idea->parent) { unset($was['place']); }
    $holder = Idea::get((int) ($was['place'] ?? 0));
    if (! empty($was['place']) && ! ($holder && $holder->takes($was['kind'] ?? $idea->kind) && $person->may('fill', $holder))) {
        $why = $holder ? t('You cannot post in “{place}”.', ['place' => $holder->headline(60)]) : t('Where it was does not exist any more.');
        unset($was['place'], $was['position']);
    }
    // Its turn among others is for those who may change what they are in
    $around = isset($was['position']) && ! isset($was['place']) ? Idea::get($idea->place) : null;
    if ($around && ! $person->may('edit', $around)) { $why = t('You cannot change this order.'); unset($was['position']); }
    if (($was['name'] ?? '') !== '' && (Idea::called($was['kind'] ?? $idea->kind, $was['name']) || in_array($idea->kind, ['page', 'space'], true) && Page::taken($was['name']))) { $why = t('Its address is taken.'); unset($was['name']); }
    foreach ($was as $name => $value) {
        if (! in_array($name, $free, true) && json_encode($is[$name] ?? null) !== json_encode($left[$name] ?? null)) { $why = t('It has been changed since.'); continue; }
        $idea->$name = $value;
    }
    $different = array_keys(Idea::diff($is, Idea::copyOf($idea))[1]);
    if ($different === ['position']) { Idea::keep($idea, 'position', $idea->position); } elseif ($different) { $idea->save(); }
    if (isset($was['text']) && $idea->state !== 'draft') { $idea->mentions(); }
    return $why;
};
