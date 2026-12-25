<?php
namespace Collective;

/**
 * Gives a thing the values that somebody has entered for its fields. Values for fields that it does not have are ignored.
 *
 *     $post = Thing::make('post')->set(['title' => 'Roses', 'text' => ['html' => '<p><b>x</b></p>', 'format' => 'markdown', 'source' => '**x**'], 'nonsense' => 1]);
 *     [$post->title, $post->text, $post->sources, $post->nonsense]  →  ['Roses', '<p><b>x</b></p>', ['text' => ['markdown', '**x**']], null]
 *     $post->set(['text' => '<p>y</p>', 'title' => null]);
 *     [$post->title, $post->text, $post->sources]  →  ['', '<p>y</p>', null]
 */
return function (Thing $thing, array $values): Thing {
    $fields = Field::all($thing->kind);
    foreach ($values as $name => $value) {
        $field = $fields[$name] ?? null;
        if (! $field || $field->computed || $field->auto) { continue; }
        if ($field->type()->is('rich')) {
            // A text written in Markdown or BBCode keeps its source, so that it can be changed as it was written
            $sources = (array) $thing->sources;
            if (is_array($value)) { $sources[$name] = [$value['format'], $value['source']]; $value = $value['html']; } else { unset($sources[$name]); }
            $thing->sources = $sources;
        }
        $thing->$name = $value ?? ($field->column && is_string(Thing::COLUMNS[$name] ?? null) ? '' : null);
    }
    return $thing;
};
