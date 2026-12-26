<?php /* The file of an account with a post that has a link and a picture, its continuation and an answer to somebody else */
$head = fn ($sort, $n) => $n < 24 ? chr($sort << 5 | $n) : ($n < 256 ? chr($sort << 5 | 24) . chr($n) : chr($sort << 5 | 25) . pack('n', $n));
$cbor = null;
$cbor = function ($value) use (&$cbor, $head) { return match (true) { is_int($value) => $head(0, $value), $value === null => "\xf6", is_object($value) => "\xd8\x2a" . $head(2, strlen($value->link) + 1) . "\0" . $value->link, is_array($value) && array_is_list($value) => $head(4, count($value)) . implode('', array_map($cbor, $value)), is_array($value) => $head(5, count($value)) . implode('', array_map(fn ($k, $v) => $head(3, strlen($k)) . $k . $cbor($v), array_keys($value), $value)), default => $head(3, strlen($value)) . $value }; };
$link = fn ($bytes) => (object) ['link' => "\x01\x71\x12\x20" . hash('sha256', $bytes, true)];
$block = function ($value) use ($cbor, $link) { $data = $cbor($value); $all = $link($data)->link . $data; $n = strlen($all); $size = ''; while ($n > 127) { $size .= chr($n & 127 | 128); $n >>= 7; } return $size . chr($n) . $all; };
$post = fn ($text, $more = []) => ['$type' => 'app.bsky.feed.post', 'text' => $text, 'createdAt' => '2024-05-01T10:00:00.000Z', 'langs' => ['en']] + $more;
$one = $post('See x.example', ['facets' => [['index' => ['byteStart' => 4, 'byteEnd' => 13], 'features' => [['$type' => 'app.bsky.richtext.facet#link', 'uri' => 'https://x.example/']]]], 'embed' => ['$type' => 'app.bsky.embed.images', 'images' => [['alt' => 'A rose', 'image' => ['ref' => $link('picture'), 'mimeType' => 'image/jpeg']]]]]);
$two = $post('More', ['reply' => ['parent' => ['uri' => 'at://did:plc:ada/app.bsky.feed.post/3aaa'], 'root' => ['uri' => 'x']]]);
$three = $post('Yes', ['reply' => ['parent' => ['uri' => 'at://did:plc:ben/app.bsky.feed.post/3zzz'], 'root' => ['uri' => 'x']]]);
$tree = ['l' => null, 'e' => [['p' => 0, 'k' => 'app.bsky.feed.post/3aaa', 'v' => $link($cbor($one)), 't' => null], ['p' => 20, 'k' => 'aab', 'v' => $link($cbor($two)), 't' => null], ['p' => 20, 'k' => 'aac', 'v' => $link($cbor($three)), 't' => null]]];
$commit = ['did' => 'did:plc:ada', 'rev' => '1', 'sig' => 'x', 'data' => $link($cbor($tree)), 'version' => 3];
$start = $cbor(['roots' => [$link($cbor($commit))], 'version' => 1]);
$file = file_called(chr(strlen($start)) . $start . $block($commit) . $block($tree) . $block($three) . $block($one) . $block($two), 'repo.car');
Formats::get('bluesky')->knows($file)  →  true
$records = iterator_to_array(Formats::get('bluesky')->read($file), false);
array_map(fn ($one) => [$one['id'], $one['kind'], $one['about']], $records)  →  [['3aaa', 'post', null], ['3aab', 'comment', '3aaa'], ['3aac', 'answer', null]]
[$records[0]['text'], $records[0]['url'], $records[0]['files'][0]['alt'], $records[0]['published']]  →  ['<p>See <a href="https://x.example/">x.example</a></p>', 'https://bsky.app/profile/did:plc:ada/post/3aaa', 'A rose', 1714557600]
[str_starts_with($records[0]['files'][0]['source'], 'https://cdn.bsky.app/img/feed_fullsize/plain/did:plc:ada/bafyrei'), $records[2]['values']['web']]  →  [true, 'https://bsky.app/profile/did:plc:ben/post/3zzz']
