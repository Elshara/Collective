<?php
namespace Collective;
return ['title' => 'Template', 'icon' => 'layout-template', 'group' => 'insert', 'order' => 19, 'bar' => 2, 'about' => 'A text to begin with, which you then fill in', 'words' => 'layout start recipe meeting pattern boilerplate',
    'fields' => ['template' => ['title' => 'Template', 'type' => 'choice', 'required' => true, 'options' => static fn () => array_map(static fn ($one) => t($one->title), Templates::all())]],
    'make' => static fn (array $values): Html => Html::raw(Templates::get($values['template'])->text)];
