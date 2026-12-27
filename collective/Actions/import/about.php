<?php
return ['title' => 'Import', 'noun' => ['import', 'imports'], 'about' => 'Bring along what you have made elsewhere', 'button' => 'Look what is in it', 'icon' => 'upload', 'isFinal' => true, 'on' => 'nothing', 'inner' => true, 'group' => 'account', 'who' => ['member'], 'limit' => [30, 3600], 'said' => 'This is what was found. Nothing has been taken over yet.',
    'fields' => ['files' => ['type' => 'files', 'title' => 'The file that you got from the other place', 'help' => 'An archive, a table, a list, or texts. If there are several files, choose all of them', 'needs' => ['web'], 'most' => 200],
        'web' => ['type' => 'line', 'title' => 'Or an address', 'help' => 'Of a blog, a profile, a feed, a calendar or a page', 'control' => 'url', 'example' => 'https://', 'most' => 2000]]];
