<?php
return ['title' => 'Term', 'plural' => 'Terms', 'section' => 'Glossary', 'also' => ['definition', 'word'], 'about' => 'A word and what it means', 'icon' => 'type', 'address' => 'glossary', 'order' => 23, 'on' => false, 'display' => 'index', 'sort' => 'title', 'schema' => 'DefinedTerm', 'who' => ['publish' => ['moderator']],
    'fields' => ['title' => ['title' => 'Word', 'required' => true], 'text' => ['title' => 'Meaning', 'required' => true, 'size' => 'small'], 'also' => ['type' => 'lines', 'title' => 'Other words for it', 'search' => true, 'order' => 30]]];
