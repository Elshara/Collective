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
 *     $photo = make('photo', ['title' => 'Red', 'position' => 2, 'was' => [$import->key('3')], 'came' => $import->id], ada());
 *     $album = make('album', ['title' => 'Roses', 'was' => [$import->key('4')], 'came' => $import->id], ada());
 *     $page = make('page', ['was' => [$import->key('5')], 'came' => $import->id], ada());
 *     $button = make('action', ['title' => 'Rules', 'does' => 'open', 'opens' => 'idea:5', 'was' => [$import->key('6')], 'came' => $import->id], ada());
 *     $import->settle(['id' => '6', 'kind' => 'action', 'values' => ['opens' => 'idea:5']]);
 *     Idea::get($button->id)->opens === "idea:$page->id"  →  true
 *     $import->settle(['id' => '3', 'inside' => '4']);
 *     [Idea::get($photo->id)->place === $album->id, Idea::get($photo->id)->position]  →  [true, 2]
 */
return function (Import $import, array $record): void {
    $idea = $import->earlier((string) ($record['id'] ?? ''));
    if (! $idea || $idea->came !== $import->id) { return; }
    $find = static fn (mixed $id): ?int => is_scalar($id) && (string) $id !== '' ? $import->earlier((string) $id)?->id : null;
    foreach (['solution' => $record['more']['solution'] ?? null, 'shared' => $record['shared'] ?? null] as $name => $id) { if ($id && ! $idea->$name && ($found = $find($id))) { Idea::keep($idea, $name, $found); } }
    if (! $idea->fills && ($fills = array_values(array_filter(array_map($find, (array) ($record['more']['fills'] ?? [])))))) { Idea::keep($idea, 'fills', $fills); }
    // An album further down in a table than its photos
    if (! empty($record['inside']) && ! $idea->place && ! $idea->parent && ($holder = $import->earlier((string) $record['inside'])) && $holder->takes($idea->kind)) {
        $position = $idea->position;
        [$idea->place, $idea->audience] = [$holder->id, $idea->audience === $holder->audience ? '' : $idea->audience];
        $idea->position = $position;
        $idea->save();
        $import->touched[$holder->id] = true;
    }
    foreach (Field::asked($idea->kind) as $name => $field) {
        $value = $record['values'][$name] ?? null;
        if ($value === null) { continue; }
        // "idea:12", as a button names what it opens: here it has another number, or it has not come along
        if ($field->points && is_string($value) && preg_match('/^idea:(\d+)$/D', $value, $is)) { Idea::keep($idea, $name, ($found = $find($is[1])) ? "idea:$found" : null); }
        if (! $field->type()->is('idea')) { continue; }
        $found = $import->meant($field, $value);
        if (count($found) <= count(array_filter((array) $idea->$name))) { continue; }
        Idea::keep($idea, $name, $field->many ? $found : $found[0]);
        if ($field->helps) { $idea->involve(); }
    }
};
