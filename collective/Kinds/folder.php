<?php
/** What the others are made of: an album, a collection and a project say only in what they differ from it. */
return ['title' => 'Folder', 'plural' => 'Folders', 'heard' => static fn (array $signs): float => $signs['isName'] ? .28 : 0, 'also' => ['directory', 'box'], 'about' => 'Holds anything: posts, photos, files, events, and other folders', 'icon' => 'folder', 'address' => 'folders', 'order' => 25, 'holds' => ['*'], 'attaches' => true, 'schema' => 'Collection', 'activity' => 'Collection',
    'shows' => ['attached' => [], '*' => ['display' => 'cards']],
    'fields' => [
        'title' => ['title' => 'Name', 'ask' => 'What is it called?', 'required' => true],
        'cover' => ['type' => 'picture', 'title' => 'Cover', 'help' => 'If empty, the first picture in it is used', 'show' => 'head', 'order' => 5, 'main' => true],
        'text' => ['title' => 'Description', 'ask' => 'What do you want to say about it?', 'size' => 'small'],
        'display' => ['type' => 'display', 'title' => 'How is it shown?', 'none' => 'As usual', 'show' => 'none', 'order' => 40, 'group' => 'More'],
        'sort' => ['type' => 'measure', 'title' => 'In which order?', 'none' => 'As usual', 'show' => 'none', 'order' => 41, 'group' => 'More'],
        'open' => ['type' => 'choice', 'title' => 'Who may add something?', 'help' => 'As usual: in a space its members, otherwise only you and those who write it with you', 'none' => 'As usual', 'options' => ['me' => 'Only I, and those who write it with me', 'friends' => 'My friends', 'followers' => 'People who follow me', 'place' => 'Members of the space', 'members' => 'Everyone who has signed in'], 'show' => 'none', 'order' => 42, 'group' => 'More'],
    ]];
