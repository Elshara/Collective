<?php
namespace Collective;

/**
 * One idea for WordPress, with its comments. Pages become pages, everything else posts.
 *
 *     $post = make('article', ['title' => 'Red & white', 'text' => '<p>Roses</p>', 'tags' => ['garden']], ada());
 *     make('comment', ['parent' => $post->id, 'text' => '<p>Nice</p>'], ben());
 *     $xml = simplexml_load_string(Format::write(Formats::get('wordpress'), [$post], ['title' => 'x']));
 *     $item = $xml->channel->item; $wp = $item->children('wp', true);
 *     [(string) $item->title, (string) $item->children('content', true)->encoded, (string) $wp->post_type, (string) $item->category, (string) $wp->comment->comment_author]  →  ['Red & white', '<p>Roses</p>', 'post', 'garden', 'Ben']
 *     Formats::get('wordpress')->item(make('comment', ['parent' => $post->id]), [])  →  ''
 */
return function (Idea $idea, array $about): string {
    if (in_array($idea->kind, ['comment', 'message', 'chat', 'person'], true) || ! in_array($idea->word()->group, ['content', 'building', 'moment'], true)) { return ''; }
    $x = Format::named('xml');
    $time = $idea->published ?: $idea->created;
    $date = gmdate('Y-m-d H:i:s', $time);
    $parts = [$x('title', $idea->headline(250)), $x('link', $idea->url(true)), $x('pubDate', gmdate('D, d M Y H:i:s +0000', $time)), $x('dc:creator', $idea->author()->name), $x('guid', $idea->anchor(), ['isPermaLink' => 'false']), $x('content:encoded', $idea->abroad()), $x('excerpt:encoded', $idea->summary),
        $x('wp:post_id', (string) $idea->id), $x('wp:post_date', $date), $x('wp:post_date_gmt', $date), $x('wp:comment_status', $idea->locked ? 'closed' : 'open'), $x('wp:post_name', Text::slug($idea->headline())), $x('wp:status', $idea->state === 'public' ? ($idea->audience === 'everyone' ? 'publish' : 'private') : 'draft'), $x('wp:post_type', $idea->kind === 'page' ? 'page' : 'post')];
    foreach ($idea->tags() as $tag) { $parts[] = $x('category', $tag, ['domain' => 'post_tag', 'nicename' => Text::slug($tag)]); }
    $person = Person::current();
    foreach ($idea->word()->replies ? Db::all('SELECT * FROM {idea} WHERE root = ? AND kind = \'comment\' AND state = \'public\' ORDER BY id LIMIT 5000', [$idea->id]) : [] as $row) {
        $reply = Idea::from($row);
        if (! $person->sees($reply)) { continue; }
        $parts[] = $x('wp:comment', [$x('wp:comment_id', (string) $reply->id), $x('wp:comment_author', $reply->author()->title), $x('wp:comment_author_url', $reply->author()->url(true)), $x('wp:comment_date_gmt', gmdate('Y-m-d H:i:s', $reply->published)), $x('wp:comment_content', $reply->abroad()), $x('wp:comment_approved', '1'), $x('wp:comment_parent', (string) ($reply->parent === $idea->id ? 0 : $reply->parent))]);
    }
    return $x('item', $parts) . "\n";
};
