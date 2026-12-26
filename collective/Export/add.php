<?php
namespace Collective;

/**
 * Writes something at the end of a file of the package that grows with each thing. A name that begins with a point is only a
 * note for later (see Export/part.php), and the name '' is the file itself, for formats that are no package.
 *
 *     $export = make('export', [], ada()); $export->add('a.txt', 'x'); $export->add('a.txt', 'y');
 *     [array_keys($export->grows), $export->part('a.txt')]  →  [['a.txt'], 'xy']
 */
return function (Export $export, string $name, string $text): void {
    $grows = (array) $export->grows;
    if (! isset($grows[$name])) { $grows[$name] = 'grow-' . substr(md5($name), 0, 12); $export->grows = $grows; }
    $export->append($grows[$name], $text);
};
