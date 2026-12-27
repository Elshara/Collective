<?php
namespace Collective;

/**
 * Returns the questions about people that have to be answered here, and that somebody has not answered yet: name => Field.
 *
 *     $person = person_called('dora');
 *     $person->missing()  →  []
 *     Action::run('shape_question', null, ['kind' => 'person', 'type' => 'line', 'ask' => 'What do you grow?'], olivia());
 *     [$person->missing(), Action::run('shape_question', null, ['kind' => 'person', 'question' => 'what_do_you_grow', 'needed' => 'must'], olivia())->isGood()]  →  [[], true]
 *     array_keys($person->missing())  →  ['what_do_you_grow']
 *     $person->set(['what_do_you_grow' => 'Beans']);
 *     $person->missing()  →  []
 */
return function (Person $person): array {
    if (! $person->id) { return []; }
    $values = $person->values();
    return array_filter(Field::asked('person'), static fn ($field) => $field->required && $field->name !== 'title' && in_array($values[$field->name] ?? null, [null, '', []], true) && $field->applies($values));
};
