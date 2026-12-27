<?php
return ['title' => 'Fundraiser', 'plural' => 'Fundraisers', 'also' => ['campaign', 'donation'], 'about' => 'Collects money for a purpose', 'icon' => 'target', 'address' => 'fundraisers', 'order' => 21, 'on' => false, 'schema' => 'DonateAction', 'collects' => true,
    'fields' => [
        'title' => ['title' => 'Purpose', 'ask' => 'What is it for?', 'required' => true],
        'cover' => ['type' => 'picture', 'title' => 'Picture', 'show' => 'head', 'order' => 5, 'main' => true],
        'goal' => ['type' => 'money', 'title' => 'Goal', 'ask' => 'How much is needed?', 'required' => true, 'show' => 'facts', 'order' => 6],
        'ends' => ['type' => 'moment', 'title' => 'Until', 'column' => true, 'order' => 7],
        'text' => ['title' => 'What is it about?', 'required' => true],
    ]];
