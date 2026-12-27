<?php
namespace Collective;

/**
 * Keeps what the sentences about oneself say.
 *
 *     $shape = fn ($values) => Action::run('shape_me', null, $values + ['_form' => '1', 'title' => 'Ada L.', 'city' => 'Rome', 'tags' => 'roses', 'tone' => 'dark', 'scale' => '1.15', 'language' => 'en', 'home' => 'talk', 'audience' => 'members'], ada());
 *     $shape([])->isGood()  →  true
 *     $ada = Idea::get(ada()->id);
 *     [$ada->title, $ada->city, $ada->reading['tone'], $ada->audience]  →  ['Ada L.', 'Rome', 'dark', 'members']
 *     $shape(['title' => ''])->problems  →  ['title' => 'This is needed.']
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $step = Step::take(static function () use ($person, $values) {
        $person->set(array_intersect_key($values, ['title' => 1, 'city' => 1, 'tags' => 1]));
        $person->audience = (string) $values['audience'];
        Choice::set($person, 'reading', ['language' => $values['language'] === 'auto' ? null : $values['language']] + array_intersect_key($values, ['tone' => 1, 'scale' => 1, 'home' => 1]));
        $person->save();
    }, [$person]);
    [$old, $new] = Idea::diff($step->ideas[$person->id], Idea::copyOf($person));
    $outcome->step = History::add($person, 'shape_me', $person, $old ?: null, $new ?: null);
    $outcome->message = $new || $old ? t('Kept.') : t('Nothing has changed.');
    $outcome->go = '/';
};
