<?php
namespace Collective;

/**
 * Reads notes with their files.
 *
 *     $hash = md5('picture');
 *     $note = '<note><title>Roses</title><created>20190501T100000Z</created><tag>garden</tag><note-attributes><source-url>https://x.example/</source-url></note-attributes><content><![CDATA[<?xml version="1.0"?><!DOCTYPE en-note SYSTEM "http://xml.evernote.com/pub/enml2.dtd"><en-note><div><en-todo checked="true"/>Water</div><en-media type="image/png" hash="' . $hash . '"/></en-note>]]></content><resource><data encoding="base64">' . base64_encode('picture') . '</data><mime>image/png</mime><resource-attributes><file-name>a.png</file-name></resource-attributes></resource></note>';
 *     $one = iterator_to_array(Formats::get('evernote')->read(file_called("<en-export>$note</en-export>", 'x.enex')), false)[0];
 *     [$one['title'], $one['tags'], $one['published'], $one['audience'], $one['kind']]  →  ['Roses', ['garden'], 1556704800, 'me', 'note']
 *     $one['text'] === "<div>☑ Water</div><img src=\"part:$hash\"><p><a href=\"https://x.example/\">https://x.example/</a></p>"  →  true
 *     [$one['files'][0]['as'] === "part:$hash", $one['files'][0]['name'], $one['files'][0]['data']]  →  [true, 'a.png', 'picture']
 */
return function (Archive $files): \Generator {
    foreach ($files->names('/\.enex$/i') as $name) {
        foreach (Xml::items($files->take($name), ['note']) as $n => $note) {
            $list = $names = [];
            foreach ($note->resource as $resource) {
                $data = base64_decode(preg_replace('/\s+/', '', (string) $resource->data), true);
                if ($data === false || $data === '') { continue; }
                $hash = md5($data);
                $names[$hash] = [(string) $resource->{'resource-attributes'}->{'file-name'} ?: 'file.' . (preg_replace('~^.*/|\+.*$~', '', (string) $resource->mime) ?: 'bin'), (string) $resource->mime];
                $list[] = ['as' => "part:$hash", 'data' => $data, 'name' => $names[$hash][0], 'type' => $names[$hash][1]];
            }
            $text = preg_replace(['/^.*?<en-note[^>]*>/s', '~</en-note>.*$~s', '~<en-crypt\b.*?</en-crypt>~s', '~<en-todo\b[^>]*checked="true"[^>]*/?>~', '~<en-todo\b[^>]*/?>~', '~</en-(?:todo|media)>~'], ['', '', '', '☑ ', '☐ ', ''], (string) $note->content);
            $text = preg_replace_callback('~<en-media\b([^>]*)/?>~', static function ($match) use ($names) {
                $hash = preg_match('/hash="(\w+)"/', $match[1], $part) ? $part[1] : '';
                [$title, $type] = $names[$hash] ?? ['', ''];
                return $title === '' ? '' : (str_starts_with($type, 'image/') ? '<img src="part:' . $hash . '">' : '<a href="part:' . $hash . '">' . htmlspecialchars($title) . '</a>');
            }, $text);
            $source = (string) $note->{'note-attributes'}->{'source-url'};
            if ($source !== '') { $text .= '<p><a href="' . htmlspecialchars($source) . '">' . htmlspecialchars($source) . '</a></p>'; }
            $time = static fn (string $text): ?int => strtotime(preg_replace('/^(\d{4})(\d\d)(\d\d)T(\d\d)(\d\d)(\d\d)Z$/', '$1-$2-$3 $4:$5:$6 UTC', $text)) ?: null;
            yield ['id' => "$name#$n", 'kind' => 'note', 'title' => trim((string) $note->title), 'text' => trim($text), 'tags' => array_map('strval', iterator_to_array($note->tag, false)), 'published' => $time((string) $note->created), 'changed' => $time((string) $note->updated), 'audience' => 'me', 'files' => $list];
        }
    }
};
