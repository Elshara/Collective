<?php /* A post with a picture, a link, an album and an event */
$posts[] = ['timestamp' => 1682935200, 'title' => 'Ada updated her status.', 'data' => [['post' => "Gr\u{C3}\u{BC}n"], ['update_timestamp' => 5]], 'attachments' => [['data' => [['media' => ['uri' => 'posts/media/a.jpg', 'description' => 'A rose']], ['place' => ['name' => 'Rome', 'coordinate' => ['latitude' => 41.9, 'longitude' => 12.5]]]]]]];
$posts[] = ['timestamp' => 1682935300, 'data' => [['post' => 'Look']], 'attachments' => [['data' => [['external_context' => ['url' => 'https://x.example/', 'name' => 'Roses']]]]]];
$posts[] = ['timestamp' => 1682935400, 'title' => 'Ada changed her picture.'];
$parts['your_facebook_activity/posts/your_posts_1.json'] = json_encode($posts);
$parts['your_facebook_activity/posts/album/0.json'] = json_encode(['name' => 'Garden', 'last_modified_timestamp' => 1682935500, 'photos' => [['uri' => 'posts/media/b.jpg', 'creation_timestamp' => 1682935500, 'description' => 'B']]]);
$parts['your_facebook_activity/events/your_events.json'] = json_encode(['your_events_v2' => [['name' => 'Meeting', 'start_timestamp' => 1682935600, 'end_timestamp' => 1682939200, 'place' => ['name' => 'Café'], 'description' => 'Come', 'create_timestamp' => 1682935000]]]);
$records = iterator_to_array(Formats::get('facebook')->read(archive($parts)), false);
array_column($records, 'kind')  →  ['post', 'bookmark', 'photo', 'album', 'event']
[$records[0]['text'], $records[0]['files'], $records[0]['values']]  →  ['Grün', [['source' => 'posts/media/a.jpg', 'alt' => 'A rose']], ['spot' => ['address' => 'Rome', 'latitude' => 41.9, 'longitude' => 12.5]]]
[$records[1]['title'], $records[1]['values']['web'], $records[3]['holds'] === [$records[2]['id']]]  →  ['Roses', 'https://x.example/', true]
$records[4]['values']  →  ['time' => ['from' => 1682935600, 'to' => 1682939200], 'where' => 'spot', 'spot' => ['address' => 'Café']]
