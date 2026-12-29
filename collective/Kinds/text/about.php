<?php
/** Words that stand on a page. It has no page of its own: its address is its place on that page. */
return ['title' => 'Text', 'plural' => 'Texts', 'about' => 'Words, pictures, tables: whatever can be written', 'icon' => 'letter-text', 'address' => 'texts', 'order' => 58, 'group' => 'building', 'inner' => true, 'isPiece' => true, 'places' => ['page'], 'talk' => false, 'reacts' => false, 'schema' => 'WebPageElement',
    'fields' => [
        'title' => null,
        'text' => ['title' => 'Text', 'ask' => 'What does it say?', 'why' => 'This is what others read there.', 'size' => 'large', 'needs' => ['files']],
        'files' => ['type' => 'files', 'title' => 'Pictures and files', 'ask' => 'Which pictures and files belong to it?', 'show' => 'body', 'order' => 30],
        'place' => ['title' => 'On which page does it stand?', 'ask' => 'On which page does it stand?', 'why' => 'It is a part of that page, and is seen only there.'],
        'width' => \Collective\Field::width(), 'tags' => null, 'language' => null,
    ]];
