<?php
namespace Collective;

/**
 * Returns the actions for which there can be rules, for one kind of content or for all ("*"): name => Word. In a space, those
 * that concern the whole network are left out.
 *
 *     isset(Rule::actions('photo')['pin'])  →  true
 *     isset(Rule::actions('photo')['suspend'])  →  false
 *     [isset(Rule::actions('*')['feature']), isset(Rule::actions('*', true)['feature'])]  →  [true, false]
 */
return function (string $kind = '*', bool $isSpace = false): array {
    $word = $kind === '' || $kind === '*' ? null : Kinds::find($kind);
    $actions = array_filter(Actions::all(), static fn ($action) => (! $action->inner || $action->ruled) && ! $action->as && ! $action->only && (! $action->idea || ($button = Idea::get((int) $action->idea)) && Person::current()->sees($button)) && ! ($isSpace && ($action->isNetwork || in_array($action->group, ['people', 'account', 'network'], true)))
        && (! $word || in_array($action->on, ['kind'], true) || array_intersect(['*', ...$word->names(), $word->group], (array) $action->kinds)));
    uasort($actions, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    return $actions;
};
