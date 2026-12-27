<?php
return ['title' => 'Menu', 'button' => 'Keep', 'said' => 'Kept', 'icon' => 'list', 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true,
    'fields' => ['ways' => ['type' => 'rows', 'title' => 'Ways', 'ask' => 'Which ways?', 'most' => 60, 'help' => 'Leave the list empty to have it made from what is switched on', 'fields' => [
        'title' => ['title' => 'Words', 'required' => true, 'most' => 60], 'address' => ['title' => 'Address', 'required' => true, 'help' => 'A page of the network such as /photos, or a whole address', 'most' => 500], 'icon' => ['type' => 'icon', 'title' => 'Icon'],
        'group' => ['title' => 'Under this heading', 'most' => 60], 'who' => ['type' => 'roles', 'title' => 'Only for']]]]];
