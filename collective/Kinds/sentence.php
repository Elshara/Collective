<?php
return ['title' => 'Sentence', 'plural' => 'Sentences', 'heard' => static fn (array $signs): float => $signs['hasBlank'] ? .97 : 0, 'also' => ['blank', 'fill-in', 'check-in', 'prompt'], 'about' => 'A text with blanks. Whoever fills them in makes something of their own, and finds those who have said the same.', 'icon' => 'text-cursor-input', 'address' => 'sentences', 'order' => 2, 'display' => 'feed', 'schema' => 'CreativeWork', 'lists' => [['fills', 'empty']],
    'fields' => [
        'title' => null,
        'text' => ['title' => 'Your sentence', 'ask' => 'What is your sentence?', 'size' => 'small', 'required' => true, 'example' => 'I want to learn ___ together with {{who}}.',
            'help' => 'Write ___ where others can fill something in. {{who}}, {{when}}, {{where}}, {{why}} and {{how much: km}} ask for exactly that, {{rose | tulip | …}} gives a choice.'],
        'seen_by' => ['type' => 'choice', 'title' => 'Who can see what others fill in?', 'options' => ['' => 'Everybody decides that for their own answer', 'me' => 'Only me and whoever has filled it in'], 'show' => 'none', 'order' => 50, 'group' => 'More'],
    ]];
