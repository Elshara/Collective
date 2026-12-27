<?php
return ['title' => 'Quiz', 'plural' => 'Quizzes', 'also' => ['test', 'exam'], 'icon' => 'check-square', 'address' => 'quizzes', 'order' => 19, 'on' => false, 'schema' => 'Quiz',
    'fields' => [
        'title' => ['required' => true],
        'cover' => ['type' => 'picture', 'title' => 'Picture', 'show' => 'head', 'order' => 5, 'main' => true],
        'text' => ['title' => 'Introduction', 'ask' => 'What do you want to say before it begins?', 'size' => 'small'],
        'quiz' => ['type' => 'rows', 'row_title' => 'One more question', 'title' => 'Questions', 'ask' => 'What do you ask, and what is right?', 'required' => true, 'order' => 40, 'show' => 'none', 'who' => ['author', 'coauthor', 'guide', 'moderator'], 'fields' => [
            'question' => ['type' => 'line', 'title' => 'Question', 'required' => true],
            'answers' => ['type' => 'lines', 'title' => 'Answers', 'help' => 'One in each line; put * before the right ones', 'required' => true],
        ]],
    ]];
