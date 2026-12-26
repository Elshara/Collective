<?php
namespace Collective;

/**
 * Returns whether this is an archive from Reddit.
 *
 *     Formats::get('reddit')->knows(archive(['posts.csv' => "id,permalink,date,subreddit,gildings,title,url,body\n", 'comments.csv' => '']))  →  true
 */
return function (Archive $files): bool {
    foreach ($files->names('~(^|/)(posts|comments)\.csv$~') as $name) { foreach ($files->parts($name) as $part) { if (str_contains(strtok($part, "\n"), 'subreddit')) { return true; } break; } }
    return false;
};
