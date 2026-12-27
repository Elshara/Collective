<?php
return ['title' => 'Give a task in the space', 'said' => 'Appointed', 'icon' => 'user-cog', 'order' => 62, 'group' => 'members', 'kinds' => ['person'], 'who' => ['member'], 'inner' => true,
    'fields' => ['place' => ['type' => 'number', 'title' => 'Space', 'ask' => 'In which space?', 'required' => true], 'as' => ['type' => 'choice', 'title' => 'As what?', 'required' => true, 'options' => ['insider' => 'Member', 'guide' => 'Guide, who looks after what is posted', 'host' => 'Host, who can change everything']]]];
