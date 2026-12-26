<?php
namespace Collective;

/**
 * Returns the kind of what somebody makes by filling in a text: the same if they may post that, else a sentence.
 *
 *     [Sentence::becomes(make('article', ['title' => 'My week', 'text' => '___ was good.']), ben()), Sentence::becomes(make('comment', ['text' => 'I like ___.']), ben())]  →  ['article', 'sentence']
 */
return function (Idea $sentence, Person $person): string {
    $kind = $sentence->word();
    return $kind->group === 'content' && ! $kind->isPart && ! array_filter(Field::asked($kind->name), static fn ($field) => $field->required && ! in_array($field->name, ['title', 'text'], true)) && $person->may('publish', Idea::make($kind->name, [], $person)) ? $kind->name : 'sentence';
};
