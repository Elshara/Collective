<?php
return ['title' => 'Link', 'plural' => 'Links', 'heard' => static fn (array $signs): float => $signs['address'] !== '' ? .9 : 0, 'also' => ['bookmark', 'website', 'web page', 'address'], 'about' => 'A website worth visiting. Together they are a directory.', 'icon' => 'link', 'address' => 'links', 'order' => 11, 'display' => 'list', 'sort' => 'best', 'schema' => 'WebPage', 'activity' => 'Link',
    'fields' => [
        'web' => ['type' => 'web', 'title' => 'Address', 'ask' => 'Which address do you want to keep?', 'why' => 'There it leads whoever opens it.', 'required' => true, 'show' => 'head', 'order' => 0, 'filter' => true, 'preview' => true],
        'title' => ['title' => 'Name', 'ask' => 'What is it called?', 'required' => true],
        'text' => ['title' => 'Description', 'ask' => 'What do you want to say about it?', 'size' => 'small'],
        'section' => ['type' => 'choice', 'title' => 'Section', 'options' => [], 'grows' => true, 'filter' => true, 'order' => 30],
        'cover' => ['type' => 'picture', 'title' => 'Picture', 'show' => 'none', 'order' => 40, 'main' => true, 'group' => 'More'],
    ]];
