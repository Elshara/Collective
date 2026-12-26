<?php
namespace Collective;

/**
 * Connects a thing with others that came after it: the solution of a question, the note above a note, what was shared.
 *
 *     $import = Thing::make('import', ['format' => 'json', 'site' => 'old.example', 'options' => []], ada())->save();
 *     $question = make('question', ['was' => [$import->key('1')], 'came' => $import->id]);
 *     $answer = make('comment', ['parent' => $question->id, 'was' => [$import->key('2')]]);
 *     $import->settle(['id' => '1', 'kind' => 'question', 'more' => ['solution' => 2]]);
 *     Thing::get($question->id)->solution === $answer->id  →  true
 */
return function (Import $import, array $record): void {
    $thing = $import->earlier((string) ($record['id'] ?? ''));
    if (! $thing || $thing->came !== $import->id) { return; }
    $find = static fn (mixed $id): ?int => is_scalar($id) && (string) $id !== '' ? $import->earlier((string) $id)?->id : null;
    foreach (['solution' => $record['more']['solution'] ?? null, 'shared' => $record['shared'] ?? null] as $name => $id) { if ($id && ! $thing->$name && ($found = $find($id))) { Thing::keep($thing, $name, $found); } }
    foreach (Field::asked($thing->kind) as $name => $field) {
        $value = $record['values'][$name] ?? null;
        if ($value === null || ! $field->type()->is('thing') || ! in_array($thing->$name, [null, 0, '', []], true)) { continue; }
        $found = array_values(array_filter(array_map($find, (array) $value)));
        if ($found) { Thing::keep($thing, $name, is_array($value) ? $found : $found[0]); }
    }
};
