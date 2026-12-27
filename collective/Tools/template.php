<?php
namespace Collective;
return ['title' => 'Template', 'icon' => 'layout-template', 'group' => 'insert', 'order' => 19, 'bar' => 2, 'about' => 'A text to begin with, which you then fill in', 'words' => 'layout start recipe meeting pattern boilerplate',
    'isThere' => static fn (): bool => (bool) Template::all(),
    'fields' => ['template' => ['title' => 'Template', 'type' => 'choice', 'required' => true, 'options' => static fn () => array_map(static fn ($one) => $one['title'], array_filter(Template::all(), static fn ($one) => ($one['parts']['text'] ?? '') !== '')), 'literal' => true]],
    'make' => static fn (array $values): Html => Html::raw((string) (Template::all()[$values['template']]['parts']['text'] ?? ''))];
