<?php
return ['title' => 'Report', 'said' => 'Thank you. We will look at it', 'about' => 'Tell the moderators that something is wrong', 'icon' => 'flag', 'order' => 95, 'group' => 'safety', 'kinds' => ['*'], 'who' => ['member'], 'states' => ['public'], 'relation' => 'reports', 'limit' => [20, 3600],
    'fields' => ['why' => ['type' => 'choice', 'title' => 'What is wrong?', 'required' => true, 'options' => ['spam' => 'Advertising or deception', 'insult' => 'Insults, hatred or threats', 'adult' => 'Not suitable for everyone', 'false' => 'False information', 'rights' => 'It breaks somebody’s rights', 'danger' => 'Somebody is in danger', 'other' => 'Something else']],
        'text' => ['type' => 'plain', 'title' => 'Would you like to add something?', 'most' => 2000]]];
