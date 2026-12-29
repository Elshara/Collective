<?php
namespace Collective;

/**
 * Puts the answers that an example suggests into the questions of an action: each of them is asked, and the answer is there already.
 *
 *     Kind::blank(); Person::current(olivia());
 *     $fields = Example::suggest(Example::at('forum.topic'), Action::fields(Actions::get('shape')));
 *     [$fields['title']->default, $fields['sort']->default, $fields['sort']->isAsked, $fields['guests']->isAsked]  →  ['Topic', 'active', true, null]
 *
 * Where several answers can be ticked, those that are suggested stand first, in the order in which they are suggested: so a picture that is meant to stand above
 * the text does.
 *
 *     $field = new Field('parts', ['type' => 'choices', 'options' => ['text' => 'Text', 'price' => 'Price', 'picture' => 'Picture']]);
 *     array_keys(Example::suggest(['with' => ['parts' => ['picture', 'text']]], ['parts' => $field])['parts']->options())  →  ['picture', 'text', 'price']
 */
return function (?array $step, array $fields): array {
    foreach (array_intersect_key($step['with'] ?? [], $fields) as $name => $value) {
        $facts = $fields[$name]->facts;
        if (is_array($value) && array_is_list($value) && is_array($facts['options'] ?? null)) { $facts['options'] = array_replace(array_intersect_key(array_flip(array_filter($value, 'is_string')), $facts['options']), $facts['options']); }
        $fields[$name] = new Field($name, ['isAsked' => true, 'default' => $value] + $facts);
    }
    return $fields;
};
