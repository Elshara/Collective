<?php
namespace Collective;
return ['title' => 'Other language', 'icon' => 'languages', 'group' => 'text', 'order' => 27, 'about' => 'So that it is read aloud, hyphenated and translated correctly', 'words' => 'lang language foreign', 'is' => 'span[lang]', 'wraps' => true, 'takes' => ['text'],
    'fields' => ['text' => ['title' => 'Text', 'required' => true, 'most' => 5000], 'language' => ['title' => 'Language', 'type' => 'language', 'required' => true]],
    'make' => static fn (array $values): Html => Html::span(['lang' => $values['language'], 'dir' => preg_match('/^(ar|he|fa|ur|yi|ps|sd|ug|dv)\b/', $values['language']) ? 'rtl' : null], $values['text']),
    'read' => static fn (object $node): array => ['text' => Markup::says($node), 'language' => $node->has['lang'] ?? '']];
