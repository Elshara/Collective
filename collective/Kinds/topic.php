<?php
return ['title' => 'Topic', 'plural' => 'Topics', 'heard' => static fn (array $signs): float => $signs['isQuestion'] ? .3 : 0, 'section' => 'Forum', 'also' => ['thread', 'discussion'], 'about' => 'Something to talk about', 'icon' => 'messages', 'address' => 'forum', 'order' => 10, 'display' => 'list', 'sort' => 'active', 'schema' => 'DiscussionForumPosting', 'calls' => ['reply' => ['do' => 'Reply', 'one' => 'reply', 'many' => 'replies']],
    'fields' => [
        'title' => ['required' => true],
        'text' => ['required' => true],
        'files' => ['type' => 'files', 'title' => 'Attachments', 'show' => 'body', 'order' => 30, 'group' => 'More'],
    ]];
