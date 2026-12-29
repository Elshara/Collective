<?php
return ['title' => 'Video', 'plural' => 'Videos', 'about' => 'A film, from here or from another website', 'heard' => static fn (array $signs): float => $signs['isVideo'] ? .97 : 0, 'also' => ['film', 'clip', 'movie'], 'icon' => 'video', 'address' => 'videos', 'order' => 5, 'isPart' => true, 'schema' => 'VideoObject', 'activity' => 'Video',
    'fields' => [
        'title' => ['title' => 'Title', 'ask' => 'What is it called?', 'required' => true],
        'from' => ['type' => 'choice', 'title' => 'Where is the video?', 'options' => ['file' => 'On my device', 'web' => 'On another website'], 'default' => 'file', 'show' => 'none', 'order' => 2],
        'video' => ['type' => 'video', 'title' => 'Video file', 'ask' => 'Which video is it?', 'why' => 'Without it, there is nothing to watch.', 'required' => true, 'when' => [['from', 'is', 'file']], 'show' => 'head', 'order' => 3, 'main' => true],
        'embed' => ['type' => 'embed', 'title' => 'Address of the video', 'help' => 'From YouTube, Vimeo, PeerTube, TikTok, Twitch and many others', 'required' => true, 'when' => [['from', 'is', 'web']], 'show' => 'head', 'order' => 3],
        'cover' => ['type' => 'picture', 'title' => 'Preview picture', 'show' => 'none', 'order' => 5, 'main' => true],
        'text' => ['title' => 'Description', 'ask' => 'What do you want to say about it?', 'size' => 'small'],
    ]];
