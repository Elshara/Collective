<?php
namespace Collective;
return ['title' => 'Columns', 'icon' => 'columns', 'group' => 'paragraph', 'order' => 19, 'about' => 'Text side by side; below each other on phones', 'words' => 'layout grid two three',
    'fields' => ['number' => ['title' => 'How many?', 'type' => 'choice', 'required' => true, 'default' => '2', 'options' => ['2' => 'Two', '3' => 'Three', '4' => 'Four']]],
    'make' => static fn (array $values): Html => Html::div(['class' => ['columns', ['2' => 'two', '3' => 'three', '4' => 'four'][$values['number']]]], array_map(static fn ($n) => Html::div(Html::p($n === 0 ? '{}' : '')), range(0, (int) $values['number'] - 1)))];
