<?php
namespace Collective;

/**
 * Returns what a format can let visitors begin before they have an account: name of the action => how it is said. They say who they
 * are at the end, and what they have begun is kept. By itself, a format lets them do nothing but look.
 *
 *     Kind::welcomes(Kinds::get('event'))  →  ['publish' => 'add one', 'like' => 'react', 'reply' => 'comment', 'follow' => 'follow', 'attend' => 'say whether they come']
 *     Kind::welcomes(Kinds::get('space'))  →  ['publish' => 'add one', 'follow' => 'follow', 'join' => 'join']
 *     array_keys(Kind::welcomes(Kinds::get('news')))  →  ['like', 'reply', 'follow']
 */
return function (Word $kind): array {
    $can = array_filter(Actions::all(), static fn ($action) => $action->begins && in_array('member', (array) ($kind->who[$action->name] ?? $action->who), true)
        && ($action->on === 'kind' || array_intersect([...$kind->names(), $kind->group], (array) $action->kinds) || in_array('*', (array) $action->kinds, true) && $kind->is('sentence'))
        && ! ($action->name === 'reply' && ! $kind->talk) && ! ($action->name === 'like' && ! $kind->reacts));
    uasort($can, static fn ($a, $b) => ($b->on === 'kind') <=> ($a->on === 'kind') ?: [$a->group !== 'react', $a->order] <=> [$b->group !== 'react', $b->order]);
    return array_map(static fn ($action) => t((string) $action->begins), $can);
};
