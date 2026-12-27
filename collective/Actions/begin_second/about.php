<?php
return ['title' => 'Switch on the second step', 'inPerson' => true, 'button' => 'Switch on', 'said' => 'Switched on', 'icon' => 'shield-check', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'takes' => ['secret'],
    'fields' => ['code' => ['type' => 'line', 'title' => 'Code', 'ask' => 'Which code does the app show now?', 'required' => true, 'most' => 10, 'fills' => 'one-time-code', 'keys' => 'numeric']]];
