<?php
namespace Collective;

/**
 * Reads the entries of a feed. A feed of recordings (podcast) gives songs, any other one articles.
 *
 *     $feed = '<?xml version="1.0"?><rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel><title>Blog</title><item><title>A &amp; B</title><link>https://x.example/a</link><description>Short</description><content:encoded><![CDATA[<p>Long</p>]]></content:encoded><pubDate>Wed, 01 May 2019 10:00:00 GMT</pubDate><category>Roses</category><dc:creator>Ada</dc:creator><enclosure url="https://x.example/a.jpg" type="image/jpeg" length="5"/></item></channel></rss>';
 *     $one = iterator_to_array(Formats::get('rss')->read(file_called($feed, 'feed')), false)[0];
 *     [$one['kind'], $one['title'], $one['text'], $one['url'], $one['tags'], $one['person'], $one['published'], $one['cover']]  →  ['article', 'A & B', '<p>Long</p>', 'https://x.example/a', ['Roses'], ['title' => 'Ada'], 1556704800, 'https://x.example/a.jpg']
 *     $feed = '<rss xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"><channel><item><title>One</title><itunes:duration>5</itunes:duration><enclosure url="https://x.example/1.mp3" type="audio/mpeg"/></item></channel></rss>';
 *     $one = iterator_to_array(Formats::get('rss')->read(file_called($feed, 'feed')), false)[0];
 *     [$one['kind'], $one['files'][0]['source']]  →  ['song', 'https://x.example/1.mp3']
 */
return function (Archive $files): \Generator {
    foreach (Xml::items($files->take($files->names()[0]), ['item']) as $one) {
        $dc = $one->children('http://purl.org/dc/elements/1.1/');
        $media = $one->children('http://search.yahoo.com/mrss/');
        $text = (string) $one->children('http://purl.org/rss/1.0/modules/content/')->encoded;
        $short = (string) $one->description;
        $list = [];
        $cover = null;
        foreach ($one->enclosure as $file) { if (str_starts_with((string) $file['type'], 'image/')) { $cover ??= (string) $file['url']; } elseif ((string) $file['url'] !== '') { $list[] = ['source' => (string) $file['url'], 'type' => (string) $file['type']]; } }
        foreach ([$media, ...($media->group ? [$media->group->children('http://search.yahoo.com/mrss/')] : [])] as $of) {
            foreach ($of->content as $file) { $url = (string) $file->attributes()['url']; if ($url !== '' && (str_starts_with((string) $file->attributes()['type'], 'image/') || (string) $file->attributes()['medium'] === 'image')) { $cover ??= $url; } }
            foreach ($of->thumbnail as $file) { $cover ??= (string) $file->attributes()['url'] ?: null; }
        }
        $isSound = $list && str_starts_with($list[0]['type'], 'audio/');
        $author = trim((string) $dc->creator ?: (string) $one->children('http://www.itunes.com/dtds/podcast-1.0.dtd')->author ?: trim(preg_replace('/^\S+@\S+\s*\((.*)\)$/', '$1', (string) $one->author)));
        yield ['id' => (string) $one->guid ?: (string) $one->link, 'url' => (string) $one->link ?: ((string) $one->guid['isPermaLink'] !== 'false' && str_starts_with((string) $one->guid, 'http') ? (string) $one->guid : ''), 'kind' => $isSound ? 'song' : 'article',
            'title' => trim(html_entity_decode(strip_tags((string) $one->title), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 'text' => $text !== '' ? $text : $short, 'summary' => $text !== '' ? Text::plain($short) : '', 'tags' => array_values(array_filter(array_map(static fn ($tag) => trim((string) $tag), iterator_to_array($one->category, false)))),
            'published' => strtotime((string) $one->pubDate ?: (string) $dc->date) ?: null, 'person' => $author === '' ? null : ['title' => $author], 'cover' => $cover, 'files' => $list];
    }
};
