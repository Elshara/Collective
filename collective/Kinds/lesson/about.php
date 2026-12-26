<?php
return ['title' => 'Lesson', 'plural' => 'Lessons', 'also' => ['unit', 'chapter'], 'icon' => 'book', 'address' => 'lessons', 'order' => 18, 'places' => ['course'], 'display' => 'list', 'sort' => 'placed', 'schema' => 'LearningResource',
    'fields' => [
        'title' => ['title' => 'Name', 'required' => true],
        'embed' => ['type' => 'embed', 'title' => 'Video from another website', 'show' => 'head', 'order' => 3, 'group' => 'More'],
        'video' => ['type' => 'video', 'title' => 'Video', 'show' => 'head', 'order' => 4],
        'text' => ['title' => 'Content'],
        'files' => ['type' => 'files', 'title' => 'Material', 'show' => 'body', 'order' => 30],
        'quiz' => ['type' => 'rows', 'row_title' => 'One more question', 'title' => 'Questions at the end', 'order' => 40, 'show' => 'none', 'who' => ['author', 'coauthor', 'guide', 'moderator'], 'fields' => [
            'question' => ['type' => 'line', 'title' => 'Question', 'required' => true],
            'answers' => ['type' => 'lines', 'title' => 'Answers', 'help' => 'One in each line; put * before the right ones', 'required' => true],
        ]],
    ]];
