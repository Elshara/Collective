<?php
namespace Collective;

/**
 * Begins the work with what has been chosen. If the choices change how the files are read, as for a table, they are read anew.
 *
 *     $import = make('import')->bring([[archive(['a.md' => '# A'])->path, 'x.zip']])->look();
 *     $import->start(['kinds' => ['article' => 'note']]);
 *     [$import->stage, $import->pass, $import->at, $import->options]  →  ['running', 'build', null, ['kinds' => ['article' => 'note']]]
 *     $import->start(['kind' => 'event'])->pass  →  'unpack'
 */
return function (Import $import, array $options): Import {
    // A whole network brings its own choice of formats along. Otherwise, what is brought and still lies on the shelf is taken from there
    if (isset($options['kinds']['settings']) && in_array('owner', $import->author()->rank(), true)) { Setting::set('kinds', null); }
    else { foreach (array_unique(array_filter((array) ($options['kinds'] ?? []), 'is_string')) as $name) { if ($kind = Kinds::find($name)) { Kind::take($kind, $import->author()); } } }
    $readers = ['kind' => 0, 'sheet' => 0, 'columns' => 0, 'address' => 0];
    $isOther = array_intersect_key($options, $readers) !== array_intersect_key((array) $import->options, $readers);
    $import->options = $options;
    $import->pass = $isOther || $import->pass === 'unpack' ? 'unpack' : 'build';
    if ($isOther) { foreach (['found', 'examples', 'people', 'spots', 'from', 'to', 'total'] as $name) { $import->$name = null; } }
    if ($import->pass === 'build' && ! is_file($import->folder() . '/records')) { $import->pass = 'unpack'; foreach (['found', 'examples', 'people', 'spots', 'from', 'to', 'total'] as $name) { $import->$name = null; } } // cleared in the meantime
    foreach (['at', 'done', 'counts', 'remarks', 'troubles', 'round', 'joined', 'isLast', 'finished', 'error'] as $name) { $import->$name = null; }
    $import->began = time();
    $import->stage = 'running';
    return $import->save();
};
