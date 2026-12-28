<?php
namespace Collective;

/**
 * Copies the values of an idea to where they can be filtered, sorted and searched.
 *
 *     $post = make('post', ['title' => 'Roses in winter', 'text' => '<p>Cut them <b>back</b></p>', 'tags' => ['garden', 'winter']]);
 *     Db::column('SELECT text FROM {idea_value} WHERE idea = ? ORDER BY position', [$post->id])  →  ['garden', 'winter']
 *     str_contains(Db::value('SELECT words FROM {idea_search} WHERE idea = ?', [$post->id]), 'Cut them back')  →  true
 */
return function (Idea $idea): void {
    $fields = Field::all($idea->kind);
    $rows = [];
    $words = [$idea->title, $idea->name, Text::plain($idea->text), $idea->summary];
    foreach (['tags' => $idea->tags()] + $idea->data as $name => $value) {
        if (! isset($fields[$name])) { continue; }
        $position = 0;
        foreach ($fields[$name]->index($value) as [$text, $number]) {
            $rows[] = [$idea->id, $name, $position++, mb_substr((string) $text, 0, 190), $number];
            if ($position === 200) { break; }
        }
        if ($fields[$name]->search) { $words[] = $fields[$name]->text($value); }
    }
    if ($idea->word()->can('words')) { $words[] = $idea->word()->words($idea); } // a page is found by what stands on it
    $tags = $idea->kind === 'person' ? [] : Db::column('SELECT text FROM {idea_value} WHERE idea = ? AND field = \'tags\'', [$idea->id]);
    Db::exec('DELETE FROM {idea_value} WHERE idea = ?', [$idea->id]);
    foreach (array_chunk($rows, 100) as $part) {
        Db::exec('INSERT INTO {idea_value} (idea, field, position, text, number) VALUES ' . implode(', ', array_fill(0, count($part), '(?, ?, ?, ?, ?)')), array_merge(...$part));
    }
    $words = mb_substr(implode("\n", array_filter($words, static fn ($text) => trim((string) $text) !== '')), 0, 200000);
    if ($words === '' || in_array($idea->state, ['deleted', 'draft'], true)) { Db::exec('DELETE FROM {idea_search} WHERE idea = ?', [$idea->id]); }
    else { Db::upsert('idea_search', ['idea' => $idea->id, 'words' => $words], ['idea']); }
    if (! in_array($idea->kind, ['person', 'tag'], true) && ($tags || $idea->tags())) { Tag::count(array_merge($tags, $idea->tags())); }
};
