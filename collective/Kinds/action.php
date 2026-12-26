<?php
/** Not offered until a click leads to something: a connection of its own that can be read from both ends (see docs/ROADMAP.md, 46). */
return ['title' => 'Button', 'on' => false, 'plural' => 'Buttons', 'about' => 'An action of your own that people can click, such as "I have tried it" or "Ask for a quote"', 'icon' => 'mouse-pointer', 'address' => 'buttons', 'order' => 65, 'group' => 'building', 'inner' => true, 'replies' => false, 'reactions' => false,
    'fields' => [
        'title' => ['title' => 'Words on the button', 'required' => true],
        'after' => ['type' => 'line', 'title' => 'Words after somebody has clicked it', 'help' => 'For example "Tried"', 'order' => 2],
        'text' => ['type' => 'line', 'title' => 'What is it for?', 'order' => 3],
        'icon' => ['type' => 'icon', 'title' => 'Icon', 'default' => 'check', 'order' => 4],
        'kinds' => ['type' => 'kinds', 'title' => 'On which ideas?', 'required' => true, 'order' => 5],
        'where' => ['type' => 'conditions', 'title' => 'Only if', 'order' => 6],
        'who' => ['type' => 'roles', 'title' => 'Who can click it?', 'default' => ['member'], 'order' => 7],
        'asks' => ['type' => 'fields', 'title' => 'What does it ask?', 'help' => 'Leave it empty if a click is enough', 'order' => 8],
        'once' => ['type' => 'yes', 'title' => 'Clicking again takes it back', 'default' => true, 'order' => 9],
        'tags' => null, 'audience' => null, 'place' => null, 'language' => null,
    ]];
