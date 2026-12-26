<?php
return ['title' => 'Folder', 'plural' => 'Folders', 'also' => ['directory', 'box'], 'about' => 'Holds anything: posts, photos, files, events, and other folders', 'icon' => 'folder', 'address' => 'folders', 'order' => 25, 'holds' => ['*'], 'attaches' => true, 'schema' => 'Collection', 'activity' => 'Collection',
    'fields' => [
        'title' => ['title' => 'Name', 'required' => true],
        'cover' => ['type' => 'picture', 'title' => 'Cover', 'help' => 'If empty, the first picture is used', 'show' => 'none', 'order' => 5, 'main' => true],
        'text' => ['title' => 'Description', 'size' => 'small'],
    ]];
