<?php
return ['title' => 'Post', 'plural' => 'Posts', 'heard' => static fn (array $signs): float => $signs['length'] < 800 ? .55 : .4, 'also' => ['status', 'update', 'entry'], 'about' => 'A few words, with or without pictures', 'icon' => 'message-square', 'address' => 'posts', 'order' => 1, 'display' => 'feed', 'schema' => 'SocialMediaPosting',
    'fields' => [
        'title' => ['title' => 'Title', 'ask' => 'What is the title?', 'group' => 'More'],
        'text' => ['title' => 'What is on your mind?', 'size' => 'small', 'needs' => ['files', 'link', 'title']],
        'files' => ['type' => 'files', 'title' => 'Pictures, videos and files', 'ask' => 'Which pictures and files belong to it?', 'show' => 'body', 'order' => 30],
        'warning' => ['type' => 'line', 'title' => 'Warning', 'ask' => 'What should people know before they open it?', 'help' => 'Shown first. The post opens when somebody wants to read on.', 'show' => 'none', 'order' => 70, 'group' => 'More'],
        'spot' => ['type' => 'spot', 'title' => 'Location', 'ask' => 'Where is it?', 'order' => 60, 'group' => 'More', 'brief' => true],
    ]];
