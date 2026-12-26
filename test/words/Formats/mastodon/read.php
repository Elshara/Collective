<?php /* An archive with a post, a thread, an answer to somebody else, a poll, a repeated post and a private message */
$public = 'https://www.w3.org/ns/activitystreams#Public';
$me = 'https://m.example/users/ada';
$note = fn ($id, $more) => ['id' => "$me/statuses/$id/activity", 'type' => 'Create', 'published' => '2023-05-01T10:00:00Z', 'object' => $more + ['id' => "$me/statuses/$id", 'type' => 'Note', 'url' => "https://m.example/@ada/$id", 'published' => '2023-05-01T10:00:00Z', 'to' => [$public], 'cc' => ["$me/followers"], 'content' => "<p>Post $id</p>", 'attachment' => [], 'tag' => []]];
$items[] = $note(1, ['summary' => 'Thorns', 'tag' => [['type' => 'Hashtag', 'name' => '#roses'], ['type' => 'Mention', 'name' => '@ben']], 'attachment' => [['type' => 'Document', 'mediaType' => 'image/jpeg', 'url' => '/media_attachments/files/1/original/a.jpg', 'name' => 'A red rose']], 'contentMap' => ['en' => 'x']]);
$items[] = $note(2, ['inReplyTo' => "$me/statuses/1"]);
$items[] = $note(3, ['inReplyTo' => 'https://other.example/users/ben/statuses/5']);
$items[] = $note(4, ['type' => 'Question', 'content' => '<p>Which colour?</p>', 'oneOf' => [['type' => 'Note', 'name' => 'Red'], ['type' => 'Note', 'name' => 'White']], 'endTime' => '2023-05-02T10:00:00Z']);
$items[] = ['id' => "$me/statuses/5/activity", 'type' => 'Announce', 'published' => '2023-05-01T10:00:00Z', 'object' => 'https://other.example/users/ben/statuses/6'];
$items[] = $note(6, ['to' => ['https://other.example/users/ben'], 'cc' => []]);
$items[] = $note(7, ['to' => ["$me/followers"], 'cc' => []]);
$files = archive(['actor.json' => json_encode(['id' => $me, 'preferredUsername' => 'ada', 'name' => 'Ada', 'url' => 'https://m.example/@ada']), 'outbox.json' => json_encode(['type' => 'OrderedCollection', 'orderedItems' => $items], 64), 'media_attachments/files/1/original/a.jpg' => 'x']);
$records = iterator_to_array(Formats::get('mastodon')->read($files), false);
array_column($records, 'kind')  →  ['post', 'comment', 'answer', 'poll', 'repeat', 'letter', 'post']
$first = $records[0];
[$first['tags'], $first['files'], $first['values'], $first['url'], $first['language'], $first['published'], $first['person']['name']]  →  [['roses'], [['source' => 'media_attachments/files/1/original/a.jpg', 'alt' => 'A red rose', 'type' => 'image/jpeg']], ['warning' => 'Thorns'], 'https://m.example/@ada/1', 'en', 1682935200, 'ada']
[$records[1]['about'], $records[2]['values']['web'], $records[4]['values']['web'], $records[6]['audience']]  →  ['https://m.example/users/ada/statuses/1', 'https://other.example/users/ben/statuses/5', 'https://other.example/users/ben/statuses/6', 'followers']
[$records[3]['title'], $records[3]['values']]  →  ['Which colour?', ['options' => ['Red', 'White'], 'ends' => 1683021600]]
