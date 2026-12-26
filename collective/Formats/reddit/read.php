<?php
namespace Collective;

/**
 * Reads posts and comments from Reddit.
 *
 *     $files = archive(['posts.csv' => "id,permalink,date,ip,subreddit,gildings,title,url,body\nab1,https://www.reddit.com/r/roses/comments/ab1/red/,2019-05-01 10:00:00 UTC,,roses,0,Red ones,/r/roses/comments/ab1/red/,Look **here**\nab2,https://www.reddit.com/r/roses/comments/ab2/x/,2019-05-01 10:00:00 UTC,,roses,0,A link,https://x.example/,\n", 'comments.csv' => "id,permalink,date,ip,subreddit,gildings,link,parent,body\nc1,https://www.reddit.com/r/roses/comments/ab1/red/c1/,2019-05-01 11:00:00 UTC,,roses,0,https://www.reddit.com/r/roses/comments/ab1/red/,,More\nc2,https://www.reddit.com/r/roses/comments/zz9/red/c2/,2019-05-01 11:00:00 UTC,,roses,0,https://www.reddit.com/r/roses/comments/zz9/red/,,Yes\n"]);
 *     $list = iterator_to_array(Formats::get('reddit')->read($files), false);
 *     array_map(fn ($one) => [$one['kind'], $one['title'], $one['text'], $one['about'], $one['tags']], $list)  →  [['post', 'Red ones', 'Look **here**', null, ['roses']], ['bookmark', 'A link', '', null, ['roses']], ['comment', '', 'More', 'ab1', []], ['answer', '', 'Yes', null, []]]
 *     [$list[1]['values']['web'], $list[0]['published'], $list[3]['values']['web']]  →  ['https://x.example/', 1556704800, 'https://www.reddit.com/r/roses/comments/zz9/red/']
 */
return function (Archive $files): \Generator {
    $own = [];
    foreach ($files->names('~(^|/)posts\.csv$~') as $name) {
        foreach (Sheet::keyed(new Archive($files->take($name), 'posts.csv')) as $one) {
            $own[$one['id']] = true;
            $url = (string) ($one['url'] ?? '');
            $isLink = str_starts_with($url, 'http') && ! preg_match('~reddit\.com/r/[^/]+/comments/|//(i|v|preview)\.redd\.it/~', $url);
            $picture = preg_match('~//i\.redd\.it/~', $url) ? [['source' => $url]] : [];
            yield ['id' => $one['id'], 'url' => $one['permalink'] ?? '', 'kind' => $isLink ? 'bookmark' : 'post', 'title' => $one['title'] ?? '', 'text' => $one['body'] ?? '', 'format' => 'markdown', 'tags' => array_filter([(string) ($one['subreddit'] ?? '')]), 'published' => strtotime($one['date'] ?? '') ?: null, 'about' => null, 'person' => ['isMe' => true], 'files' => $picture, 'values' => $isLink ? ['web' => $url] : []];
        }
    }
    foreach ($files->names('~(^|/)comments\.csv$~') as $name) {
        foreach (Sheet::keyed(new Archive($files->take($name), 'comments.csv')) as $one) {
            $link = (string) ($one['link'] ?? '');
            $post = preg_match('~/comments/(\w+)/~', $link, $match) ? $match[1] : '';
            $isOwn = isset($own[$post]);
            yield ['id' => $one['id'], 'url' => $one['permalink'] ?? '', 'kind' => $isOwn ? 'comment' : 'answer', 'title' => '', 'text' => $one['body'] ?? '', 'format' => 'markdown', 'tags' => [], 'published' => strtotime($one['date'] ?? '') ?: null, 'about' => $isOwn ? $post : null, 'person' => ['isMe' => true], 'values' => $isOwn ? [] : ['web' => $link]];
        }
    }
};
