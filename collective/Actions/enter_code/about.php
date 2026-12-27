<?php
return ['title' => 'Enter the code', 'inPerson' => true, 'button' => 'Go on', 'icon' => 'key-round', 'group' => 'account', 'on' => 'nothing', 'who' => ['visitor'], 'inner' => true, 'silent' => true, 'takes' => ['key'],
    'fields' => ['code' => ['type' => 'line', 'title' => 'Code', 'help' => 'Six digits from the app on your phone, or one of the codes that you have written down', 'required' => true, 'most' => 20, 'fills' => 'one-time-code', 'keys' => 'numeric'], 'trust' => ['type' => 'yes', 'title' => 'Do not ask again in this browser']]];
