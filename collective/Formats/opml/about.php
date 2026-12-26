<?php
namespace Collective;

/** A list of feeds: another feed reader can follow all of them at once. */
return ['title' => 'List of feeds (OPML)', 'about' => 'Follow all of them in a feed reader', 'icon' => 'rss', 'ending' => 'opml', 'type' => 'text/x-opml; charset=utf-8', 'for' => ['feed', 'export', 'import'], 'order' => 32, 'takes' => 'Feeds from a feed reader or a podcast program, as links', 'isFile' => true, 'kinds' => ['person', 'space', 'tag'],
    'begin' => static fn (array $about): string => '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<opml version="2.0">' . Format::xml('head', [Format::xml('title', $about['title'] ?? ''), Format::xml('dateCreated', gmdate('D, d M Y H:i:s \G\M\T'))]) . "<body>\n",
    'item' => static function (Thing $thing, array $about): string {
        $url = $thing->url(true);
        if ($thing->kind === 'bookmark' && is_string($thing->web)) { return Format::xml('outline', null, ['type' => 'link', 'text' => $thing->headline(), 'url' => $thing->web]) . "\n"; }
        return in_array($thing->kind, ['person', 'space', 'tag', 'view'], true) || $thing->word()->replies ? Format::xml('outline', null, ['type' => 'rss', 'text' => $thing->headline(), 'title' => $thing->headline(), 'xmlUrl' => "$url/feed", 'htmlUrl' => $url]) . "\n" : '';
    },
    'end' => static fn (array $about): string => "</body></opml>\n"];
