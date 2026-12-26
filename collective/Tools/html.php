<?php
namespace Collective;
return ['title' => 'Insert HTML', 'icon' => 'file-code', 'group' => 'insert', 'order' => 45, 'about' => 'Every element that browsers know. What contains a program or a form runs in a frame of its own.', 'words' => 'code source tag', 'takes' => ['source'],
    'fields' => ['source' => ['title' => 'HTML', 'type' => 'code', 'required' => true, 'size' => 'large']],
    'make' => static fn (array $values): Html => Markup::isLive($values['source']) && Person::current()->may('run_programs')
        ? Html::iframe(['class' => 'program', 'title' => preg_match('@<title[^>]*>([^<]+)@i', $values['source'], $match) ? html_entity_decode(trim($match[1])) : t('Program'), 'height' => 400, 'srcdoc' => $values['source']]) : Html::raw($values['source'])];
