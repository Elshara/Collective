<?php
namespace Collective;

/**
 * Returns whether this is an export of a network like this one.
 *
 *     $knows = Formats::get('json')->part('knows');
 *     $knows(file_called(Format::write(Formats::get('json'), [make('post')], ['title' => 'x']), 'things.json'))  →  true
 *     [$knows(archive(['collective.json' => '{"format":"collective","things":[]}'])), $knows(file_called('{"things": []}', 'x.json'))]  →  [true, false]
 */
return function (Archive $files): bool {
    foreach ($files->names('/(^|\/)collective\.json$/') ?: (count($files->names()) === 1 ? $files->names() : []) as $name) { foreach ($files->parts($name) as $part) { return (bool) preg_match('/"format"\s*:\s*"collective"/', substr($part, 0, 1000)); } }
    return false;
};
