<?php
namespace Collective;

/** Atom (RFC 4287), which nearly every feed reader and many networks understand. */
return ['title' => 'Atom', 'about' => 'For feed readers and other networks', 'icon' => 'rss', 'ending' => 'atom', 'type' => 'application/atom+xml; charset=utf-8', 'for' => ['feed', 'export', 'import'], 'without' => ['person'], 'order' => 10, 'takes' => 'The entries of a blog; copies of blogs at Blogger with pages and comments',
    'how' => ['At Blogger: open the settings of the blog, then “Back up content”.', 'Choose the file here.'],
    'begin' => static function (array $about): string {
        $x = Format::named('xml');
        $link = static fn (string $rel, ?string $href, ?string $type = null) => $href ? $x('link', null, ['rel' => $rel, 'type' => $type, 'href' => $href]) : '';
        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<feed xmlns="http://www.w3.org/2005/Atom" xmlns:thr="http://purl.org/syndication/thread/1.0" xmlns:media="http://search.yahoo.com/mrss/" xmlns:georss="http://www.georss.org/georss" xml:lang="' . htmlspecialchars($about['language'] ?? 'en') . '">' . "\n"
            . $x('title', $about['title'] ?? 'Feed') . $x('subtitle', $about['about'] ?? '') . $x('id', $about['address'] ?? $about['self'] ?? Request::origin()) . $x('updated', Time::iso(($about['changed'] ?? 0) ?: time()))
            . $link('self', $about['self'] ?? null, 'application/atom+xml') . $link('alternate', $about['address'] ?? null, 'text/html') . $link('next', $about['next'] ?? null) . $link('hub', $about['hub'] ?? null)
            . $x('icon', $about['icon'] ?? '') . $x('logo', $about['picture'] ?? '') . (isset($about['person']) ? $x('author', [$x('name', $about['person']->title), $x('uri', $about['person']->url(true))]) : '') . $x('generator', 'Collective', ['version' => COLLECTIVE_VERSION]) . "\n";
    },
    'item' => static function (Thing $thing, array $about): string {
        $x = Format::named('xml');
        $author = $thing->author();
        $parent = $thing->parent ? Thing::get($thing->parent) : null;
        $files = Thing::files($thing);
        $picture = $thing->picture === '' ? '' : (str_starts_with($thing->picture, '/') ? Request::origin() . File::resized($thing->picture, 600) : $thing->picture);
        return $x('entry', [
            $x('id', $thing->anchor()), $x('title', $thing->headline(150)), $x('link', null, ['rel' => 'alternate', 'type' => 'text/html', 'href' => $thing->url(true)]),
            $x('published', Time::iso($thing->published ?: $thing->created)), $x('updated', Time::iso(max($thing->changed, $thing->published))),
            $author->id ? $x('author', [$x('name', $author->title), $x('uri', $author->url(true))]) : $x('author', [$x('name', $about['network'] ?? $author->title)]),
            $x('summary', $thing->summary), $x('content', Text::absolute($thing->abroad()), ['type' => 'html', 'xml:lang' => $thing->language ?: null]),
            ...array_map(static fn ($tag) => $x('category', null, ['term' => $tag]), $thing->tags()),
            ...array_map(static fn ($file) => $x('link', null, ['rel' => 'enclosure', 'type' => $file['type'], 'length' => $file['size'] ?: null, 'title' => $file['name'], 'href' => $file['url']]), $files),
            $picture === '' ? '' : $x('media:thumbnail', null, ['url' => $picture]),
            $parent ? $x('thr:in-reply-to', null, ['ref' => $parent->anchor(), 'href' => $parent->url(true), 'type' => 'text/html']) : '',
            $thing->word()->replies && ! $thing->parent ? $x('link', null, ['rel' => 'replies', 'type' => 'application/atom+xml', 'href' => $thing->url(true) . '/feed', 'thr:count' => $thing->replies]) : '',
            isset($thing->spot['latitude']) ? $x('georss:point', $thing->spot['latitude'] . ' ' . $thing->spot['longitude']) : '',
        ]) . "\n";
    },
    'end' => static fn (array $about): string => "</feed>\n"];
