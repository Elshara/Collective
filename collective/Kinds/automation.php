<?php
return ['title' => 'Automation', 'plural' => 'Automations', 'about' => 'Something that happens by itself: when this, if that, then those', 'icon' => 'zap', 'address' => 'automations', 'order' => 66, 'group' => 'building', 'menu' => 'build', 'on' => false, 'talk' => false, 'reacts' => false,
    'fields' => [
        'title' => ['title' => 'Name', 'required' => true],
        'text' => null,
        'trigger' => ['type' => 'trigger', 'title' => 'When', 'required' => true, 'order' => 3],
        'where' => ['type' => 'conditions', 'title' => 'Only if', 'order' => 4],
        'steps' => ['type' => 'steps', 'title' => 'Then', 'required' => true, 'order' => 5],
        'tags' => null, 'language' => null,
        'audience' => ['title' => 'Who can see and copy it?', 'default' => 'me'],
    ]];
