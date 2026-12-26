<?php
namespace Collective;

/**
 * Returns whether this is an archive from Instagram in the form of JSON.
 *
 *     Formats::get('instagram')->knows(archive(['your_instagram_activity/content/posts_1.json' => '[]']))  →  true
 *     Formats::get('instagram')->knows(archive(['content/posts_1.html' => '']))  →  throws
 */
return function (Archive $files): bool {
    if ($files->has('~(^|/)((content|media)/(posts_\d+|reels|stories|igtv_videos)|threads/threads_and_replies)\.json$~')) { return true; }
    if ($files->has('~(^|/)(content|media)/(posts_\d+|reels|stories)\.html$~')) { throw new Problem(t('This archive contains web pages, which only people can read. Please request it again and choose the format JSON.')); }
    return false;
};
