<?php
namespace Collective;
return ['title' => 'Abbreviation', 'icon' => 'info', 'group' => 'text', 'order' => 23, 'about' => 'Shows what it means', 'words' => 'abbr acronym', 'is' => 'abbr', 'wraps' => true, 'takes' => ['text'],
    'fields' => ['text' => ['title' => 'Abbreviation', 'required' => true, 'most' => 100], 'long' => ['title' => 'What it means', 'required' => true, 'most' => 300]],
    'make' => static fn (array $values): Html => Html::abbr(['title' => $values['long']], $values['text']),
    'read' => static fn (object $node): array => ['text' => Markup::says($node), 'long' => $node->has['title'] ?? '']];
