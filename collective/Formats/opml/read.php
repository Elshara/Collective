<?php
namespace Collective;

/**
 * Reads a list of feeds as links. The headings under which they were become tags.
 *
 *     $list = '<opml version="2.0"><body><outline text="Garden"><outline type="rss" text="Roses &amp; co" xmlUrl="https://x.example/feed" htmlUrl="https://x.example/"/></outline><outline text="Alone" xmlUrl="https://y.example/feed"/></body></opml>';
 *     array_map(fn ($one) => [$one['title'], $one['values']['web'], $one['tags']], iterator_to_array(Formats::get('opml')->read(file_called($list, 'a.opml')), false))  →  [['Roses & co', 'https://x.example/', ['Garden']], ['Alone', 'https://y.example/feed', []]]
 */
return function (Archive $files): \Generator {
    $read = static function (\SimpleXMLElement $of, array $tags) use (&$read): \Generator {
        foreach ($of->outline as $one) {
            $title = (string) $one['title'] ?: (string) $one['text'];
            $feed = (string) $one['xmlUrl'];
            $url = (string) $one['htmlUrl'] ?: ((string) $one['url'] ?: $feed);
            if ($url !== '') { yield ['id' => $feed ?: $url, 'kind' => 'bookmark', 'title' => $title, 'text' => (string) $one['description'], 'format' => 'plain', 'tags' => $tags, 'values' => ['web' => $url, 'feed' => $feed]]; }
            yield from $read($one, $url === '' && $title !== '' ? [...$tags, $title] : $tags);
        }
    };
    foreach (Xml::items($files->take($files->names()[0]), ['body']) as $body) { yield from $read($body, []); }
};
