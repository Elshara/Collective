<?php
return ['title' => 'Who can see the network', 'ask' => 'Who can see what is here?', 'type' => 'choice', 'stored' => 'app.privacy', 'order' => 3, 'default' => 'chosen',
    'options' => ['chosen' => 'Whoever it is meant for', 'everyone' => 'Everyone', 'members' => 'Only people who have signed in'],
    'explains' => ['chosen' => 'Each thing says for itself who can see it. Visitors see only what has been opened for them.', 'everyone' => 'Also visitors and search engines, unless somebody says otherwise', 'members' => 'Nothing can be opened for visitors'],
    'icons' => ['chosen' => 'help-circle', 'everyone' => 'globe', 'members' => 'users']];
