<?php
return ['title' => 'Answer', 'plural' => 'Answers', 'section' => 'Help', 'also' => ['help page'], 'about' => 'An answer to a question that many people ask', 'icon' => 'life-buoy', 'address' => 'help', 'order' => 24, 'on' => false, 'display' => 'index', 'sort' => 'title', 'schema' => 'FAQPage', 'who' => ['publish' => ['moderator']],
    'fields' => ['title' => ['title' => 'Question', 'required' => true], 'text' => ['title' => 'Answer', 'required' => true], 'section' => ['type' => 'choice', 'title' => 'Section', 'options' => [], 'grows' => true, 'filter' => true, 'order' => 30]]];
