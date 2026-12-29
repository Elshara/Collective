<?php
namespace Collective;

/**
 * Returns what can be chosen for a list: how it is shown, what comes first, and whether one wants to begin with it. Which of them to
 * see is asked by the action "only".
 *
 *     Person::current(ada());
 *     $fields = Reader::find('Actions/set_view', 'fields')([], ['of' => '/photos']);
 *     [isset($fields['display']->options()['gallery']), isset($fields['start']), isset($fields['everyone'])]  →  [true, true, false]
 *     Person::current(Person::guest());
 *     isset(Reader::find('Actions/set_view', 'fields')([], ['of' => '/photos'])['start'])  →  false
 *     Reader::find('Actions/set_view', 'fields')([], ['of' => '/nowhere'])  →  []
 */
return function (array $ideas, array $values): array {
    $view = View::at(is_string($values['of'] ?? null) ? $values['of'] : '');
    if (! $view) { return []; }
    $person = Person::current();
    $displays = $view->displays();
    $groups = array_map(static fn ($field) => t((string) $field->title), array_filter($view->fields(), static fn ($field, $name) => in_array($name, ['kind', 'person', 'place', 'tags'], true) || $field->type()->is('choice') || $field->type()->is('yes'), ARRAY_FILTER_USE_BOTH));
    $choice = static fn (string $title, string $ask, array $options, array $more = []) => $more + ['type' => 'choice', 'title' => $title, 'ask' => $ask, 'options' => $options, 'literal' => true, 'required' => true, 'question' => 'how'];
    return Field::list(array_filter([
        'display' => count($displays) > 1 ? View::looks($displays) + ['icon' => 'layout-grid', 'title' => 'Shown as', 'ask' => 'How do you want to see it?', 'required' => true, 'question' => 'how'] : null,
        'sort' => count($sorts = $view->sorts()) > 1 ? $choice('Order', 'What comes first?', $sorts, ['icon' => 'arrow-up-down']) : null,
        'turn' => ['type' => 'yes', 'icon' => 'arrow-down-up', 'title' => 'The other way round', 'ask' => 'Do you want to see it the other way round?', 'question' => 'how', 'group' => 'More'],
        'group' => $groups && ($view->facts['groups'] ?? true) ? $choice('Divided by', 'What shall it be divided by?', $groups, ['icon' => 'group', 'required' => false, 'without' => 'Do not divide it', 'group' => 'More']) : null,
        'size' => $choice('How many at once', 'How many do you want to see at once?', ['10' => '10', '20' => '20', '50' => '50', '100' => '100'], ['icon' => 'list-ordered', 'group' => 'More']),
        'start' => $person->id ? ['type' => 'choice', 'icon' => 'house', 'title' => 'What I see first', 'ask' => 'Shall the network begin with it?', 'options' => ['me' => 'Yes, when I come'] + ($person->may('configure') ? ['everyone' => 'Yes, for everybody who has not chosen anything else'] : []), 'without' => 'No', 'question' => 'why', 'group' => 'More'] : null,
        'shortcut' => $person->id ? ['type' => 'line', 'icon' => 'signpost', 'title' => 'Shortcut', 'ask' => 'Under which name shall it stand in the menu “View”?', 'most' => 60, 'question' => 'why', 'group' => 'More'] : null,
        'everyone' => $person->may('configure') ? ['type' => 'yes', 'icon' => 'users', 'title' => 'Like this for everybody', 'ask' => 'Shall everybody see it like this who has not chosen anything else?', 'question' => 'who', 'group' => 'More'] : null,
    ]));
};
