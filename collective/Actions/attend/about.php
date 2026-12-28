<?php
return ['title' => 'Answer the invitation', 'said' => 'Answered', 'begins' => 'say whether they come', 'icon' => 'calendar-check', 'order' => 9, 'group' => 'use', 'who' => ['member'], 'choice' => true, 'states' => ['public'], 'kinds' => ['event'], 'relation' => 'attends',
    'fields' => ['value' => ['type' => 'choice', 'title' => 'Will you come?', 'options' => ['yes' => 'I will come', 'maybe' => 'Maybe', 'no' => 'I cannot come'], 'required' => true, 'widget' => 'buttons'],
        'number' => ['type' => 'number', 'title' => 'How many people do you bring along?', 'least' => 0, 'most' => 50, 'when' => [['value', 'is', 'yes']]]]];
