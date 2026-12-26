<?php
namespace Collective;

/**
 * Returns the facts for a list of what somebody still has to do: what they help with, and what they have written down
 * themselves without naming anybody. What is late or due next comes first, what has no date comes last.
 *
 *     $project = make('project', ['title' => 'Pond'], ada());
 *     $dig = make('step', ['title' => 'Dig', 'place' => $project->id], ada());
 *     $fill = make('step', ['title' => 'Fill', 'place' => $project->id, 'helpers' => [ben()->id]], ada());
 *     $plant = make('step', ['title' => 'Plant', 'helpers' => [ada()->id, ben()->id], 'ends' => 3600], cora());
 *     make('step', ['title' => 'Think', 'done' => 3600], ada());
 *     (new Find(ada()->todo(), ada()))->ids()  →  [$plant->id, $dig->id]
 *     (new Find(ben()->todo(), ben()))->ids()  →  [$plant->id, $fill->id]
 */
return function (Person $person, array $facts = []): array {
    $ways = [];
    foreach (Kinds::all() as $name => $kind) {
        if (Kind::tick($kind)?->tick !== true) { continue; }
        $nobody = array_map(static fn ($field) => [$field->name, 'empty'], array_values(array_filter(Field::all($name), static fn ($field) => (bool) $field->helps)));
        $ways[$name] = ['all', [['kind', 'is', $name], [Kind::tick($kind)->name, 'empty'], ['any', [['id', 'have', 'helps'], ['all', [['person', 'is', $person->id], ...$nobody]]]]]];
    }
    return $facts + ['kinds' => array_keys($ways), 'states' => ['public', 'away'], 'where' => [['any', array_values($ways)]], 'sort' => 'ending'];
};
