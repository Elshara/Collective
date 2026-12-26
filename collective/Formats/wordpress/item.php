<?php
namespace Collective;

/**
 * One thing for WordPress, with its comments. Pages become pages, everything else posts.
 *
 *     $post = make('article', ['title' => 'Red & white', 'text' => '<p>Roses</p>', 'tags' => ['garden']], ada());
 *     make('comment', ['parent' => $post->id, 'text' => '<p>Nice</p>'], ben());
 *     $xml = simplexml_load_string(Format::write(Formats::get('wordpress'), [$post], ['title' => 'x']));
 *     $item = $xml->channel->item; $wp = $item->children('wp', true);
 *     [(string) $item->title, (string) $item->children('content', true)->encoded, (string) $wp->post_type, (string) $item->category, (string) $wp->comment->comment_author]  →  ['Red & white', '<p>Roses</p>', 'post', 'garden', 'Ben']
 *     Formats::get('wordpress')->item(make('comment', ['parent' => $post->id]), [])  →  ''
 */
return function (Thing $thing, array $about): string {
    if (in_array($thing->kind, ['comment', 'message', 'chat', 'person'], true) || ! in_array($thing->word()->group, ['content', 'building', 'moment'], true)) { return ''; }
    $x = Format::named('xml');
    $time = $thing->published ?: $thing->created;
    $date = gmdate('Y-m-d H:i:s', $time);
    $parts = [$x('title', $thing->headline(250)), $x('link', $thing->url(true)), $x('pubDate', gmdate('D, d M Y H:i:s +0000', $time)), $x('dc:creator', $thing->author()->name), $x('guid', $thing->anchor(), ['isPermaLink' => 'false']), $x('content:encoded', $thing->abroad()), $x('excerpt:encoded', $thing->summary),
        $x('wp:post_id', (string) $thing->id), $x('wp:post_date', $date), $x('wp:post_date_gmt', $date), $x('wp:comment_status', $thing->locked ? 'closed' : 'open'), $x('wp:post_name', Text::slug($thing->headline())), $x('wp:status', $thing->state === 'public' ? ($thing->audience === 'everyone' ? 'publish' : 'private') : 'draft'), $x('wp:post_type', $thing->kind === 'page' ? 'page' : 'post')];
    foreach ($thing->tags() as $tag) { $parts[] = $x('category', $tag, ['domain' => 'post_tag', 'nicename' => Text::slug($tag)]); }
    $person = Person::current();
    foreach ($thing->word()->replies ? Db::all('SELECT * FROM {thing} WHERE root = ? AND kind = \'comment\' AND state = \'public\' ORDER BY id LIMIT 5000', [$thing->id]) : [] as $row) {
        $reply = Thing::from($row);
        if (! $person->sees($reply)) { continue; }
        $parts[] = $x('wp:comment', [$x('wp:comment_id', (string) $reply->id), $x('wp:comment_author', $reply->author()->title), $x('wp:comment_author_url', $reply->author()->url(true)), $x('wp:comment_date_gmt', gmdate('Y-m-d H:i:s', $reply->published)), $x('wp:comment_content', $reply->abroad()), $x('wp:comment_approved', '1'), $x('wp:comment_parent', (string) ($reply->parent === $thing->id ? 0 : $reply->parent))]);
    }
    return $x('item', $parts) . "\n";
};
