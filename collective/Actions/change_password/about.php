<?php
return ['title' => 'Change the password', 'inPerson' => true, 'said' => 'Your password has been changed', 'button' => 'Change it', 'icon' => 'key', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true,
    'fields' => ['old' => ['type' => 'password', 'title' => 'The password that you use now', 'required' => true, 'fills' => 'current-password'], 'password' => ['type' => 'password', 'title' => 'New password', 'help' => 'At least 8 characters. Several words are easy to remember and hard to guess.', 'required' => true]]];
