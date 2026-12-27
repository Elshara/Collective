<?php
return ['title' => 'Invite others', 'about' => 'Send a link to people whom you would like to have here', 'said' => 'Invited', 'button' => 'Send', 'icon' => 'mail-plus', 'isFinal' => true, 'order' => 3, 'group' => 'people', 'on' => 'nothing', 'inner' => true, 'who' => ['member'], 'limit' => [10, 86400], 'takes' => ['place'],
    'fields' => ['emails' => ['type' => 'plain', 'title' => 'E-mail addresses', 'help' => 'Separated by commas or line breaks, at most 50', 'required' => true, 'most' => 5000], 'text' => ['type' => 'plain', 'title' => 'A few words from you', 'most' => 1000]]];
