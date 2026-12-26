<?php
namespace Collective;

/**
 * Gives an idea the values that somebody has entered for its fields. Values for fields that it does not have are ignored.
 *
 *     $post = Idea::make('post')->set(['title' => 'Roses', 'text' => ['html' => '<p><b>x</b></p>', 'format' => 'markdown', 'source' => '**x**'], 'nonsense' => 1]);
 *     [$post->title, $post->text, $post->sources, $post->nonsense]  →  ['Roses', '<p><b>x</b></p>', ['text' => ['markdown', '**x**']], null]
 *     $post->set(['text' => '<p>y</p>', 'title' => null]);
 *     [$post->title, $post->text, $post->sources]  →  ['', '<p>y</p>', null]
 */
return function (Idea $idea, array $values): Idea {
    $fields = Field::all($idea->kind);
    foreach ($values as $name => $value) {
        $field = $fields[$name] ?? null;
        if (! $field || $field->computed || $field->auto) { continue; }
        if ($field->type()->is('rich')) {
            // A text written in Markdown or BBCode keeps its source, so that it can be changed as it was written
            $sources = (array) $idea->sources;
            if (is_array($value)) { $sources[$name] = [$value['format'], $value['source']]; $value = $value['html']; } else { unset($sources[$name]); }
            $idea->sources = $sources;
        }
        $idea->$name = $value ?? ($field->column && is_string(Idea::COLUMNS[$name] ?? null) ? '' : null);
    }
    return $idea;
};
