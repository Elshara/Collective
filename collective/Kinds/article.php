<?php
return ['title' => 'Article', 'plural' => 'Articles', 'heard' => static fn (array $signs): float => $signs['length'] > 800 ? .8 : 0, 'also' => ['blog entry', 'essay'], 'about' => 'A longer text with a headline, as in a blog or a magazine', 'icon' => 'newspaper', 'address' => 'articles', 'order' => 2, 'schema' => 'Article', 'activity' => 'Article', 'feature' => true,
    'fields' => [
        'title' => ['title' => 'Headline', 'ask' => 'What is the headline?', 'why' => 'It stands in lists and links, and is the first thing that others read.', 'required' => true],
        'cover' => ['type' => 'picture', 'title' => 'Title picture', 'show' => 'head', 'order' => 5, 'main' => true],
        'summary' => ['type' => 'plain', 'title' => 'Summary', 'help' => 'One or two sentences for lists and search engines', 'most' => 500, 'column' => true, 'order' => 10, 'show' => 'none'],
        'text' => ['required' => true, 'size' => 'large'],
        'files' => ['type' => 'files', 'title' => 'Attachments', 'show' => 'body', 'order' => 40, 'group' => 'More'],
    ]];
