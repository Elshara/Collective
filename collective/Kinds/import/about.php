<?php
return ['title' => 'Import', 'plural' => 'Imports', 'about' => 'Something that is taken over from elsewhere', 'icon' => 'upload', 'address' => 'import', 'page' => 'import', 'order' => 46, 'group' => 'inner', 'display' => 'list', 'replies' => false, 'reactions' => false, 'starts' => ['audience' => 'me'], 'who' => ['publish' => []],
    'fields' => ['tags' => null, 'audience' => null, 'place' => null, 'language' => null, 'text' => null,
        'stage' => ['type' => 'choice', 'title' => 'State', 'options' => ['ready' => 'Waits for your choice', 'running' => 'At work', 'paused' => 'Paused', 'finished' => 'Finished', 'failed' => 'Stopped by a problem', 'undone' => 'Taken back'], 'auto' => true, 'filter' => true, 'show' => 'none'],
        'next' => ['type' => 'moment', 'title' => 'Next look', 'auto' => true, 'show' => 'none']]];
