<?php
namespace Collective;

/** JSON Feed 1.1 (jsonfeed.org): what Atom says, in the form that web programs read most easily. */
return ['title' => 'JSON Feed', 'about' => 'For web programs', 'icon' => 'braces', 'ending' => 'json', 'type' => 'application/feed+json; charset=utf-8', 'for' => ['feed', 'import'], 'order' => 12, 'takes' => 'The entries of a blog',
    'begin' => static function (array $about): string {
        $head = Format::json(['version' => 'https://jsonfeed.org/version/1.1', 'title' => $about['title'] ?? 'Feed', 'description' => $about['about'] ?? '', 'home_page_url' => $about['address'] ?? null, 'feed_url' => $about['self'] ?? null, 'next_url' => $about['next'] ?? null, 'icon' => $about['picture'] ?? null, 'favicon' => $about['icon'] ?? null, 'language' => $about['language'] ?? null,
            'authors' => isset($about['person']) ? [['name' => $about['person']->title, 'url' => $about['person']->url(true)]] : null, 'hubs' => isset($about['hub']) ? [['type' => 'WebSub', 'url' => $about['hub']]] : null]);
        return substr($head, 0, -1) . ',"items":[';
    },
    'item' => static function (Thing $thing, array $about): string {
        $author = $thing->author();
        $full = static fn (string $url) => str_starts_with($url, '/') ? Request::origin() . $url : $url;
        return ($about['n'] ?? 0 ? ',' : '') . Format::json(['id' => $thing->anchor(), 'url' => $thing->url(true), 'external_url' => is_string($thing->web) ? $thing->web : null, 'title' => $thing->title, 'content_html' => $thing->abroad() ?: htmlspecialchars($thing->headline()), 'summary' => $thing->summary,
            'image' => $full($thing->picture), 'date_published' => Time::iso($thing->published ?: $thing->created), 'date_modified' => Time::iso(max($thing->changed, $thing->published)), 'authors' => $author->id ? [array_filter(['name' => $author->title, 'url' => $author->url(true), 'avatar' => $full($author->picture)])] : null, 'tags' => $thing->tags(), 'language' => $thing->language,
            'attachments' => array_map(static fn ($file) => array_filter(['url' => $file['url'], 'mime_type' => $file['type'], 'title' => $file['name'], 'size_in_bytes' => $file['size'], 'duration_in_seconds' => $file['duration']]), Thing::files($thing))]) . "\n";
    },
    'end' => static fn (array $about): string => ']}'];
