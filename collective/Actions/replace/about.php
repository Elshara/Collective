<?php
return ['title' => 'Find and replace', 'said' => 'Searched', 'about' => 'Replace words in the title and text of many things', 'icon' => 'replace', 'order' => 23, 'as' => 'edit', 'many' => true, 'kinds' => ['*'],
    'fields' => ['find' => ['type' => 'line', 'title' => 'Find', 'required' => true, 'most' => 500], 'by' => ['type' => 'line', 'title' => 'Replace by', 'most' => 500], 'case' => ['type' => 'yes', 'title' => 'Capital and small letters matter']]];
