<?php
namespace Collective;

/**
 * Shows what two people have in common: interests, spaces, and people whom both follow. It helps to start a conversation.
 *
 *     $dora = person_called('dora'); Link::add(ada()->id, 'follows', $dora->id); Link::add(ben()->id, 'follows', $dora->id);
 *     str_contains(Suggest::shared(ada(), ben()), 'dora')  →  true
 *     Suggest::shared(ada(), cora())  →  null
 */
return function (Person $one, Person $other): ?Html {
    $both = array_intersect(Link::targets($one->id, 'follows'), Link::targets($other->id, 'follows'));
    $spaces = array_intersect(Link::targets($one->id, 'member'), Link::targets($other->id, 'member'));
    $tags = array_intersect(array_map('mb_strtolower', (array) $one->tags), array_map('mb_strtolower', (array) $other->tags));
    if (! $both && ! $spaces && ! $tags) { return null; }
    $links = static fn (array $ids) => Html::join(array_map(static fn ($thing) => Html::a($thing->headline(40), ['href' => $thing->url()]), Thing::many(array_slice($ids, 0, 8))), ', ');
    return Html::section(['class' => 'card'], Html::h2(t('You have in common')), Html::dl(['class' => 'facts'], $tags ? Html::div(Html::dt(t('Interests')), Html::dd(implode(', ', $tags))) : null, $both ? Html::div(Html::dt(t('You both follow')), Html::dd($links($both))) : null, $spaces ? Html::div(Html::dt(t('Spaces')), Html::dd($links($spaces))) : null));
};
