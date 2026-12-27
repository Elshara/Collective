<?php
namespace Collective;

/**
 * Reads the answers from which people can choose: one in each line. Each keeps the name that it has in the program, also if somebody
 * writes it a little differently; a new one can bring its name along.
 *
 *     $field = new Field('options', ['type' => 'answers']);
 *     $field->read("Small\ns = Large one\n")  →  ['Small' => 'Small', 's' => 'Large one']
 *     $field->read("Small\nLarge ones\nHuge", ['Small', 's = Large one'])  →  ['Small' => 'Small', 's' => 'Large ones', 'Huge' => 'Huge']
 *     [$field->read(['s' => 'Small', 'two words' => 'Large']), $field->read(''), $field->read(['Small', 'Large'])]  →  [['s' => 'Small', 'two words' => 'Large'], null, ['Small' => 'Small', 'Large' => 'Large']]
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    $map = static fn (mixed $given): array => (new Field('options', ['type' => 'choice', 'options' => $given ?: [], 'literal' => true]))->options();
    $isMap = is_array($sent) && ! array_is_list($sent);
    $titles = Fields::get('lines')->part('read')($field, $isMap ? array_values($sent) : $sent);
    if (! $titles) { return null; }
    if ($isMap && count($titles) === count($sent)) { return array_combine(array_map(static fn ($name) => mb_substr(Input::clean((string) $name), 0, 200), array_keys($sent)), $titles); }
    $given = $map($titles);
    $named = array_filter($given, static fn ($title, $name) => (string) $name !== $title, ARRAY_FILTER_USE_BOTH);
    $kept = $before ? Field::reworded(array_diff_key($map($before), $named), array_values(array_diff_key($given, $named))) : array_diff_key($given, $named);
    // In the order in which they have been written
    $names = array_map('strval', array_flip($kept + $named));
    $answers = [];
    foreach ($given as $title) { $answers[$names[$title]] = $title; }
    return $answers;
};
