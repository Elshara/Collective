<?php
return ['title' => 'Comment', 'plural' => 'Comments', 'also' => ['reply', 'response'], 'about' => 'An answer to something', 'icon' => 'message-circle', 'address' => 'comments', 'order' => 400, 'group' => 'inner', 'carries' => true, 'display' => 'talk', 'sort' => 'oldest', 'schema' => 'Comment',
    'fields' => [
        'title' => null, 'tags' => null, 'audience' => null, 'place' => null, 'language' => null,
        'text' => ['title' => 'Your comment', 'ask' => 'What do you want to say?', 'example' => 'Write a comment …', 'size' => 'small', 'needs' => ['files']],
        'files' => ['type' => 'files', 'title' => 'Pictures, videos and files', 'ask' => 'Which pictures and files belong to it?', 'show' => 'body', 'order' => 30],
    ]];
