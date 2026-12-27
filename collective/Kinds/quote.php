<?php
return ['title' => 'Quote', 'plural' => 'Quotes', 'also' => ['saying', 'citation'], 'icon' => 'quote', 'address' => 'quotes', 'order' => 22, 'on' => false, 'display' => 'list', 'schema' => 'Quotation',
    'fields' => ['title' => null, 'text' => ['type' => 'plain', 'title' => 'Quote', 'ask' => 'What was said or written?', 'required' => true, 'most' => 2000], 'by' => ['type' => 'line', 'title' => 'Who said it?', 'search' => true, 'filter' => true, 'show' => 'facts', 'order' => 25]]];
