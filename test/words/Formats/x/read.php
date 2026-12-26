<?php /* A post with a picture, its continuation, an answer to somebody else, a repeated post, and the old form of the archive */
$posts[] = ['tweet' => ['id_str' => '10', 'full_text' => 'Red &amp; white #roses https://t.co/m', 'created_at' => 'Mon May 01 10:00:00 +0000 2023', 'lang' => 'en', 'entities' => ['hashtags' => [['text' => 'roses']], 'urls' => []], 'extended_entities' => ['media' => [['url' => 'https://t.co/m', 'media_url_https' => 'https://pbs.twimg.com/media/A.jpg', 'type' => 'photo']]]]];
$posts[] = ['tweet' => ['id_str' => '11', 'full_text' => 'And yellow', 'created_at' => 'Mon May 01 10:01:00 +0000 2023', 'in_reply_to_status_id_str' => '10', 'in_reply_to_user_id_str' => '7', 'in_reply_to_screen_name' => 'ada']];
$posts[] = ['tweet' => ['id_str' => '12', 'full_text' => '@ben Yes', 'created_at' => 'Mon May 01 10:02:00 +0000 2023', 'in_reply_to_status_id_str' => '99', 'in_reply_to_user_id_str' => '8', 'in_reply_to_screen_name' => 'ben']];
$posts[] = ['tweet' => ['id_str' => '13', 'full_text' => 'RT @ben: Hello', 'created_at' => 'Mon May 01 10:03:00 +0000 2023']];
$files = archive(['data/account.js' => 'window.YTD.account.part0 = [{"account": {"username": "ada", "accountId": "7", "accountDisplayName": "Ada"}}]', 'data/tweets.js' => 'window.YTD.tweets.part0 = ' . json_encode($posts), 'data/tweets_media/10-A.jpg' => 'x']);
$records = iterator_to_array(Formats::get('x')->read($files), false);
array_column($records, 'kind')  →  ['post', 'comment', 'answer', 'repeat']
$first = $records[0];
[$first['text'], $first['url'], $first['tags'], $first['files'][0]['source'], $first['published'], $first['language'], $first['person']['title']]  →  ['<p>Red &amp; white #roses</p>', 'https://x.com/ada/status/10', ['roses'], 'data/tweets_media/10-A.jpg', 1682935200, 'en', 'Ada']
[$records[1]['about'], $records[2]['values']['web'], $records[2]['text']]  →  ['10', 'https://x.com/ben/status/99', '<p><a href="https://x.com/ben">@ben</a> Yes</p>']
$old = archive(['data/js/tweets/2012_01.js' => 'Grailbird.data.tweets_2012_01 = [{"id_str": "5", "text": "Old", "created_at": "2012-01-03 10:00:00 +0000"}]']);
[Formats::get('x')->knows($old), iterator_to_array(Formats::get('x')->read($old), false)[0]['text']]  →  [true, '<p>Old</p>']
