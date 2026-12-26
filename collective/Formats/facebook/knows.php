<?php
namespace Collective;

/**
 * Returns whether this is an archive from Facebook in the form of JSON.
 *
 *     Formats::get('facebook')->knows(archive(['your_facebook_activity/posts/your_posts_1.json' => '[]']))  →  true
 *     Formats::get('facebook')->knows(archive(['posts/your_posts_1.html' => '']))  →  throws
 */
return function (Archive $files): bool {
    if ($files->has('~(^|/)posts/(your_posts|album/).*\.json$~')) { return true; }
    if ($files->has('~(^|/)posts/your_posts.*\.html$~')) { throw new Problem(t('This archive contains web pages, which only people can read. Please request it again and choose the format JSON.')); }
    return false;
};
