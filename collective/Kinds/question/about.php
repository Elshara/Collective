<?php
return ['title' => 'Question', 'plural' => 'Questions', 'heard' => static fn (array $signs): float => $signs['isQuestion'] ? .9 : 0, 'about' => 'A question that others can answer. The best answer comes first.', 'icon' => 'help-circle', 'address' => 'questions', 'order' => 9, 'display' => 'list', 'sort' => 'active', 'schema' => 'QAPage', 'answers' => true, 'calls' => ['reply' => ['do' => 'Answer', 'one' => 'answer', 'many' => 'answers']],
    'fields' => [
        'title' => ['title' => 'Question', 'ask' => 'What do you want to know?', 'why' => 'Others see it in the list, and know at once whether they can help.', 'required' => true],
        'text' => ['title' => 'More about it', 'ask' => 'What else has to be known to answer it?', 'size' => 'small'],
        'files' => ['type' => 'files', 'title' => 'Pictures and files', 'show' => 'body', 'order' => 30, 'group' => 'More'],
    ]];
