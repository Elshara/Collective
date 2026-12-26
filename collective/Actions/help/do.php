<?php
namespace Collective;

/**
 * Whoever wants to do something puts the own name there, or takes it away again.
 *
 *     $project = make('project', ['open' => 'members'], ada()); $step = make('step', ['place' => $project->id], ada());
 *     Action::run('help', $step, [], ben())->message  →  'Thank you! Your name is there now.'
 *     [$step->helpers, Link::exists(ben()->id, 'helps', $step->id)]  →  [[ben()->id], true]
 *     Action::run('help', $step, [], ben())->message  →  'Your name is no longer there.'
 *     [$step->helpers, Link::exists(ben()->id, 'helps', $step->id)]  →  [null, false]
 *     Action::run('help', make('step', ['place' => make('project', [], ada())->id], ada()), [], ben())->isGood()  →  false
 */
return function (Idea $idea, array $values, Person $person): void {
    $name = array_key_first(array_filter(Field::all($idea->kind), static fn ($field) => (bool) $field->helps));
    $people = array_map('intval', (array) $idea->$name);
    $isIn = in_array($person->id, $people, true);
    $becomes = match ($values['state'] ?? '') { 'on' => true, 'off' => false, default => ! $isIn };
    if ($becomes !== $isIn) { $idea->$name = $becomes ? [...$people, $person->id] : array_values(array_diff($people, [$person->id])); }
};
