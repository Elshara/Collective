<?php
namespace Collective;

/** RSS 2.0. With recordings in it, it is a podcast that every podcast program and directory accepts. */
return ['title' => 'RSS', 'about' => 'For feed readers; with recordings in it, a podcast', 'icon' => 'rss', 'ending' => 'rss', 'type' => 'application/rss+xml; charset=utf-8', 'for' => ['feed', 'export', 'import'], 'without' => ['person'], 'order' => 11, 'takes' => 'The entries of a blog, a news website or a podcast',
    'begin' => static function (array $about): string {
        $x = Format::named('xml');
        $picture = $about['picture'] ?? '';
        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:slash="http://purl.org/rss/1.0/modules/slash/" xmlns:media="http://search.yahoo.com/mrss/" xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd" xmlns:podcast="https://podcastindex.org/namespace/1.0"><channel>' . "\n"
            . $x('title', $about['title'] ?? 'Feed') . $x('link', $about['address'] ?? Request::origin()) . $x('description', ($about['about'] ?? '') ?: ($about['title'] ?? 'Feed')) . $x('language', strtolower($about['language'] ?? 'en'))
            . $x('lastBuildDate', gmdate('D, d M Y H:i:s \G\M\T', ($about['changed'] ?? 0) ?: time())) . $x('generator', 'Collective ' . COLLECTIVE_VERSION) . $x('ttl', '60')
            . (isset($about['self']) ? $x('atom:link', null, ['rel' => 'self', 'type' => 'application/rss+xml', 'href' => $about['self']]) : '') . (isset($about['next']) ? $x('atom:link', null, ['rel' => 'next', 'href' => $about['next']]) : '') . (isset($about['hub']) ? $x('atom:link', null, ['rel' => 'hub', 'href' => $about['hub']]) : '')
            . ($picture === '' ? '' : $x('image', [$x('url', $picture), $x('title', $about['title'] ?? 'Feed'), $x('link', $about['address'] ?? Request::origin())]) . $x('itunes:image', null, ['href' => $picture]))
            . $x('itunes:author', isset($about['person']) ? $about['person']->title : ($about['network'] ?? '')) . $x('itunes:summary', $about['about'] ?? '') . $x('itunes:explicit', 'false') . $x('itunes:type', 'episodic') . "\n";
    },
    'item' => static function (Idea $idea, array $about): string {
        $x = Format::named('xml');
        $files = Idea::files($idea);
        $heard = array_values(array_filter($files, static fn ($file) => preg_match('@^(audio|video)/@', $file['type'])));
        $main = $heard[0] ?? $files[0] ?? null;
        $length = $main['duration'] ?? 0;
        $content = $idea->abroad();
        $picture = $idea->picture === '' ? '' : (str_starts_with($idea->picture, '/') ? Request::origin() . $idea->picture : $idea->picture);
        return $x('item', [
            $x('title', $idea->headline(150)), $x('link', $idea->url(true)), $x('guid', $idea->anchor(), ['isPermaLink' => 'true']), $x('pubDate', gmdate('D, d M Y H:i:s \G\M\T', $idea->published ?: $idea->created)),
            $x('dc:creator', $idea->author()->title), $x('description', $idea->summary ?: Text::excerpt($idea->text, 500)), $x('content:encoded', $content),
            ...array_map(static fn ($tag) => $x('category', $tag), $idea->tags()),
            $main ? $x('enclosure', null, ['url' => $main['url'], 'length' => $main['size'], 'type' => $main['type']]) : '',
            ...array_map(static fn ($file) => $x('media:content', null, ['url' => $file['url'], 'type' => $file['type'], 'fileSize' => $file['size'] ?: null, 'medium' => strtok($file['type'], '/') === 'application' ? 'document' : strtok($file['type'], '/')]), count($files) > 1 ? $files : []),
            $picture === '' ? '' : $x('media:thumbnail', null, ['url' => $picture]),
            ...($heard ? [$x('itunes:author', (string) ($idea->artist ?: $idea->author()->title)), $x('itunes:summary', Text::excerpt($idea->text, 1000)), $length ? $x('itunes:duration', gmdate($length >= 3600 ? 'G:i:s' : 'i:s', $length)) : '', $picture === '' ? '' : $x('itunes:image', null, ['href' => $picture]), $x('itunes:explicit', 'false')] : []),
            $idea->word()->replies && ! $idea->parent ? $x('comments', $idea->url(true) . '#talk') . $x('slash:comments', (string) $idea->replies) : '',
        ]) . "\n";
    },
    'end' => static fn (array $about): string => "</channel></rss>\n"];
