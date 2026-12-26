<?php
namespace Collective;

/**
 * Returns whether this is an archive from Flickr.
 *
 *     Formats::get('flickr')->knows(archive(['x/photo_123.json' => '{}', 'x/albums.json' => '{}']))  →  true
 */
return static fn (Archive $files): bool => $files->has('~(^|/)photo_\d+\.json$~');
