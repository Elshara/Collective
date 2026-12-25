<?php
return ['title' => 'Topic', 'plural' => 'Forum', 'about' => 'Something to talk about', 'icon' => 'messages', 'address' => 'forum', 'order' => 10, 'display' => 'list', 'sort' => 'active', 'schema' => 'DiscussionForumPosting',
    'fields' => [
        'title' => ['required' => true],
        'text' => ['required' => true],
        'files' => ['type' => 'files', 'title' => 'Attachments', 'show' => 'body', 'order' => 30, 'group' => 'More'],
    ]];
