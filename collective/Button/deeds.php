<?php
namespace Collective;

/**
 * Returns what a button can do with ideas of some kinds, or with one idea: name => what the program can do with each of them, either for
 * every member or for those who look after them. Who may do it is decided when somebody sees the button, as everywhere.
 *
 *     Person::current(olivia());
 *     $names = static fn (array $kinds, ?Idea $idea = null) => array_keys(Button::deeds($kinds, $idea));
 *     array_values(array_intersect(['like', 'save', 'follow', 'attend', 'edit'], $names(['event'])))  →  ['like', 'save', 'follow', 'attend', 'edit']
 *     array_values(array_intersect(['like', 'save', 'follow', 'attend', 'edit'], $names(['event', 'post'])))  →  ['like', 'save', 'follow', 'edit']
 *     array_values(array_intersect(['join', 'like'], $names([], make('space', [], ada()))))  →  ['join']
 */
return function (array $kinds, ?Idea $idea = null): array {
    $person = Person::current();
    $newcomer = Person::newcomer();
    // One of each, by somebody else: what does everybody meet?
    $samples = $idea ? [$idea] : array_map(static fn ($kind) => Idea::make($kind, [], $kind === 'person' ? null : $person), $kinds);
    $fits = static fn (Word $action) => ! array_filter($samples, static fn ($one) => ! Action::fits($action, $one, $newcomer) && ! Action::fits($action, $one, $person));
    $deeds = array_filter(Actions::all(), static fn ($action) => ! $action->inner && ! $action->idea && ! in_array($action->on, ['kind', 'nothing', 'all'], true) && ! in_array($action->name, ['attach', 'fill'], true) && $fits($action));
    // First what everybody comes for, then what is for those who look after it
    $rank = array_flip(['use', 'react', 'make', 'members', 'people', 'safety', 'manage', 'moderate']);
    uasort($deeds, static fn ($a, $b) => [$rank[$a->group] ?? 9, $a->order, $a->name] <=> [$rank[$b->group] ?? 9, $b->order, $b->name]);
    return $deeds;
};
