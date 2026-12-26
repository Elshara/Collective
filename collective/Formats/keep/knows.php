<?php
namespace Collective;

/**
 * Returns whether these are notes from Google Keep.
 *
 *     Formats::get('keep')->knows(archive(['Takeout/Keep/Roses.json' => '{}']))  →  true
 */
return static fn (Archive $files): bool => $files->has('~(^|/)Keep/[^/]+\.json$~');
