<?php
return ['title' => 'File', 'plural' => 'Files', 'also' => ['document', 'attachment', 'download'], 'about' => 'A document or any other file to download', 'icon' => 'file', 'address' => 'documents', 'ratings' => true, 'order' => 14, 'display' => 'table', 'isPart' => true, 'schema' => 'DigitalDocument', 'activity' => 'Document', 'many' => '*',
    'fields' => [
        'title' => ['required' => true],
        'file' => ['type' => 'file', 'title' => 'File', 'required' => true, 'show' => 'head', 'order' => 2, 'main' => true],
        'text' => ['title' => 'Description', 'size' => 'small'],
        'version' => ['type' => 'line', 'title' => 'Version', 'order' => 40, 'group' => 'More'],
    ]];
