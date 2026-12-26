<?php
namespace Collective;

/**
 * Returns the values of all fields of a thing, as the form for changing it needs them.
 *
 *     $post = Thing::make('post', ['title' => 'Roses'])->set(['text' => ['html' => '<p><b>x</b></p>', 'format' => 'markdown', 'source' => '**x**']]);
 *     $post->values()['text']  →  ['html' => '<p><b>x</b></p>', 'format' => 'markdown', 'source' => '**x**']
 *     $post->values()['title']  →  'Roses'
 */
return function (Thing $thing): array {
    $values = [];
    foreach (Field::all($thing->kind) as $name => $field) {
        $value = $thing->$name;
        if (isset($thing->sources[$name])) { $value = ['html' => (string) $value, 'format' => $thing->sources[$name][0], 'source' => $thing->sources[$name][1]]; }
        $values[$name] = $value;
    }
    if ($thing->gate && isset($values['audience'])) { $values['audience'] = ''; } // nobody has chosen it for this one
    return $values;
};
