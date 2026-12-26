<?php
return ['title' => 'Invite', 'noun' => ['invitation', 'invitations'], 'said' => 'Invited', 'about' => 'Ask people to come', 'icon' => 'mail-plus', 'order' => 12, 'group' => 'use', 'kinds' => ['space', 'event', 'content'], 'who' => ['member'], 'states' => ['public'], 'limit' => [30, 3600],
    'fields' => ['people' => ['type' => 'people', 'title' => 'Whom?', 'required' => true, 'most' => 100], 'text' => ['type' => 'plain', 'title' => 'A few words', 'most' => 1000]]];
