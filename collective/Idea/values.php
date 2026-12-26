<?php
namespace Collective;

/**
 * Returns the values of all fields of an idea, as the form for changing it needs them.
 *
 *     $post = Idea::make('post', ['title' => 'Roses'])->set(['text' => ['html' => '<p><b>x</b></p>', 'format' => 'markdown', 'source' => '**x**']]);
 *     $post->values()['text']  →  ['html' => '<p><b>x</b></p>', 'format' => 'markdown', 'source' => '**x**']
 *     $post->values()['title']  →  'Roses'
 */
return function (Idea $idea): array {
    $values = [];
    foreach (Field::all($idea->kind) as $name => $field) {
        $value = $idea->$name;
        if (isset($idea->sources[$name])) { $value = ['html' => (string) $value, 'format' => $idea->sources[$name][0], 'source' => $idea->sources[$name][1]]; }
        $values[$name] = $value;
    }
    if ($idea->gate && isset($values['audience'])) { $values['audience'] = ''; } // nobody has chosen it for this one
    $kind = $idea->word();
    if ($kind?->can('values')) { $values = $kind->values($idea, $values); }
    return $values;
};
