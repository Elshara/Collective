<?php
namespace Collective;

/**
 * Lets people write to whoever offers something.
 *
 *     $offer = make('product', ['title' => 'Spade'], ada()); Person::current(ben());
 *     str_contains($offer->word()->inside($offer), "/do/write?about=" . ada()->id)  →  true
 *     $offer->stock = 0;
 *     str_contains($offer->word()->inside($offer), 'Sold out')  →  true
 */
return function (Thing $offer, bool $isWhole = false): Html {
    $person = Person::current();
    $isGone = $offer->stock === 0 || $offer->stock === '0';
    $write = $person->id && $offer->person !== $person->id && ! $isGone && Action::fits(Actions::get('write'), $offer->author(), $person);
    return Html::div(['class' => 'row'], $isGone ? Html::span(t('Sold out'), ['class' => 'badge']) : null,
        $write ? Html::a(['href' => "/do/write?about=$offer->person&text=" . rawurlencode($offer->url(true) . ' '), 'class' => 'button main-button small-button', 'data-does' => 'ask', 'rel' => 'nofollow'], Icon::show('mail'), t('Write to {name}', ['name' => $offer->author()->title])) : null);
};
