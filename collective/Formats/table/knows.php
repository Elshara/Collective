<?php
namespace Collective;

/**
 * Returns whether this is a table.
 *
 *     Formats::get('table')->knows(file_called("Title,Text\nA,B\n", 'x.csv'))  →  true
 */
return static fn (Archive $files): bool => Sheet::type($files) !== '';
