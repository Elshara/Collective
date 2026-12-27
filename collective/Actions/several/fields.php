<?php
namespace Collective;

/**
 * Asks which ideas of a list, and what shall be done with them. What the action itself needs to know is asked after that, once for all.
 *
 *     $photo = make('photo', ['title' => 'Roses'], ada()); Person::current(ada());
 *     $fields = Reader::find('Actions/several', 'fields')([], ['of' => '/photos']);
 *     [$fields['which']->options()[$photo->id], isset($fields['what']->options()['delete'])]  →  ['Roses', true]
 *     Reader::find('Actions/several', 'fields')([], ['of' => '/nowhere'])  →  []
 */
return function (array $ideas, array $values): array {
    $view = View::at(is_string($values['of'] ?? null) ? $values['of'] : '');
    if (! $view) { return []; }
    $found = $view->find->ideas(101);
    $all = count($found) > 100 ? ['all' => Text::count($view->count(), 'The one that was found', 'All {n} that were found')] : [];
    $deeds = [];
    foreach ($view->deeds() as $actions) { foreach ($actions as $name => $action) { $deeds[$name] = $action->called('Do'); } }
    return Field::list([
        'which' => ['type' => 'choices', 'title' => 'Which ones?', 'required' => true, 'literal' => true, 'options' => $all + array_map(static fn ($idea) => $idea->headline(80), array_slice($found, 0, 100, true))],
        'what' => ['type' => 'choice', 'title' => 'What to do', 'ask' => 'What do you want to do with them?', 'required' => true, 'literal' => true, 'options' => $deeds],
    ]);
};
