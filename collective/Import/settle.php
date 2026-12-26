<?php
namespace Collective;

/**
 * Connects an idea with others that came after it: the solution of a question, the note above a note, what was shared.
 *
 *     $import = Idea::make('import', ['format' => 'json', 'site' => 'old.example', 'options' => []], ada())->save();
 *     $question = make('question', ['was' => [$import->key('1')], 'came' => $import->id]);
 *     $answer = make('comment', ['parent' => $question->id, 'was' => [$import->key('2')]]);
 *     $import->settle(['id' => '1', 'kind' => 'question', 'more' => ['solution' => 2]]);
 *     Idea::get($question->id)->solution === $answer->id  →  true
 */
return function (Import $import, array $record): void {
    $idea = $import->earlier((string) ($record['id'] ?? ''));
    if (! $idea || $idea->came !== $import->id) { return; }
    $find = static fn (mixed $id): ?int => is_scalar($id) && (string) $id !== '' ? $import->earlier((string) $id)?->id : null;
    foreach (['solution' => $record['more']['solution'] ?? null, 'shared' => $record['shared'] ?? null] as $name => $id) { if ($id && ! $idea->$name && ($found = $find($id))) { Idea::keep($idea, $name, $found); } }
    if (! $idea->fills && ($fills = array_values(array_filter(array_map($find, (array) ($record['more']['fills'] ?? [])))))) { Idea::keep($idea, 'fills', $fills); }
    foreach (Field::asked($idea->kind) as $name => $field) {
        $value = $record['values'][$name] ?? null;
        if ($value === null || ! $field->type()->is('idea') || ! in_array($idea->$name, [null, 0, '', []], true)) { continue; }
        $found = array_values(array_filter(array_map($find, (array) $value)));
        if ($found) { Idea::keep($idea, $name, is_array($value) ? $found : $found[0]); }
    }
};
