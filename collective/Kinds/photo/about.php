<?php
return ['title' => 'Photo', 'plural' => 'Photos', 'about' => 'A picture with a few words', 'also' => ['picture', 'image', 'snapshot'], 'icon' => 'image', 'address' => 'photos', 'order' => 3, 'display' => 'gallery', 'isPart' => true, 'schema' => 'ImageObject', 'activity' => 'Image', 'many' => 'image',
    'fields' => [
        'image' => ['type' => 'picture', 'title' => 'Photo', 'ask' => 'Which photo is it?', 'why' => 'Without it, there is nothing to look at.', 'required' => true, 'show' => 'head', 'order' => 0, 'main' => true],
        'text' => ['title' => 'Description', 'ask' => 'What do you want to say about it?', 'size' => 'small'],
        'taken' => ['type' => 'date', 'title' => 'Taken on', 'filter' => true, 'order' => 50, 'group' => 'More'],
        'spot' => ['type' => 'spot', 'title' => 'Location', 'ask' => 'Where is it?', 'order' => 60, 'group' => 'More', 'brief' => true],
        'licence' => ['type' => 'choice', 'title' => 'Licence', 'options' => ['all' => 'All rights reserved', 'by' => 'CC BY', 'by-sa' => 'CC BY-SA', 'by-nc' => 'CC BY-NC', 'by-nd' => 'CC BY-ND', 'by-nc-sa' => 'CC BY-NC-SA', 'by-nc-nd' => 'CC BY-NC-ND', 'cc0' => 'Public domain (CC0)'], 'order' => 70, 'group' => 'More'],
    ]];
