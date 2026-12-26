<?php
namespace Collective;

/**
 * Returns whether this is an archive from LinkedIn.
 *
 *     Formats::get('linkedin')->knows(archive(['Shares.csv' => "Date,ShareLink,ShareCommentary,SharedUrl,MediaUrl,Visibility\n", 'x' => '']))  →  true
 */
return static fn (Archive $files): bool => $files->has('~(^|/)Shares\.csv$~') || $files->has('~(^|/)Articles/Articles/[^/]+\.html$~');
