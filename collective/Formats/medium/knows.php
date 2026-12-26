<?php
namespace Collective;

/**
 * Returns whether this is an archive from Medium.
 *
 *     Formats::get('medium')->knows(archive(['posts/2019-05-01_Roses-abcdef123456.html' => '']))  →  true
 */
return static fn (Archive $files): bool => $files->has('~(^|/)posts/(\d{4}-\d\d-\d\d|draft)_[^/]*-+[0-9a-f]{10,12}\.html$~');
