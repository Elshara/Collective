<?php
namespace Collective;

/**
 * Reads what WordPress exports, with the plugins that most websites use: forums (bbPress), shops, events. See the longer
 * example in test/words/Formats/wordpress/read.php
 */
return function (Archive $files): \Generator {
    $word = Formats::get('wordpress');
    $kinds = ['post' => 'article', 'page' => 'page', 'topic' => 'topic', 'reply' => 'comment', 'product' => 'product', 'tribe_events' => 'event'];
    $states = ['publish' => 'public', 'inherit' => 'public', 'closed' => 'public', 'private' => 'public', 'draft' => 'draft', 'pending' => 'draft', 'future' => 'public'];
    foreach ($files->names('/\.xml$/i') as $name) {
        $path = $files->take($name);
        $media = $people = [];
        foreach (Xml::items($path, ['item', 'author']) as $one) {
            $wp = $one->children('wp', true);
            if ($one->getName() === 'author') { $people[(string) $wp->author_login] = array_filter(['name' => (string) $wp->author_login, 'title' => (string) $wp->author_display_name, 'email' => (string) $wp->author_email]); }
            elseif ((string) $wp->post_type === 'attachment') { $media[(int) $wp->post_id] = [(string) $wp->attachment_url, trim((string) $one->children('excerpt', true)->encoded) ?: (string) $one->title]; }
        }
        foreach (Xml::items($path, ['item']) as $one) {
            $wp = $one->children('wp', true);
            $type = (string) $wp->post_type ?: 'post';
            $state = $states[(string) $wp->status ?: 'publish'] ?? null;
            if (! $state || ! isset($kinds[$type])) { continue; }
            $more = [];
            foreach ($wp->postmeta as $meta) { $more[(string) $meta->meta_key] = (string) $meta->meta_value; }
            $tags = [];
            foreach ($one->category as $category) { if (! in_array((string) $category['domain'], ['post_format', 'nav_menu', 'product_visibility', 'product_type'], true) && ! in_array((string) $category['nicename'], ['uncategorized', 'allgemein'], true)) { $tags[] = (string) $category; } }
            $time = strtotime((string) $wp->post_date_gmt . ' UTC') ?: strtotime((string) $wp->post_date . ' UTC') ?: strtotime((string) $one->pubDate);
            $creator = (string) $one->children('dc', true)->creator;
            $values = [];
            if ($type === 'product' && ($price = $more['_price'] ?? $more['_regular_price'] ?? '') !== '') { $values['price'] = ['amount' => $price, 'currency' => (string) Setting::get('currency')]; $values['deal'] = 'sell'; }
            if ($type === 'tribe_events') { $values['time'] = array_filter(['from' => strtotime(($more['_EventStartDateUTC'] ?? $more['_EventStartDate'] ?? '') . ' UTC'), 'to' => strtotime(($more['_EventEndDateUTC'] ?? $more['_EventEndDate'] ?? '') . ' UTC')]); }
            $id = (int) $wp->post_id;
            // WordPress knows every page by its number as well
            $home = preg_match('~^https?://[^/]+~', (string) $one->link, $match) ? $match[0] : '';
            yield ['id' => "$id", 'url' => (string) $one->link, 'was' => $home === '' ? null : ($type === 'page' ? ["$home/?page_id=$id", "$home/?p=$id"] : ["$home/?p=$id"]), 'kind' => $kinds[$type], 'title' => $type === 'reply' ? '' : html_entity_decode((string) $one->title, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'text' => $word->text((string) $one->children('content', true)->encoded, $media),
                'summary' => Text::plain((string) $one->children('excerpt', true)->encoded), 'tags' => array_values(array_unique($tags)), 'published' => $time ?: null, 'state' => $state, 'audience' => (string) $wp->status === 'private' ? 'me' : null, 'name' => $type === 'page' ? (string) $wp->post_name : '',
                'about' => $type === 'reply' && (int) $wp->post_parent ? (string) (int) $wp->post_parent : null, 'person' => $people[$creator] ?? ['name' => $creator], 'cover' => $media[(int) ($more['_thumbnail_id'] ?? 0)][0] ?? null, 'values' => $values];
            foreach ($wp->comment as $comment) {
                if ((string) $comment->comment_approved !== '1' || in_array((string) $comment->comment_type, ['pingback', 'trackback', 'order_note'], true)) { continue; }
                $login = (string) $comment->comment_author;
                yield ['id' => 'comment-' . (int) $comment->comment_id, 'kind' => 'comment', 'root' => "$id", 'about' => (int) $comment->comment_parent ? 'comment-' . (int) $comment->comment_parent : "$id", 'text' => $word->text((string) $comment->comment_content), 'published' => strtotime((string) $comment->comment_date_gmt . ' UTC') ?: $time,
                    'person' => array_filter(['title' => $login, 'email' => (string) $comment->comment_author_email, 'url' => (string) $comment->comment_author_url, 'name' => (int) $comment->comment_user_id ? array_search((string) $comment->comment_author_email, array_column($people, 'email', 'name'), true) ?: '' : ''])];
            }
        }
    }
};
