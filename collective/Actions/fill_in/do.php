<?php
namespace Collective;

/**
 * Makes an idea of its own from a text with blanks. It belongs to whoever has filled it in; blanks that are still open can
 * be filled in by the next.
 *
 *     $sentence = make('sentence', ['text' => '<p>I want to learn {{what}} with {{who}}.</p>'], ada());
 *     $first = Action::run('fill_in', $sentence, ['said' => ['what' => 'the cello']], ben())->made;
 *     [$first->kind, $first->person === ben()->id, Text::plain($first->text), $first->fills]  →  ['sentence', true, 'I want to learn the cello with ___.', [$sentence->id]]
 *     $second = Action::run('fill_in', $first, ['said' => ['who' => '@ben']], cora())->made;
 *     [Text::plain($second->text), $second->fills]  →  ['I want to learn the cello with @ben.', [$sentence->id, $first->id]]
 *     [Sentence::people($sentence), Sentence::people($sentence, 'what=the cello')]  →  [2, 2]
 *     Db::column("SELECT type FROM {notice} WHERE person = ? ORDER BY id", [ada()->id])  →  ['fill_in']
 *     Db::value("SELECT others FROM {notice} WHERE person = ? AND type = 'fill_in'", [ada()->id])  →  1
 *     Db::column("SELECT type FROM {notice} WHERE person = ? ORDER BY id", [ben()->id])  →  ['fill_in']
 *     Action::run('fill_in', $sentence, ['said' => ['what' => 'The cello']], person_called('emil'));
 *     Db::column("SELECT type FROM {notice} WHERE person = ? ORDER BY id", [cora()->id])  →  ['same']
 *     $secret = make('sentence', ['text' => 'My wish: ___', 'seen_by' => 'me'], ada());
 *     $wish = Action::run('fill_in', $secret, ['said' => ['1' => 'peace']], ben())->made;
 *     [ada()->sees($wish), ben()->sees($wish), person_called('dora')->sees($wish)]  →  [true, true, false]
 */
return function (Idea $sentence, array $values, Person $person, Outcome $outcome): Idea {
    $said = (array) ($values['said'] ?? []);
    if (! $said) { throw new Problem(t('Please fill in at least one blank.'), 'said'); }
    $isPublic = $sentence->audience === 'everyone';
    $isSecret = $sentence->seen_by === 'me';
    $answer = Idea::make(Sentence::becomes($sentence, $person), ['title' => Sentence::fill($sentence->title, $said, true), 'text' => Sentence::fill($sentence->text, $said), 'language' => $sentence->language,
        'fills' => array_slice([...(array) $sentence->fills, $sentence->id], -50), 'place' => $isSecret ? 0 : ($isPublic ? (int) ($values['place'] ?? Sentence::home($sentence, $person)?->id) : $sentence->id), 'audience' => $isSecret ? 'people' : (string) ($values['audience'] ?? '')], $person);
    Idea::publish($answer, $person, $outcome, ! $isPublic || $isSecret);
    if ($isSecret) { Link::add($answer->id, 'invites', $sentence->person); }
    $sentence->liven();
    $outcome->go = $answer->url();
    return $answer;
};
