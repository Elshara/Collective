<?php
namespace Collective;

/**
 * Returns whether there are texts in it.
 *
 *     $knows = Formats::get('documents')->part('knows');
 *     [$knows(archive(['notes/a.md' => '# A'])), $knows(file_called('# A', 'a.md')), $knows(archive(['a.png' => 'x']))]  →  [true, true, false]
 */
return static fn (Archive $files): bool => $files->has('/\.(md|markdown|mdown|mdx|html?|txt)$/i');
