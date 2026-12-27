<?php
namespace Collective;

/**
 * Returns the questions that lead to some of the ideas in a list: what to go by, how to compare, and with what. What makes no sense is
 * not asked: a yes or no needs nothing to compare with.
 *
 *     $ask = static fn (array $said) => Reader::find('Actions/only', 'fields')([], ['of' => '/photos'] + $said);
 *     [array_keys($ask([])), isset($ask([])['by']->options()['tags'])]  →  [['by'], true]
 *     array_keys($ask(['by' => 'words']))  →  ['by', 'value']
 *     array_keys($ask(['by' => 'published']))  →  ['by', 'how']
 *     $ask(['by' => 'published', 'how' => 'past'])['value']->type  →  'number'
 *     array_keys($ask(['by' => 'published', 'how' => 'filled']))  →  ['by', 'how']
 */
return function (array $ideas, array $values): array {
    $view = View::at(is_string($values['of'] ?? null) ? $values['of'] : '');
    if (! $view) { return []; }
    $fields = $view->fields();
    $by = is_string($values['by'] ?? null) ? $values['by'] : '';
    $asked = ['by' => ['type' => 'choice', 'title' => 'Go by', 'ask' => 'What do you want to go by?', 'required' => true, 'literal' => true,
        'options' => (($view->facts['words'] ?? '') === false ? [] : ['words' => t('Words in it')]) + array_map(static fn ($field) => t((string) $field->title), $fields)]];
    if ($by === 'words') { return Field::list($asked + ['value' => ['type' => 'line', 'title' => 'Words', 'ask' => 'Which words?', 'help' => 'Also #tags, "whole sentences" and -without', 'required' => true, 'most' => 200]]); }
    $field = $fields[$by] ?? null;
    if (! $field) { return Field::list($asked); }
    $type = $field->type();
    $sort = $type->is('yes') ? 'yes' : ($type->is('moment') || $type->is('date') ? 'time' : ($type->is('number') || $type->is('money') || $type->is('rating') ? 'number' : ($type->is('person') ? 'person' : ($type->is('place') ? 'place' : ($type->is('tags') || $type->is('choices') ? 'list' : 'text')))));
    $conditions = array_filter(Conditions::all(), static fn ($word) => ! $word->inner && (array_intersect((array) $word->suits, [$sort]) || in_array($sort, ['person', 'place'], true) && in_array($word->name, ['is', 'empty', 'filled'], true)) && ! in_array($word->takes, ['two', 'relation', 'values'], true));
    uasort($conditions, static fn ($a, $b) => $a->order <=> $b->order);
    $title = t((string) $field->title);
    $asked['how'] = ['type' => 'choice', 'title' => 'How', 'ask' => t('{field} …', ['field' => $title]), 'required' => true, 'literal' => true, 'options' => array_map(static fn ($word) => t((string) $word->title), $conditions)];
    $takes = (string) (Conditions::find(is_string($values['how'] ?? null) ? $values['how'] : '')?->takes ?? 'value');
    if (! isset($conditions[$values['how'] ?? '']) || $takes === '') { return Field::list($asked); }
    $asks = t('{field}: which value?', ['field' => $title]);
    $asked['value'] = ['title' => 'Value', 'ask' => $asks, 'required' => true] + match (true) {
        in_array($takes, ['days', 'number'], true) => ['type' => 'number', 'ask' => $takes === 'days' ? t('How many days?') : $asks],
        $takes === 'time' => ['type' => 'date'],
        $type->is('choice') || $type->is('choices') => ['type' => 'choice', 'options' => $field->options(), 'literal' => true],
        $type->is('person') => ['type' => 'person'],
        $type->is('place') => ['type' => 'place'],
        default => ['type' => 'line', 'most' => 200],
    };
    return Field::list($asked);
};
