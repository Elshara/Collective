<?php
return ['title' => 'Step', 'plural' => 'Steps', 'also' => ['task', 'to-do'], 'about' => 'Something to do in a project', 'icon' => 'circle-check', 'address' => 'steps', 'order' => 27, 'places' => ['project'], 'display' => 'steps', 'schema' => 'Action',
    'fields' => [
        'title' => ['title' => 'What is to be done?', 'required' => true],
        'text' => ['title' => 'More about it', 'size' => 'small'],
        'helpers' => ['type' => 'people', 'title' => 'Who does it?', 'helps' => true, 'filter' => true, 'show' => 'facts', 'brief' => true, 'order' => 25],
        'ends' => ['type' => 'moment', 'title' => 'By when?', 'column' => true, 'show' => 'facts', 'brief' => 'by {value}', 'order' => 26],
        'done' => ['type' => 'done', 'title' => 'Done', 'filter' => true, 'show' => 'facts', 'order' => 27, 'group' => 'More'],
    ]];
