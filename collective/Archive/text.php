<?php
namespace Collective;

/**
 * Returns the contents of a file in an archive.
 *
 *     archive(['a.txt' => 'Hello'])->text('a.txt')  →  'Hello'
 *     archive(['a.txt' => 'Hello'])->text('a.txt', 3)  →  throws
 */
return function (Archive $files, string $name, int $most = 100000000): string {
    $text = '';
    foreach ($files->parts($name) as $part) {
        $text .= $part;
        if (strlen($text) > $most) { throw new Problem(t('The file “{name}” is too large.', ['name' => basename($name)])); }
    }
    return $text;
};
