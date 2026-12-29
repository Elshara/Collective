<?php
namespace Collective;

/**
 * What can be said about a question: at first which kind of answer it wants and how it is asked; once it is there, everything else.
 *
 *     $fields = Reader::find('Actions/shape_question', 'fields');
 *     array_keys($fields([], ['kind' => 'photo']))  →  ['type', 'ask', 'options', 'formula']
 *     [$fields([], ['kind' => 'photo', 'type' => 'span'])['ask']->default, $fields([], ['kind' => 'photo', 'type' => 'line'])['ask']->default]  →  ['When is it?', '']
 *     $is = $fields([], ['kind' => 'photo', 'question' => 'spot']);
 *     [$is['needed']->default, isset($is['type']), $is['after']->default, $is['after']->options()['-']]  →  ['free', false, 'taken', 'It comes first']
 *     isset($fields([], ['kind' => 'photo', 'question' => 'image'])['needed'])  →  false
 *
 * A question of one's own can be changed in every way, and one that is asked in another one as well.
 *
 *     Action::run('shape_question', null, ['kind' => 'photo', 'type' => 'rows', 'ask' => 'What did you use?'], olivia())->isGood()  →  true
 *     $part = array_values(array_filter(array_keys(Field::asked('photo')), static fn ($name) => str_starts_with($name, 'what')))[0];
 *     $is = $fields([], ['kind' => 'photo', 'question' => $part]);
 *     [$is['type']->default, $is['needed']->default, isset($is['when'])]  →  ['rows', 'asked', true]
 *     $is = $fields([], ['kind' => 'photo', 'question' => "$part.what"]);
 *     [$is['ask']->default, $is['needed']->default, array_keys($is['needed']->options()), isset($is['when'])]  →  ['What is it?', 'must', ['must', 'free'], false]
 */
return function (array $ideas = [], array $values = []): array {
    [$kind, $rows, $row, $in] = Actions::get('shape_question')->row($values);
    $type = is_string($values['type'] ?? null) && Fields::exists($values['type']) ? $values['type'] : (string) ($row['type'] ?? '');
    $said = static fn (string $fact) => t((string) (Fields::find($type)?->facts[$fact] ?? ''));
    if (! $row) {
        return Field::list([
            'type' => Field::answers('', $in !== '') + ['title' => 'Kind of answer', 'ask' => $in === '' ? 'What does it hold as well?' : 'What does each entry hold as well?', 'why' => 'It decides how people answer, and what can be done with the answers later: sort, filter, count.', 'required' => true],
            'ask' => ['title' => 'Question', 'ask' => 'How do you ask for it?', 'help' => 'It can be changed at any time.', 'required' => true, 'isAsked' => true, 'most' => 200, 'example' => 'How long does it take?', 'default' => $said('asks')],
            'options' => ['type' => 'answers', 'title' => 'Answers to choose from', 'ask' => 'Which answers can one choose from?', 'help' => 'One in each line', 'required' => true, 'when' => [['type', 'in', ['choice', 'choices', 'pick']]]],
            'formula' => ['title' => 'Formula', 'ask' => 'How is it calculated?', 'help' => t('With the names of other answers in braces: {names}', ['names' => implode(', ', array_map(static fn ($name) => '{' . $name . '}', Kind::numbers($rows))) ?: '{price} * {number}']), 'required' => true, 'most' => 500, 'when' => [['type', 'is', 'formula']]],
        ]);
    }
    $isBase = ! empty($row['base']);
    $own = array_diff_key((new Field('fields', ['type' => 'fields', 'isInside' => $in !== '']))->fields($row), ['name' => 0, 'base' => 0, 'fields' => 0, 'required' => 0, 'isAsked' => 0, 'off' => 0]);
    // Each says how it is now
    $facts = array_map(static fn ($field) => ['default' => $row[$field->name] ?? $field->default] + $field->facts, $own);
    $list = $in === '' ? $rows : (array) Field::found($rows, $in)['fields'];
    $others = array_filter($list, static fn ($one) => $one['name'] !== $row['name'] && empty($one['off']));
    $names = array_column($list, 'name');
    $before = array_slice($names, 0, (int) array_search($row['name'], $names, true));
    $before = array_values(array_intersect($before, array_column($others, 'name')));
    $called = static fn (array $one): string => (string) (($one['ask'] ?? '') ?: ($one['title'] ?? $one['name']));
    if (isset($facts['type'])) { $facts['type'] = ['default' => $type, 'order' => 2] + Field::answers($type, $in !== '') + ['ask' => 'What kind of answer is it?', 'title' => 'Kind of answer', 'required' => true]; }
    if (isset($facts['when'])) { $facts['when']['among'] = array_column(array_map(static fn ($one) => ['name' => $one['name'], 'field' => new Field($one['name'], $one + ['title' => $one['name']])], $others), 'field', 'name'); }
    $facts['ask'] = ['title' => 'Question', 'ask' => 'How is it asked?', 'required' => true, 'group' => '', 'default' => $called($row)] + ($facts['ask'] ?? []);
    $facts['title'] = ['title' => 'In short', 'ask' => 'What is it called in short?', 'help' => 'This stands beside the answer.', 'required' => true, 'group' => 'More'] + ($facts['title'] ?? []);
    $facts['help'] = ['group' => ''] + ($facts['help'] ?? []);
    if (empty($row['isNeeded']) && ! Fields::find($type)?->computed) {
        $ways = ['must' => $type === 'yes' ? 'It has to be “Yes”' : 'It has to be answered'] + ($in === '' ? ['asked' => 'It is asked, and can be left out', 'free' => 'It is not asked, and can be said besides'] : ['free' => 'It can be left out']);
        $facts['needed'] = ['type' => 'choice', 'title' => 'Has it to be answered?', 'ask' => 'Has it to be answered?', 'options' => $ways, 'required' => true, 'default' => ! empty($row['required']) ? 'must' : (! empty($row['isAsked']) && $in === '' ? 'asked' : 'free'), 'order' => 7];
    }
    $facts['after'] = ['type' => 'choice', 'title' => 'Its place', 'ask' => 'When does its turn come?', 'literal' => true, 'required' => true, 'default' => end($before) ?: '-', 'order' => 8,
        'options' => ['-' => t('It comes first')] + array_column(array_map(static fn ($one) => ['name' => $one['name'], 'says' => t('It comes after “{question}”', ['question' => $called($one)])], $others), 'says', 'name')];
    return Field::list($facts);
};
