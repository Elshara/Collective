<?php
namespace Collective;

/**
 * Shows the pictures of some people next to each other, and says how many there are.
 *
 *     $html = (string) Idea::faces([ada()->id, ben()->id], '5 people come', '/events/1#guests');
 *     [substr_count($html, 'class="avatar'), str_contains($html, '<a href="/events/1#guests">5 people come</a>')]  →  [2, true]
 *     Idea::faces([], '')->isEmpty()  →  true
 */
return function (array $ids, string|Html $text, string $address = ''): Html {
    if (! $ids) { return Html::raw(''); }
    $people = array_slice(array_values(Idea::many(array_slice($ids, 0, 8))), 0, 6);
    return Html::div(['class' => 'faces'], Html::span(['class' => 'faces-row', 'aria-hidden' => 'true'], array_map(static fn ($one) => Idea::avatar($one, 'small', false), $people)), $address === '' ? Html::span($text) : Html::a(['href' => $address], $text));
};
