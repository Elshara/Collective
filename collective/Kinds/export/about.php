<?php
return ['title' => 'Copy to take along', 'plural' => 'Copies to take along', 'about' => 'Things written into a file, to keep them or to take them elsewhere', 'icon' => 'download', 'address' => 'export', 'page' => 'export', 'class' => 'Export', 'order' => 47, 'group' => 'inner', 'display' => 'list', 'replies' => false, 'reactions' => false, 'starts' => ['audience' => 'me'], 'who' => ['publish' => []],
    'passes' => ['collect' => 'Looking for everything …', 'fill' => 'Writing one after the other …', 'tie' => 'Writing down what is connected …', 'close' => 'Packing …'], 'counted' => 'fill',
    'counts' => ['things' => 'Things', 'answers' => 'Comments by others', 'files' => 'Files'],
    'fields' => ['tags' => null, 'audience' => null, 'place' => null, 'language' => null, 'text' => null,
        'stage' => ['type' => 'choice', 'title' => 'State', 'options' => ['running' => 'At work', 'paused' => 'Paused', 'finished' => 'Finished', 'failed' => 'Stopped by a problem'], 'auto' => true, 'filter' => true, 'show' => 'none'],
        'next' => ['type' => 'moment', 'title' => 'Next copy', 'auto' => true, 'show' => 'none']]];
