<?php
return ['title' => 'Role', 'plural' => 'Roles', 'about' => 'A group of people with the same permissions', 'icon' => 'shield', 'address' => 'roles', 'order' => 62, 'group' => 'building', 'inner' => true, 'replies' => false, 'reactions' => false, 'who' => ['publish' => ['administrator']],
    'fields' => ['title' => ['title' => 'Name', 'required' => true], 'text' => ['type' => 'line', 'title' => 'Who is it for?'], 'icon' => ['type' => 'icon', 'title' => 'Icon', 'default' => 'award', 'order' => 5], 'badge' => ['type' => 'yes', 'title' => 'Show the role next to the names', 'order' => 6],
        'tags' => null, 'audience' => null, 'place' => null, 'language' => null]];
