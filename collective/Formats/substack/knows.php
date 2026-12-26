<?php
namespace Collective;

/**
 * Returns whether this is an export from Substack.
 *
 *     Formats::get('substack')->knows(archive(['posts.csv' => "post_id,post_date,is_published\n", 'posts/5.roses.html' => '']))  →  true
 */
return static fn (Archive $files): bool => $files->has('~(^|/)posts\.csv$~') && $files->has('~(^|/)posts/\d+\.[^/]*\.html$~');
