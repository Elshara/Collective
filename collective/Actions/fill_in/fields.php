<?php
namespace Collective;

/**
 * Asks for what belongs into the blanks, and who may see it. An answer to something that not everybody can see stays
 * where that is.
 *
 *     $sentence = make('sentence', ['text' => '<p>I like {{flower}}</p>'], ada()); Person::current(ben());
 *     array_keys(Actions::get('fill_in')->fields([$sentence], []))  →  ['said', 'audience', 'place']
 *     array_keys(Actions::get('fill_in')->fields([make('sentence', ['text' => 'I like ___', 'audience' => 'members'], ada())], []))  →  ['said', 'audience']
 *     Setting::set('privacy', 'chosen');
 *     [$own = Action::run('fill_in', $sentence, ['said' => ['flower' => 'roses']], ben())->made->audience, Setting::get('privacy')]  →  ['everyone', 'chosen']
 */
return function (array $ideas, array $values): array {
    $sentence = $ideas[0] ?? null;
    $fields = Field::list(['said' => ['type' => 'sentence', 'title' => 'Your words', 'ask' => 'What do you fill in?', 'says' => (string) $sentence?->text, 'sentence' => $sentence, 'required' => true]]);
    if (! $sentence || $sentence->seen_by === 'me') { return $fields; }
    $isPublic = $sentence->audience === 'everyone';
    $place = $isPublic ? Sentence::home($sentence, Person::current()) : $sentence;
    $more = array_intersect_key(Field::askedIn(Sentence::becomes($sentence, Person::current()), is_scalar($values['place'] ?? null) ? Idea::written((string) $values['place']) : $place), $isPublic ? ['audience' => 0, 'place' => 0] : ['audience' => 0]);
    // Who can see the text can see the answers, unless somebody says otherwise: that is folded, and not asked
    $usual = static fn (Field $field) => $field->name === 'place' ? ($place?->id ?: null) : ($field->required ? 'everyone' : $field->default);
    return $fields + array_map(static fn ($field) => new Field($field->name, ['group' => 'More', 'default' => $usual($field), 'required' => false, 'isAsked' => false] + $field->facts), $more);
};
