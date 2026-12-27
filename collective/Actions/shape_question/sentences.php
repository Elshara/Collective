<?php
namespace Collective;

/**
 * The sentences about a question. What comes with the program wants its own kind of answer; that is only told.
 *
 *     $say = Reader::find('Actions/shape_question', 'sentences');
 *     $says = $say([], ['kind' => 'photo', 'question' => 'image']);
 *     [$says['what'], str_contains($says['how'], '{needed}'), $say([], ['kind' => 'photo'])]  →  ['People are asked: {ask} The answer is a picture.', false, []]
 *     str_contains($say([], ['kind' => 'photo', 'question' => 'spot'])['how'], '{needed}')  →  true
 *
 * What is called just as it is asked is said once.
 *
 *     [isset($say([], ['kind' => 'album', 'question' => 'cover'])['where']), isset($say([], ['kind' => 'photo', 'question' => 'image'])['where'])]  →  [false, true]
 */
return function (array $ideas = [], array $values = []): array {
    [, , $row] = Actions::get('shape_question')->row($values);
    if (! $row) { return []; }
    $type = Fields::get((string) ($row['type'] ?? 'line'));
    $what = empty($row['base']) ? t('The answer is {type}.') : t('The answer is {noun}.', ['noun' => Field::answers($type->name)['options'][$type->name]]);
    return array_filter(['what' => t('People are asked: {ask}') . ' ' . $what . ($type->is('choice') && empty($row['base']) && isset($row['options']) ? ' ' . t('One can choose from {options}.') : '') . ($type->computed ? ' ' . t('It is calculated like this: {formula}') : ''),
        'how' => ($type->computed ? '' : (empty($row['isNeeded']) ? '{needed}.' : t('It has to be answered.')) . ' ') . '{after}.' . (empty($row['when']) ? '' : ' ' . t('It is asked only if {when}.')),
        'where' => in_array($row['ask'] ?? '', ['', $row['title'] ?? ''], true) ? '' : t('Beside the answer stands: {title}'), 'why' => t('It helps to know: {help}')]);
};
