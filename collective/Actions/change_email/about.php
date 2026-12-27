<?php
return ['title' => 'Change the e-mail address', 'inPerson' => true, 'said' => 'We have sent a link to the new address. It is used as soon as you have opened the link', 'button' => 'Send me a link', 'icon' => 'mail', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'limit' => [5, 3600],
    'fields' => ['email' => ['type' => 'email', 'title' => 'New address', 'required' => true], 'password' => ['type' => 'password', 'title' => 'Your password', 'required' => true, 'fills' => 'current-password']]];
