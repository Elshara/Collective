<?php
namespace Collective;

/**
 * Returns what a permission can be about: everything ("*"), or one kind of content; name => title. In a space, only what is there.
 *
 *     array_slice(Rule::kinds(), 0, 2)  →  ['*' => 'Everything', 'post' => 'Posts']
 *     [isset(Rule::kinds()['person']), isset(Rule::kinds(make('space', ['title' => 'Bees'], ada()))['person'])]  →  [true, false]
 */
return function (?Idea $space = null): array {
    $kinds = Kind::used($space) + ($space ? [] : array_intersect_key(Kinds::all(), array_flip(['comment', 'person', 'space', 'message', 'page', 'automation', 'view', 'action', 'kind'])));
    return ['*' => t('Everything')] + array_map(static fn ($word) => $word->called('Many'), $kinds);
};
