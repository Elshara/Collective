<?php
namespace Collective;

/**
 * What is asked about a field that somebody makes. Only the first questions are open; the others have good answers
 * already. About a field that comes with the program ("base"), only the words are asked and whether it is needed.
 *
 *     $field = new Field('fields', ['type' => 'fields']);
 *     array_slice(array_keys($field->fields()), 0, 6)  →  ['title', 'type', 'options', 'kinds', 'formula', 'fields']
 *     isset($field->fields(['base' => true, 'name' => 'title'])['type'])  →  false
 *     $inside = $field->fields(['type' => 'rows'])['fields'];
 *     isset($inside->fields(['type' => 'line'])['fields'])  →  false
 */
return function (Field $field, ?array $row = null): array {
    $isBase = ! empty($row['base']);
    $type = is_string($row['type'] ?? null) ? $row['type'] : 'line';
    $holds = in_array($type, ['rows', 'group'], true);
    $more = ['group' => 'More'];
    $facts = ['name' => ['type' => 'hidden'], 'base' => ['type' => 'hidden'], 'title' => ['title' => 'What is it called?', 'required' => ! $isBase, 'most' => 100, 'order' => 1]];
    if (! $isBase) {
        $facts += [
            'type' => ['type' => 'choice', 'title' => 'What goes into it?', 'required' => true, 'default' => 'line', 'order' => 2, 'options' => static fn () => array_merge(...array_values(Field::types($type, (bool) $field->isInside))), 'groups' => static fn () => array_merge(...array_map(static fn ($group, $of) => array_fill_keys(array_keys($of), $group), array_keys($all = Field::types($type, (bool) $field->isInside)), $all))],
            'options' => ['type' => 'answers', 'title' => 'Answers to choose from', 'ask' => 'Which answers can one choose from?', 'help' => 'One in each line', 'required' => true, 'order' => 3, 'when' => [['type', 'in', ['choice', 'choices', 'pick']]]],
            'kinds' => ['type' => 'kinds', 'title' => 'Which ideas can be chosen?', 'help' => 'Without a choice, it can be any', 'order' => 4, 'when' => [['type', 'in', ['idea', 'ideas']]]],
            'formula' => ['title' => 'Formula', 'ask' => 'How is it calculated?', 'help' => 'With the names of other fields in braces, such as {price} * {number}', 'required' => true, 'most' => 500, 'order' => 5, 'when' => [['type', 'is', 'formula']]],
        ];
        // A field in a field has no room for more until it is known to hold some; otherwise this would never end
        if ($holds || ! $field->isInside) { $facts['fields'] = ['type' => 'fields', 'title' => 'Fields in it', 'required' => true, 'isInside' => true, 'order' => 6, 'when' => [['type', 'in', ['rows', 'group']]]]; }
        $facts['required'] = ['type' => 'yes', 'title' => 'Has to be filled in', 'order' => 7];
        if (! $field->isInside) { $facts['isAsked'] = ['type' => 'yes', 'title' => 'Is asked for each one, and can be left out', 'order' => 8, 'when' => [['required', 'no', '']]]; }
        $facts['ask'] = ['title' => 'How is it asked?', 'help' => 'As a whole question, such as “Where is it?”', 'most' => 200, 'order' => 9] + $more;
        $facts['help'] = ['title' => 'Hint', 'ask' => 'What helps to answer it?', 'help' => 'Stands below the question, like this one', 'most' => 300, 'order' => 10] + $more;
        $facts['least'] = ['type' => 'number', 'title' => 'At least', 'ask' => 'What is the least?', 'order' => 11, 'when' => [['type', 'in', ['number', 'slider']]]] + $more;
        $facts['most'] = ['type' => 'number', 'title' => 'At most', 'ask' => 'What is the most?', 'order' => 12, 'when' => [['type', 'in', ['number', 'slider']]]] + $more;
        $facts['unit'] = ['title' => 'Unit', 'ask' => 'In which unit?', 'help' => 'For example kg, km or minutes', 'most' => 20, 'order' => 13, 'when' => [['type', 'in', ['number', 'slider']]]] + $more;
        if (! $field->isInside) {
            $facts['filter'] = ['type' => 'yes', 'title' => 'Lists can be filtered by it', 'ask' => 'Can lists be filtered by it?', 'order' => 14] + $more;
            $facts['group'] = ['type' => 'choice', 'title' => 'Where is it asked?', 'options' => ['More' => 'Under “More options”'], 'none' => 'With the others', 'order' => 15] + $more;
            $facts['show'] = ['type' => 'choice', 'title' => 'Where is it shown?', 'options' => ['head' => 'At the top', 'body' => 'Like a text', 'none' => 'Not at all'], 'none' => 'In the list of facts', 'order' => 16] + $more;
            $facts['brief'] = ['type' => 'yes', 'title' => 'Lists show it as well', 'ask' => 'Do lists show it as well?', 'order' => 16] + $more;
            $facts['who'] = ['type' => 'roles', 'title' => 'Who can see it?', 'help' => 'Without a choice, everybody who can see the idea', 'order' => 17] + $more;
            $facts['when'] = ['type' => 'conditions', 'title' => 'Only ask if', 'ask' => 'When is it asked?', 'help' => 'For example only if “Offer” is “For sale”', 'without' => 'Always', 'most' => 5, 'order' => 18, 'among' => $field->among ?? []] + $more;
        }
    } else {
        $facts['ask'] = ['title' => 'How is it asked?', 'most' => 200, 'order' => 9];
        $facts['help'] = ['title' => 'Hint', 'most' => 300, 'order' => 10];
        $facts['group'] = ['type' => 'choice', 'title' => 'Where is it asked?', 'options' => ['More' => 'Under “More options”'], 'none' => 'With the others', 'order' => 15];
        if (empty($row['isNeeded'])) {
            $facts['required'] = ['type' => 'yes', 'title' => 'Has to be filled in', 'order' => 16];
            $facts['isAsked'] = ['type' => 'yes', 'title' => 'Is asked for each one, and can be left out', 'order' => 16];
            $facts['off'] = ['type' => 'yes', 'title' => 'Leave it out', 'order' => 17];
        }
    }
    return Field::list($facts);
};
