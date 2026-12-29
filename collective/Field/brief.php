<?php
namespace Collective;

/**
 * Returns the names of the fields that lists show besides the title: those with the fact "brief".
 *
 *     [Field::brief('step'), Field::brief('product'), Field::brief('post')]  →  [['helpers', 'ends'], ['deal', 'price', 'spot'], ['spot']]
 *
 * In a format that somebody has made, these are the questions whose answers are short and speak for themselves, such as a price, a day or one of several answers.
 *
 *     Action::run('shape', null, ['title' => 'Offer', 'parts' => ['new_money', 'new_picture', 'text', 'new_duration', 'new_lines'], 'display' => 'cards', 'sort' => 'newest', 'sees' => 'each', 'who' => 'member'], cora());
 *     Field::brief('offer')  →  ['price', 'duration']
 */
return function (string $kind): array {
    $isOwn = (bool) Kinds::find($kind)?->idea;
    return array_keys(array_filter(Field::all($kind), static fn ($field) => (bool) ($field->brief ?? ($isOwn && ! $field->auto && ! in_array($field->name, Idea::INNER, true) && $field->show !== 'none' && $field->type()->isBrief))));
};
