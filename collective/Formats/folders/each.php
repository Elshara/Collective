<?php
namespace Collective;

/**
 * Writes a thing as a Markdown file of its own. Comments stand under what they are about; those on things that are not taken
 * along, and messages, are collected in one file.
 *
 *     $a = make('article', ['title' => 'A', 'text' => '<p>x</p>', 'published' => 86400], ada()); $b = make('note', ['title' => 'B', 'text' => '<p>See <a href="' . $a->url() . '">A</a></p>', 'published' => 86400], ada());
 *     $archive = new Archive(Export::begin(ada(), ['what' => 'mine', 'kinds' => ['article', 'note']], 'folders')->work(5)->written(), 'x.zip');
 *     [$archive->names(), str_contains($archive->text('notes/1970-01-02-b.md'), 'See [A](../articles/1970-01-02-a.md)')]  →  [['articles/1970-01-02-a.md', 'notes/1970-01-02-b.md'], true]
 */
return function (Export $export, Thing $thing, array $about): bool {
    if (! empty($about['isAnswer'])) { return true; } // it stands under its thing already
    $text = Formats::get('markdown')->item($thing, ['n' => 0, 'single' => ! empty($about['answers']) && ! $thing->parent] + $about);
    [$head, $body] = array_pad(explode("\n---\n", $text, 2), 2, '');
    $up = $thing->parent ? '' : '../'; // comments stand together in a file at the top
    $here = static fn (string $text) => $export->local($export->links($text, static fn (Thing $other) => $up . Formats::get('folders')->name($other)), $up);
    // The address in the facts at the top stays as it is
    $text = implode("\n", array_map(static fn ($line) => str_starts_with($line, 'url: ') ? $line : $here($line), explode("\n", $head))) . "\n---\n" . $here($body);
    if ($thing->parent) { $export->add($thing->kind === 'message' ? 'messages.md' : 'comments.md', "$text\n\n"); return true; }
    $name = Formats::get('folders')->name($thing);
    // Two things can have the same title on the same day
    $export->used ??= array_flip(explode("\n", $export->part('.names')));
    if (isset($export->used[$name])) { $name = substr($name, 0, -3) . "-$thing->id.md"; }
    $export->used[$name] = true;
    $export->add('.names', "$name\n");
    $export->put($name, $text);
    return true;
};
