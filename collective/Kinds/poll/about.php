<?php
return ['title' => 'Poll', 'plural' => 'Polls', 'heard' => static fn (array $signs): float => $signs['isQuestion'] && count($signs['list']) > 1 ? .97 : 0, 'also' => ['survey', 'vote'], 'about' => 'A question with answers to choose from', 'icon' => 'bar-chart', 'address' => 'polls', 'order' => 8, 'schema' => 'Question', 'activity' => 'Question',
    'fields' => [
        'title' => ['title' => 'Question', 'ask' => 'What do you want to ask?', 'why' => 'This is what people answer.', 'required' => true],
        'options' => ['type' => 'lines', 'title' => 'Answers', 'ask' => 'Which answers are there to choose from?', 'why' => 'People can choose only what stands here.', 'help' => 'One in each line', 'required' => true, 'least' => 2, 'most' => 50, 'show' => 'none', 'order' => 5],
        'many' => ['type' => 'yes', 'title' => 'People may choose several answers', 'show' => 'none', 'order' => 6],
        'own' => ['type' => 'yes', 'title' => 'People may add answers', 'show' => 'none', 'order' => 7],
        'secret' => ['type' => 'yes', 'title' => 'Nobody sees who has chosen what', 'default' => true, 'show' => 'none', 'order' => 8],
        'ends' => ['type' => 'moment', 'title' => 'Open until', 'column' => true, 'order' => 9],
        'text' => ['title' => 'Explanation', 'size' => 'small', 'group' => 'More'],
    ]];
