<?php
namespace Collective;
return ['title' => 'File', 'icon' => 'paperclip', 'group' => 'media', 'order' => 5, 'bar' => 2, 'about' => 'Of any type, for others to save', 'words' => 'attachment document pdf download zip', 'is' => 'a.file', 'takes' => ['text'],
    'fields' => ['file' => ['title' => 'File', 'type' => 'file', 'required' => true], 'text' => ['title' => 'Text', 'most' => 300, 'help' => 'Without a text, its name is shown']],
    'make' => static fn (array $values): Html => Html::p(Html::a(['class' => 'file', 'href' => $values['file']['url'], 'download' => $values['file']['name'], 'type' => $values['file']['type']], $values['text'] ?: $values['file']['name'], ' ', Html::small('(' . File::size((int) ($values['file']['size'] ?? 0)) . ')')))];
