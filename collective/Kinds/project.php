<?php
return ['title' => 'Project', 'plural' => 'Projects', 'heard' => static fn (array $signs): float => count($signs['list']) > 1 && ! $signs['isQuestion'] ? .8 : ($signs['isName'] ? .3 : 0), 'like' => 'folder', 'also' => ['plan', 'undertaking'], 'about' => 'Something you want to get done, alone or together: with steps, a diary, and everything that belongs to it', 'icon' => 'rocket', 'address' => 'projects', 'order' => 24, 'schema' => 'Project',
    'shows' => ['step' => ['display' => 'steps', 'grows' => true], 'attached' => [], '*' => ['display' => 'feed', 'sort' => 'newest']],
    'fields' => [
        'cover' => ['title' => 'Picture'],
        'text' => ['title' => 'What do you want to do?', 'size' => 'middle'],
        'stage' => ['type' => 'choice', 'title' => 'How far is it?', 'options' => ['idea' => 'An idea', 'planned' => 'Planned', 'running' => 'Under way', 'paused' => 'Resting', 'done' => 'Done'], 'default' => 'running', 'tick' => 'done', 'filter' => true, 'show' => 'facts', 'order' => 25],
        'ends' => ['type' => 'moment', 'title' => 'When should it be done?', 'column' => true, 'show' => 'facts', 'order' => 26],
    ]];
