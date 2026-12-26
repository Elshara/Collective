<?php
namespace Collective;

/**
 * Reads what somebody has shared on LinkedIn.
 *
 *     $files = archive(['Shares.csv' => "Date,ShareLink,ShareCommentary,SharedUrl,MediaUrl,Visibility\n2019-05-01 10:00:00,https://www.linkedin.com/feed/update/x,\"Red \"\"roses\"\"\"\"\n\"\"\n\"\"at last #garden\",https://x.example/,,MEMBER_NETWORK\n", 'x' => '']);
 *     $one = iterator_to_array(Formats::get('linkedin')->read($files), false)[0];
 *     [$one['kind'], $one['text'], $one['tags'], $one['values'], $one['published']]  →  ['post', "Red \"roses\"\n\nat last #garden\nhttps://x.example/", ['garden'], [], 1556704800]
 */
return function (Archive $files): \Generator {
    foreach ($files->names('~(^|/)Shares\.csv$~') as $name) {
        foreach (Sheet::keyed(new Archive($files->take($name), 'Shares.csv')) as $n => $one) {
            // Each line of a text has got quotation marks of its own
            $text = trim(preg_replace('/\x{E000}"?/u', '', preg_replace('/"\n(?=")/', "\n\u{E000}", (string) ($one['sharecommentary'] ?? ''))));
            $url = (string) ($one['sharedurl'] ?? '');
            $media = (string) ($one['mediaurl'] ?? '');
            if ($text === '' && $url === '' && $media === '') { continue; }
            yield ['id' => ($one['sharelink'] ?? '') ?: "share-$n", 'url' => (string) ($one['sharelink'] ?? ''), 'kind' => 'post', 'text' => trim("$text\n$url"), 'format' => 'plain', 'tags' => Text::tags($text), 'published' => strtotime(($one['date'] ?? '') . ' UTC') ?: null, 'person' => ['isMe' => true], 'files' => $media === '' ? [] : [['source' => $media]], 'values' => []];
        }
    }
    foreach ($files->names('~(^|/)Articles/Articles/[^/]+\.html$~') as $name) { yield ['id' => $name, 'kind' => 'article', 'person' => ['isMe' => true]] + Xml::entry(Xml::page($files->text($name))); }
};
