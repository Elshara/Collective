<?php
namespace Collective;

/**
 * Lets a format ask one more question, or asks one differently. Each part of it counts at once.
 *
 *     $ask = static fn ($values, $who = null) => Action::run('shape_question', null, $values + ['kind' => 'photo'], $who ?? olivia());
 *     $row = static fn ($name) => Field::found(Kind::asIdea('photo')['fields'], $name);
 *     $ask(['type' => 'choice', 'ask' => 'How large is it?', 'options' => "Smal\nLarge"])->go  →  '/do/shape_question?kind=photo&question=how_large_is_it'
 *     [$row('how_large_is_it')['ask'], $row('how_large_is_it')['isAsked'], Field::asked('photo')['how_large_is_it']->options()]  →  ['How large is it?', true, ['Smal' => 'Smal', 'Large' => 'Large']]
 *     $photo = make('photo', ['how_large_is_it' => 'Smal'], ada());
 *     $ask(['question' => 'how_large_is_it', 'options' => "Small\nLarge\nHuge"])->isGood()  →  true
 *     Field::asked('photo')['how_large_is_it']->text($photo->how_large_is_it)  →  'Small'
 *     [$ask(['question' => 'how_large_is_it', 'ask' => 'Which size is it?'])->isGood(), Field::asked('photo')['how_large_is_it']->title]  →  [true, 'Which size is it?']
 *     [$ask(['question' => 'how_large_is_it', 'title' => 'Size'])->isGood(), $ask(['question' => 'how_large_is_it', 'ask' => 'How large is it?'])->isGood(), Field::asked('photo')['how_large_is_it']->title]  →  [true, true, 'Size']
 *     $ask(['question' => 'how_large_is_it', 'needed' => 'must', 'after' => '-'])->isGood()  →  true
 *     [array_key_first(Field::asked('photo')), Field::asked('photo')['how_large_is_it']->required]  →  ['how_large_is_it', true]
 *
 * A question can hold others: a list in which every entry has several answers.
 *
 *     $ask(['type' => 'rows', 'ask' => 'What did you use?'])->go  →  '/do/shape_question?kind=photo&question=what_did_you_use'
 *     $ask(['in' => 'what_did_you_use', 'type' => 'number', 'ask' => 'How much?'])->go  →  '/do/shape_question?kind=photo&question=what_did_you_use.how_much'
 *     array_column($row('what_did_you_use')['fields'], 'ask', 'name')  →  ['what' => 'What is it?', 'how_much' => 'How much?']
 *     $ask(['question' => 'what_did_you_use.how_much', 'needed' => 'must', 'after' => '-'])->isGood()  →  true
 *     [array_column($row('what_did_you_use')['fields'], 'name'), $row('what_did_you_use.how_much')['required']]  →  [['how_much', 'what'], true]
 *
 * What comes with the program can be asked differently as well.
 *
 *     $ask(['question' => 'spot', 'ask' => 'Where was that?', 'needed' => 'asked'])->isGood()  →  true
 *     [Field::asked('photo')['spot']->ask, Field::asked('photo')['spot']->isAsked, Field::asked('photo')['spot']->title]  →  ['Where was that?', true, 'Location']
 *     [$ask(['type' => 'choice', 'ask' => 'Which?'])->problems, $ask(['type' => 'line', 'ask' => 'Why?'], ada())->isGood()]  →  [['options' => 'This is needed.'], false]
 *     $ask(['kind' => 'nonsense', 'type' => 'line', 'ask' => 'Why?'])->isGood()  →  false
 *     [$ask(['type' => 'line', 'ask' => 'how large is it?'])->problems, $ask(['question' => 'spot', 'ask' => 'How large is it?'])->problems]  →  [['ask' => 'This is asked already.'], ['ask' => 'This is asked already.']]
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): Idea {
    [$kind, $rows, $row, $in] = Actions::get('shape_question')->row($values);
    if (! $kind) { throw new Problem(t('There is no such format.'), '', 404); }
    $list = static fn (array $rows): array => array_column($in === '' ? $rows : (array) (Field::found($rows, $in)['fields'] ?? []), 'name');
    $had = $list($rows);
    $isNew = ! $row;
    // Whoever asks twice has pressed twice, or has forgotten the first one
    $says = static fn (array $one): string => mb_strtolower((string) (($one['ask'] ?? '') ?: ($one['title'] ?? '')));
    foreach ($in === '' ? $rows : (array) (Field::found($rows, $in)['fields'] ?? []) as $one) {
        if (empty($one['off']) && $one['name'] !== ($row['name'] ?? '') && $says($one) === mb_strtolower(trim((string) ($values['ask'] ?? ''))) && $says($one) !== mb_strtolower((string) ($row['ask'] ?? ''))) { throw new Problem(t('This is asked already.'), 'ask'); }
    }
    if ($isNew) {
        $row = Field::begun((string) $values['type'], trim((string) $values['ask']), $had) + array_filter(['options' => $values['options'] ?? null, 'formula' => $values['formula'] ?? null]);
        // In a question that holds others, there is only "has to be answered" or not
        if ($in !== '') { unset($row['isAsked']); }
        $rows = Field::placed($rows, ($in === '' ? '' : "$in.") . ($row['name'] ?? ''), $row);
    } else {
        $path = (string) $values['question'];
        $fields = Actions::get('shape_question')->fields([], array_intersect_key($values, ['kind' => 1, 'question' => 1]));
        $needed = $values['needed'] ?? null;
        $new = array_intersect_key($values, $fields);
        // Until somebody calls it differently, the question is its name
        $asks = (string) (($row['ask'] ?? '') ?: ($row['title'] ?? ''));
        if (($new['title'] ?? '') === $asks && ($new['ask'] ?? '') !== '' && $new['ask'] !== $asks) { $new['title'] = mb_substr((string) $new['ask'], 0, 100); }
        // What is asked by itself does not stand among what is rare
        if ($needed !== null) { $new += ['required' => $needed === 'must', 'isAsked' => $needed === 'asked'] + ($needed === 'free' ? [] : ['group' => '']); $new = array_intersect_key(['group' => $needed === 'free' ? $new['group'] ?? '' : ''], $new) + $new; }
        if (($new['type'] ?? '') !== ($row['type'] ?? '') && in_array($new['type'] ?? '', ['rows', 'group'], true) && empty($row['fields'])) { $new['fields'] = Field::begun($new['type'])['fields']; }
        $after = (string) $values['after'];
        $rows = Field::placed($rows, $path, array_diff_key($new, ['needed' => 0, 'after' => 0]) + $row, $after === $fields['after']->default ? null : ($after === '-' ? '' : $after));
    }
    $idea = Kind::asks(Kind::own($kind, $person), $rows)->save();
    Words::forget();
    $rows = Kind::asIdea($kind->name)['fields'];
    // Its name in the program may be another one now, if its kind of answer has changed
    $is = $isNew || ! Field::found($rows, $path) ? (string) (array_values(array_diff($list($rows), $had))[0] ?? '') : '';
    $part = $is === '' ? ($path ?? '') : ($in === '' ? $is : "$in.$is");
    $outcome->message = $isNew ? t('It is asked now.') : t('Kept.');
    $outcome->result = $part;
    $outcome->go = '/do/shape_question?' . http_build_query(['kind' => $kind->name, 'question' => $part], '', '&', PHP_QUERY_RFC3986);
    return $idea;
};
