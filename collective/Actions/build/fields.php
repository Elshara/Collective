<?php
namespace Collective;

/**
 * The question that is being answered, as a field; nothing if somebody has just written something.
 *
 *     Person::current(ada()); $event = Talk::begin(Kinds::get('event'), 'Picnic');
 *     array_keys((Actions::get('build')->part('fields'))([], ['draft' => $event->id, 'ask' => 'time']))  →  ['time']
 *     (Actions::get('build')->part('fields'))([], ['words' => 'Hello'])  →  []
 */
return function (array $ideas, array $values): array {
    // The pop-up "Add" sends files as well
    if (! empty($values['add'])) { return Field::list(['files' => ['type' => 'files', 'title' => 'Pictures and files', 'many' => true, 'most' => 40]]); }
    $draft = Idea::get((int) (is_scalar($values['draft'] ?? null) ? $values['draft'] : 0));
    $field = $draft && is_string($values['ask'] ?? null) && Person::current()->may('edit', $draft) ? Field::askedIn($draft->kind, Idea::get($draft->place))[$values['ask']] ?? null : null;
    return $field ? [$field->name => new Field($field->name, ['required' => false, 'needs' => null, 'when' => null] + $field->facts)] : [];
};
