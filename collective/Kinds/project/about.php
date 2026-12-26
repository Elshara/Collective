<?php
return ['title' => 'Project', 'plural' => 'Projects', 'also' => ['plan', 'undertaking'], 'about' => 'Something you want to get done, alone or together: with steps, a diary, and everything that belongs to it', 'icon' => 'rocket', 'address' => 'projects', 'order' => 24, 'holds' => ['*'], 'attaches' => true, 'schema' => 'Project', 'activity' => 'Collection',
    'fields' => [
        'title' => ['title' => 'Name', 'required' => true],
        'cover' => ['type' => 'picture', 'title' => 'Picture', 'show' => 'head', 'order' => 5, 'main' => true],
        'text' => ['title' => 'What do you want to do?'],
        'stage' => ['type' => 'choice', 'title' => 'How far is it?', 'options' => ['idea' => 'An idea', 'planned' => 'Planned', 'running' => 'Under way', 'paused' => 'Resting', 'done' => 'Done'], 'default' => 'running', 'filter' => true, 'show' => 'facts', 'order' => 25],
        'ends' => ['type' => 'moment', 'title' => 'When should it be done?', 'column' => true, 'show' => 'facts', 'order' => 26],
    ]];
