<?php
namespace Collective;

/**
 * Copies the values of a thing to where they can be filtered, sorted and searched.
 *
 *     $post = make('post', ['title' => 'Roses in winter', 'text' => '<p>Cut them <b>back</b></p>', 'tags' => ['garden', 'winter']]);
 *     Db::column('SELECT text FROM {thing_value} WHERE thing = ? ORDER BY position', [$post->id])  →  ['garden', 'winter']
 *     str_contains(Db::value('SELECT words FROM {thing_search} WHERE thing = ?', [$post->id]), 'Cut them back')  →  true
 */
return function (Thing $thing): void {
    $fields = Field::all($thing->kind);
    $rows = [];
    $words = [$thing->title, $thing->name, Text::plain($thing->text), $thing->summary];
    foreach (['tags' => $thing->tags()] + $thing->data as $name => $value) {
        if (! isset($fields[$name])) { continue; }
        $position = 0;
        foreach ($fields[$name]->index($value) as [$text, $number]) {
            $rows[] = [$thing->id, $name, $position++, mb_substr((string) $text, 0, 190), $number];
            if ($position === 200) { break; }
        }
        if ($fields[$name]->search) { $words[] = $fields[$name]->text($value); }
    }
    $tags = $thing->kind === 'person' ? [] : Db::column('SELECT text FROM {thing_value} WHERE thing = ? AND field = \'tags\'', [$thing->id]);
    Db::exec('DELETE FROM {thing_value} WHERE thing = ?', [$thing->id]);
    foreach (array_chunk($rows, 100) as $part) {
        Db::exec('INSERT INTO {thing_value} (thing, field, position, text, number) VALUES ' . implode(', ', array_fill(0, count($part), '(?, ?, ?, ?, ?)')), array_merge(...$part));
    }
    $words = mb_substr(implode("\n", array_filter($words, static fn ($text) => trim((string) $text) !== '')), 0, 200000);
    if ($words === '' || in_array($thing->state, ['deleted', 'draft'], true)) { Db::exec('DELETE FROM {thing_search} WHERE thing = ?', [$thing->id]); }
    else { Db::upsert('thing_search', ['thing' => $thing->id, 'words' => $words], ['thing']); }
    if (! in_array($thing->kind, ['person', 'tag'], true) && ($tags || $thing->tags())) { Tag::count(array_merge($tags, $thing->tags())); }
};
